<?php

namespace App\Providers;

use App\Actions\Fortify\CreateNewUser;
use App\Actions\Fortify\ResetUserPassword;
use App\Actions\Fortify\UpdateUserPassword;
use App\Actions\Fortify\UpdateUserProfileInformation;
use App\Enums\UserStatus;
use App\Http\Responses\FailedPasswordResetLinkRequestResponse;
use App\Http\Responses\LoginResponse;
use App\Models\Faculty;
use App\Models\StudyProgram;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Http\Request;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Contracts\FailedPasswordResetLinkRequestResponse as FailedPasswordResetLinkRequestResponseContract;
use Laravel\Fortify\Contracts\LoginResponse as LoginResponseContract;
use Laravel\Fortify\Fortify;

class FortifyServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(FailedPasswordResetLinkRequestResponseContract::class, FailedPasswordResetLinkRequestResponse::class);

        // Landing sesuai peran setelah login (V2.6).
        $this->app->singleton(LoginResponseContract::class, LoginResponse::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Fortify::createUsersUsing(CreateNewUser::class);
        Fortify::updateUserProfileInformationUsing(UpdateUserProfileInformation::class);
        Fortify::updateUserPasswordsUsing(UpdateUserPassword::class);
        Fortify::resetUserPasswordsUsing(ResetUserPassword::class);

        // View publik autentikasi (Fase 4.1 & 4.2)
        Fortify::loginView(fn () => view('auth.login'));
        Fortify::registerView(fn (Request $request) => view('auth.register', [
            'programs' => StudyProgram::query()->orderBy('code')->pluck('name', 'code'),
            // Pintu penyelenggara (V2.6): fakultas untuk organisasi fakultas/himpunan.
            'faculties' => Faculty::query()->orderBy('name')->get(['id', 'name']),
            'peran' => $request->query('peran') === 'penyelenggara' ? 'penyelenggara' : 'peserta',
        ]));
        Fortify::requestPasswordResetLinkView(fn () => view('auth.forgot-password'));
        Fortify::resetPasswordView(fn (Request $request) => view('auth.reset-password', [
            'request' => $request,
        ]));
        Fortify::verifyEmailView(fn () => view('auth.verify-email'));

        // Kustomisasi pesan email verifikasi (M1 - docs/07-MESSAGES-AND-EMAILS.md §4)
        VerifyEmail::toMailUsing(function (object $notifiable, string $url): MailMessage {
            $name = $notifiable instanceof User ? $notifiable->name : 'Pengguna';

            return (new MailMessage)
                ->subject('Verifikasi emailmu di TemuKampus')
                ->greeting('Halo '.$name.',')
                ->line('Satu langkah lagi. Verifikasi emailmu supaya bisa mendaftar event. Tautan berlaku 60 menit.')
                ->action('Verifikasi email', $url)
                ->line('Abaikan email ini jika kamu tidak merasa mendaftar akun di TemuKampus.');
        });

        // Kustomisasi pesan email lupa password (M2 - docs/07-MESSAGES-AND-EMAILS.md §4)
        ResetPassword::toMailUsing(function (object $notifiable, string $token): MailMessage {
            $name = $notifiable instanceof User ? $notifiable->name : 'Pengguna';
            $email = method_exists($notifiable, 'getEmailForPasswordReset')
                ? $notifiable->getEmailForPasswordReset()
                : (string) ($notifiable->email ?? '');

            $url = route('password.reset', [
                'token' => $token,
                'email' => $email,
            ]);

            return (new MailMessage)
                ->subject('Atur ulang password TemuKampus')
                ->greeting('Halo '.$name.',')
                ->line('Kami menerima permintaan atur ulang password. Tautan berlaku 60 menit. Abaikan email ini kalau bukan kamu.')
                ->action('Atur ulang password', $url)
                ->line('Abaikan email ini jika kamu tidak merasa meminta atur ulang password.');
        });

        // Otentikasi kustom: tolak akun yang ditangguhkan dengan alasan (F-02, BR-16)
        Fortify::authenticateUsing(function (Request $request): ?User {
            $email = Str::lower(trim((string) $request->input(Fortify::username())));
            $password = (string) $request->input('password');

            if ($email === '' || $password === '') {
                return null;
            }

            $user = User::query()
                ->where('email', $email)
                ->first();

            if (! $user || ! Hash::check($password, $user->password)) {
                return null;
            }

            if ($user->status === UserStatus::Suspended) {
                $reason = rtrim(trim((string) $user->suspended_reason), '.');
                $message = $reason !== ''
                    ? __('auth.suspended', ['reason' => $reason])
                    : __('auth.suspended_without_reason');

                throw ValidationException::withMessages([
                    Fortify::username() => $message,
                ]);
            }

            return $user;
        });
    }
}
