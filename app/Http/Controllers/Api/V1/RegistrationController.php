<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Registration\CancelRegistration;
use App\Actions\Registration\RegisterToEvent;
use App\Actions\Registration\ResubmitProof;
use App\Exceptions\RegistrationException;
use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\RegistrationResource;
use App\Models\Event;
use App\Models\Registration;
use App\Models\User;
use App\Services\RegistrationGate;
use App\Services\UniqueCodeGenerator;
use App\Support\Rupiah;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * Pendaftaran acara & pembayaran manual dari aplikasi mobile.
 *
 * SEMUA aturan (eligibilitas, kuota, kode unik, status) dieksekusi oleh action
 * yang sama dengan website — `RegistrationGate`, `UniqueCodeGenerator`,
 * `RegisterToEvent`, `ResubmitProof`, `CancelRegistration`. API hanya
 * menerjemahkan hasilnya menjadi JSON.
 */
class RegistrationController extends Controller
{
    /**
     * GET /api/v1/events/{slug}/payment-preview
     *
     * Pratinjau nominal transfer + kode unik 3 digit (tanpa menahan slot kuota,
     * sama seperti halaman pendaftaran web).
     */
    public function paymentPreview(
        Request $request,
        Event $event,
        RegistrationGate $gate,
        UniqueCodeGenerator $codes,
    ): JsonResponse {
        $this->ensureVisible($event);

        $event->loadCount(['registrations as registrations_count' => fn (Builder $q) => $q->active()]);

        $gateResult = $gate->check($event, $this->user($request));

        $uniqueCode = 0;
        $amountDue = 0;

        if ($event->is_paid) {
            if ($event->use_unique_code) {
                $uniqueCode = (int) $codes->reserve($event, $this->user($request));
                $amountDue = (int) $event->price + $uniqueCode;
            } else {
                $amountDue = (int) $event->price;
            }
        }

        return response()->json([
            'success' => true,
            'data' => [
                'ticket_price' => (int) $event->price,
                'unique_code' => $uniqueCode,
                'total_amount_due' => $amountDue,
                'formatted_total' => Rupiah::format($amountDue),
                'bank_name' => $event->payment_bank_name,
                'account_number' => $event->payment_account_number,
                'account_name' => $event->payment_account_name,
                'qris_url' => $event->qrisUrl(),
                'can_register' => $gateResult->canRegister,
                'gate_state' => $gateResult->state->value,
                'message' => $gateResult->message,
                'registration' => $gateResult->registration !== null
                    ? new RegistrationResource($gateResult->registration)
                    : null,
            ],
        ]);
    }

    /**
     * POST /api/v1/events/{slug}/register (multipart)
     */
    public function store(Request $request, Event $event, RegisterToEvent $action): JsonResponse
    {
        $this->ensureVisible($event);

        $user = $this->user($request);
        $isPaid = (bool) $event->is_paid;

        $rules = [
            'terms_accepted' => ['required', 'accepted'],
            'answers' => ['nullable', 'array'],
            'payment_proof' => $isPaid
                ? ['required', 'file', 'image', 'mimes:jpeg,jpg,png,webp', 'max:4096']
                : ['nullable'],
        ];

        if ($isPaid && $event->use_unique_code) {
            $rules['unique_code'] = ['nullable', 'integer', 'min:1', 'max:999'];
        }

        $validated = $request->validate($rules);

        try {
            $registration = $action->handle(
                user: $user,
                event: $event,
                proof: $request->file('payment_proof'),
                answers: (array) ($validated['answers'] ?? []),
                consent: true,
                preferredCode: isset($validated['unique_code']) ? (int) $validated['unique_code'] : null,
            );
        } catch (RegistrationException $e) {
            // Sudah terdaftar: kembalikan tiket yang ada (idempoten), bukan error,
            // supaya aplikasi bisa langsung membuka tiketnya.
            if ($e->getErrorCode() === 'ALREADY_REGISTERED') {
                $existing = Registration::query()
                    ->with('event')
                    ->where('event_id', $event->id)
                    ->where('user_id', $user->id)
                    ->first();

                if ($existing !== null) {
                    return response()->json([
                        'success' => true,
                        'message' => $e->getMessage(),
                        'data' => new RegistrationResource($existing),
                    ]);
                }
            }

            return $this->registrationError($e);
        } catch (UniqueConstraintViolationException) {
            $existing = Registration::query()
                ->with('event')
                ->where('event_id', $event->id)
                ->where('user_id', $user->id)
                ->first();

            if ($existing !== null) {
                return response()->json([
                    'success' => true,
                    'message' => 'Pendaftaranmu sudah tercatat.',
                    'data' => new RegistrationResource($existing),
                ]);
            }

            return response()->json([
                'success' => false,
                'message' => 'Pendaftaranmu sedang diproses.',
                'errors' => ['registration' => ['Pendaftaranmu sedang diproses.']],
            ], 409);
        }

        $registration->load('event');

        return response()->json([
            'success' => true,
            'message' => $event->is_paid
                ? 'Pendaftaran terkirim. Menunggu verifikasi panitia.'
                : 'Pendaftaran berhasil dikonfirmasi.',
            'data' => new RegistrationResource($registration),
        ], 201);
    }

