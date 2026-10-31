<?php

namespace App\Http\Controllers;

use App\Actions\Registration\CancelRegistration;
use App\Actions\Registration\ResubmitProof;
use App\Enums\RegistrationStatus;
use App\Exceptions\RegistrationException;
use App\Http\Requests\ResubmitProofRequest;
use App\Models\Event;
use App\Models\Registration;
use App\Models\User;
use App\Services\ProofStorage;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Tiket saya (F-21): empat tab, tab aktif tersimpan di query `?tab=`.
 * Halaman tiket tunggal (stepper, grup WhatsApp, pembatalan) menyusul di 8.4.
 */
class TicketController
{
    /** @var array<int, string> */
    public const TABS = ['akan-datang', 'menunggu', 'selesai', 'dibatalkan'];

    public function index(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();

        $tab = (string) $request->query('tab', self::TABS[0]);

        if (! in_array($tab, self::TABS, true)) {
            $tab = self::TABS[0];
        }

        $statusCounts = Registration::query()
            ->whereBelongsTo($user)
            ->selectRaw('status, COUNT(*) AS total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $revisionCount = (int) ($statusCounts[RegistrationStatus::NeedsRevision->value] ?? 0);

        return view('tickets.index', [
            'tab' => $tab,
            'registrations' => $this->queryFor($user, $tab)->paginate(10)->withQueryString(),
            'counts' => [
                'akan-datang' => $this->queryFor($user, 'akan-datang')->count(),
                'menunggu' => (int) ($statusCounts[RegistrationStatus::PendingVerification->value] ?? 0) + $revisionCount,
                'selesai' => $this->queryFor($user, 'selesai')->count(),
                'dibatalkan' => (int) ($statusCounts[RegistrationStatus::Cancelled->value] ?? 0)
                    + (int) ($statusCounts[RegistrationStatus::Rejected->value] ?? 0),
            ],
            'revisionCount' => $revisionCount,
        ]);
    }

    /**
     * Tampilkan detail tiket peserta (F-20, docs/05-FEATURE-SPECS-B.md).
     */
    public function show(Request $request, string $code): View
    {
        $registration = Registration::query()
            ->with([
                'event.organization',
                'event.category',
                'user.studyProgram.faculty',
            ])
            ->where('ticket_code', $code)
            ->whereBelongsTo($request->user())
            ->firstOrFail();

        return view('tickets.show', [
            'registration' => $registration,
            'event' => $registration->event,
            'user' => $registration->user,
        ]);
    }

    /**
     * Tampilkan berkas bukti bayar terotorisasi (docs/02-ARCHITECTURE.md §10.3 & §12, F-20).
     */
    public function proof(Request $request, string $code, ProofStorage $storage): StreamedResponse
    {
        $registration = Registration::query()
            ->with('event')
            ->where('ticket_code', $code)
            ->firstOrFail();

        if ($request->user()->cannot('viewProof', $registration)) {
            abort(404);
        }

        if (! $registration->payment_proof_path) {
            abort(404, 'Bukti bayar tidak ditemukan.');
        }

        return $storage->response($registration->payment_proof_path);
    }

    /**
     * Batalkan pendaftaran tiket peserta (BR-12, F-22).
     */
    public function cancel(Request $request, string $code, CancelRegistration $action): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        $registration = Registration::query()
            ->with('event')
            ->where('ticket_code', $code)
            ->firstOrFail();

        // Isolasi pemilik: jika orang lain menebak kode tiket, kembalikan 404 (E-37, F-22)
        if ($registration->user_id !== $user->id) {
            abort(404);
        }

        // Otorisasi Policy `cancel`
        Gate::authorize('cancel', $registration);

        try {
            $action->handle(
                registration: $registration,
                actor: $user,
                reason: $request->input('reason')
            );

            return redirect()
                ->route('tickets.show', $code)
                ->with('success', __('ticket.cancel_success'));
        } catch (RegistrationException $e) {
            return redirect()
                ->route('tickets.show', $code)
                ->with('error', $e->getMessage());
        }
    }

    /**
     * Unggah ulang bukti pembayaran tiket (F-23).
     */
    public function resubmitProof(
        ResubmitProofRequest $request,
        string $code,
        ResubmitProof $action,
    ): RedirectResponse {
        /** @var User $user */
        $user = $request->user();

        $registration = Registration::query()
            ->with('event')
            ->where('ticket_code', $code)
            ->firstOrFail();

        // Isolasi pemilik: jika orang lain menebak kode tiket, kembalikan 404 (E-37, F-23)
        if ($registration->user_id !== $user->id) {
            abort(404);
        }

        // Otorisasi Policy `resubmit`
        Gate::authorize('resubmit', $registration);

        try {
            /** @var UploadedFile $proof */
            $proof = $request->file('payment_proof');

            $action->handle(
                registration: $registration,
                actor: $user,
                proof: $proof,
            );

            return redirect()
                ->route('tickets.show', $code)
                ->with('success', __('ticket.resubmit_success'));
        } catch (RegistrationException $e) {
            return redirect()
                ->route('tickets.show', $code)
                ->with('error', $e->getMessage());
        }
    }

    /**
     * @return Builder<Registration>
     */
    private function base(User $user): Builder
    {
        return Registration::query()
            ->whereBelongsTo($user)
            ->with(['event.organization', 'event.category']);
    }

    /**
     * @return Builder<Registration>
     */
    private function queryFor(User $user, string $tab): Builder
    {
        return match ($tab) {
            'menunggu' => $this->base($user)
                ->awaitingVerification()
                ->orderByDesc('registrations.created_at'),
            'selesai' => $this->base($user)
                ->forFinishedEvents()
                ->orderByDesc($this->eventSort('end_at')),
            'dibatalkan' => $this->base($user)
                ->cancelledOrRejected()
                ->orderByDesc('registrations.updated_at'),
            default => $this->base($user)
                ->forUpcomingEvents()
                ->orderBy($this->eventSort('start_at')),
        };
    }

    /**
     * Subquery untuk mengurutkan berdasarkan kolom event tanpa join.
     *
     * @return Builder<Event>
     */
    private function eventSort(string $column): Builder
    {
        return Event::query()
            ->select($column)
            ->whereColumn('events.id', 'registrations.event_id');
    }
}
