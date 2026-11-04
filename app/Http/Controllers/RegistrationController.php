<?php

namespace App\Http\Controllers;

use App\Actions\Registration\RegisterToEvent;
use App\Enums\EventStatus;
use App\Enums\RegistrationGateState;
use App\Enums\Role;
use App\Exceptions\RegistrationException;
use App\Http\Requests\StoreRegistrationRequest;
use App\Models\Event;
use App\Models\Registration;
use App\Models\User;
use App\Services\RegistrationGate;
use App\Services\UniqueCodeGenerator;
use Illuminate\Contracts\View\View;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/**
 * Controller pendaftaran event oleh peserta (F-19, docs/02-ARCHITECTURE.md §10.3).
 *
 * Menangani formulir pendaftaran, evaluasi RegistrationGate, pemesanan kode unik,
 * dan penerusan eksekusi transaksi ke action RegisterToEvent.
 */
class RegistrationController extends Controller
{
    /**
     * Tampilkan formulir pendaftaran event (F-19).
     */
    public function create(
        Request $request,
        Event $event,
        RegistrationGate $gate,
        UniqueCodeGenerator $uniqueCodes,
    ): View|RedirectResponse {
        /** @var User $user */
        $user = $request->user();

        $this->ensureVisible($event, $user);

        $event->loadMissing(['organization.faculty', 'category', 'faculties', 'studyPrograms'])
            ->loadCount(['registrations as registrations_count' => fn ($query) => $query->active()]);

        $user->loadMissing('studyProgram.faculty');

        // Evaluasi deterministik apakah user memenuhi syarat membuka formulir (F-17, F-19)
        $gateResult = $gate->check($event, $user);

        if (! $gateResult->canRegister) {
            if ($gateResult->is(RegistrationGateState::AlreadyRegistered)) {
                if ($gateResult->registration !== null) {
                    return redirect()
                        ->route('tickets.show', $gateResult->registration->ticket_code)
                        ->with('info', __('registration.form.already_registered_info'));
                }

                return redirect()
                    ->route('tickets.index')
                    ->with('info', __('registration.form.already_registered_info'));
            }

            return redirect()
                ->route('events.show', $event->slug)
                ->with('warning', $gateResult->message ?? 'Pendaftaran tidak tersedia saat ini.');
        }

        // Hitung nominal dan pesan kode unik untuk event berbayar (tanpa menahan kuota slot, D-04)
        $uniqueCode = null;
        $amountDue = 0;

        if ($event->is_paid) {
            if ($event->use_unique_code) {
                $uniqueCode = $uniqueCodes->reserve($event, $user);
                $amountDue = $event->price + $uniqueCode;
            } else {
                $uniqueCode = 0;
                $amountDue = $event->price;
            }
        }

        return view('events.register', [
            'event' => $event,
            'user' => $user,
            'uniqueCode' => $uniqueCode,
            'amountDue' => $amountDue,
        ]);
    }

    /**
     * Simpan pendaftaran event baru (F-19).
     */
    public function store(
        StoreRegistrationRequest $request,
        Event $event,
        RegisterToEvent $registerAction,
    ): RedirectResponse {
        /** @var User $user */
        $user = $request->user();

        $this->ensureVisible($event, $user);

        try {
            $registration = $registerAction->handle(
                user: $user,
                event: $event,
                proof: $request->file('payment_proof'),
                answers: (array) $request->input('answers', []),
                consent: (bool) $request->boolean('consent'),
                preferredCode: (int) $request->integer('unique_code') ?: null,
            );
        } catch (RegistrationException $e) {
            // Bila peserta sudah terdaftar aktif, arahkan langsung ke tiket yang ada
            if ($e->getErrorCode() === 'ALREADY_REGISTERED') {
                $existing = Registration::query()
                    ->where('event_id', $event->id)
                    ->where('user_id', $user->id)
                    ->first();

                if ($existing !== null) {
                    return redirect()
                        ->route('tickets.show', $existing->ticket_code)
                        ->with('info', $e->getMessage());
                }
            }

            return back()
                ->withInput($request->except('payment_proof'))
                ->withErrors(['registration' => $e->getMessage()])
                ->with('warning', $e->getMessage());
        } catch (UniqueConstraintViolationException) {
            // Cegah klik ganda / race condition yang lolos guard aplikasi (F-19, E-25)
            $existing = Registration::query()
                ->where('event_id', $event->id)
                ->where('user_id', $user->id)
                ->first();

            if ($existing !== null) {
                return redirect()
                    ->route('tickets.show', $existing->ticket_code)
                    ->with('info', __('registration.form.idempotency_info'));
            }

            return back()
                ->withInput($request->except('payment_proof'))
                ->with('warning', 'Pendaftaranmu sedang diproses.');
        } catch (ValidationException $e) {
            return back()
                ->withInput($request->except('payment_proof'))
                ->withErrors($e->errors());
        }

        $flashMessage = $event->is_paid
            ? __('registration.flash.registration_submitted')
            : __('registration.flash.registration_confirmed');

        return redirect()
            ->route('tickets.show', $registration->ticket_code)
            ->with('success', $flashMessage);
    }

    /**
     * Pastikan event berstatus visible atau pengguna berwenang (panitia/superadmin).
     */
    protected function ensureVisible(Event $event, ?User $user): void
    {
        if ($user !== null && $this->manages($event, $user)) {
            return;
        }

        if ($event->status === EventStatus::Draft || $event->hidden_at !== null) {
            abort(404);
        }

        if ($event->status === EventStatus::Cancelled && $event->registrations()->active()->doesntExist()) {
            abort(404);
        }
    }

    protected function manages(Event $event, User $user): bool
    {
        if ($user->role === Role::Superadmin) {
            return true;
        }

        return $user->organizations()->where('organizations.id', $event->organization_id)->exists();
    }
}