    /**
     * POST /api/v1/tickets/{code}/resubmit-proof (multipart)
     */
    public function resubmitProof(Request $request, string $code, ResubmitProof $action): JsonResponse
    {
        $registration = $this->ownedRegistration($request, $code);

        Gate::authorize('resubmit', $registration);

        $request->validate([
            'payment_proof' => ['required', 'file', 'image', 'mimes:jpeg,jpg,png,webp', 'max:4096'],
        ]);

        try {
            /** @var \Illuminate\Http\UploadedFile $proof */
            $proof = $request->file('payment_proof');

            $action->handle(
                registration: $registration,
                actor: $this->user($request),
                proof: $proof,
            );
        } catch (RegistrationException $e) {
            return $this->registrationError($e);
        }

        return response()->json([
            'success' => true,
            'message' => 'Bukti pembayaran berhasil diperbarui.',
            'data' => new RegistrationResource($registration->fresh()->load('event')),
        ]);
    }

    /**
     * DELETE /api/v1/tickets/{code}
     */
    public function cancel(Request $request, string $code, CancelRegistration $action): JsonResponse
    {
        $registration = $this->ownedRegistration($request, $code);

        Gate::authorize('cancel', $registration);

        try {
            $action->handle(
                registration: $registration,
                actor: $this->user($request),
                reason: (string) $request->input('reason', ''),
            );
        } catch (RegistrationException $e) {
            return $this->registrationError($e);
        }

        return response()->json([
            'success' => true,
            'message' => 'Pendaftaran berhasil dibatalkan.',
            'data' => new RegistrationResource($registration->fresh()->load('event')),
        ]);
    }

    /**
     * Acara draf, tersembunyi, atau milik organisasi non-aktif diperlakukan
     * sebagai tidak ada — sama seperti katalog dan halaman web.
     */
    private function ensureVisible(Event $event): void
    {
        $isVisible = Event::query()->visible()->whereKey($event->id)->exists();

        abort_if(! $isVisible, 404, 'Acara tidak ditemukan.');
    }

    private function user(Request $request): User
    {
        /** @var User $user */
        $user = $request->user();

        return $user;
    }

    /**
     * Ambil tiket milik pengguna; tiket orang lain dianggap tidak ada (404).
     */
    private function ownedRegistration(Request $request, string $code): Registration
    {
        $registration = Registration::query()
            ->with('event')
            ->where('ticket_code', $code)
            ->firstOrFail();

        abort_if($registration->user_id !== $this->user($request)->id, 404);

        return $registration;
    }

    /**
     * Petakan RegistrationException ke HTTP yang sesuai, dengan pesan yang sama
     * seperti yang ditampilkan web.
     */
    private function registrationError(RegistrationException $e): JsonResponse
    {
        $status = match ($e->getErrorCode()) {
            'NOT_ELIGIBLE', 'NOT_ELIGIBLE_UNKNOWN_PROGRAM', 'QUOTA_FULL' => 422,
            'ACCOUNT_SUSPENDED', 'EMAIL_UNVERIFIED', 'PROFILE_INCOMPLETE' => 403,
            default => 422,
        };

        return response()->json([
            'success' => false,
            'message' => $e->getMessage(),
            'errors' => ['registration' => [$e->getMessage()]],
        ], $status);
    }
}
