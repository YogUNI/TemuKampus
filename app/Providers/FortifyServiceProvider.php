<?php

namespace App\Providers;

use App\Actions\Fortify\CreateNewUser;
use App\Actions\Fortify\ResetUserPassword;
use App\Actions\Fortify\UpdateUserPassword;
use App\Actions\Fortify\UpdateUserProfileInformation;
use App\Enums\UserStatus;
use App\Models\StudyProgram;
use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Fortify;

class FortifyServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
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
        Fortify::registerView(fn () => view('auth.register', [
            'programs' => StudyProgram::query()->orderBy('code')->pluck('name', 'code'),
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

        RateLimiter::for('login', function (Request $request) {
            $throttleKey = Str::transliterate(Str::lower($request->input(Fortify::username())).'|'.$request->ip());

            return Limit::perMinute(5)->by($throttleKey);
        });
    }
}
