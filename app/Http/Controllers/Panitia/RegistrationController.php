<?php

namespace App\Http\Controllers\Panitia;

use App\Enums\RegistrationStatus;
use App\Enums\Role;
use App\Models\Event;
use App\Models\Registration;
use App\Models\User;
use App\Services\ProofStorage;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Pengelolaan daftar pendaftar acara panitia (F-25, docs/05-FEATURE-SPECS-B.md).
 *
 * Menampilkan tabel peserta acara dengan ringkasan jumlah per status, filter status
 * (default: semua aktif), pencarian nama/NIM/tiket, pengurutan, dan paginasi.
 */
class RegistrationController
{
    /**
     * Tampilkan daftar pendaftar acara organisasi.
     */
    public function index(Request $request, Event $event): View
    {
        Gate::authorize('viewRegistrants', $event);

        $event->loadMissing('organization');

        // Ringkasan jumlah per status dalam 1 query efisien
        $rawCounts = $event->registrations()
            ->toBase()
            ->selectRaw('status, count(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status')
            ->all();

        $counts = [
            'all' => (int) array_sum($rawCounts),
            'pending_verification' => (int) ($rawCounts[RegistrationStatus::PendingVerification->value] ?? 0),
            'needs_revision' => (int) ($rawCounts[RegistrationStatus::NeedsRevision->value] ?? 0),
            'confirmed' => (int) ($rawCounts[RegistrationStatus::Confirmed->value] ?? 0),
            'rejected' => (int) ($rawCounts[RegistrationStatus::Rejected->value] ?? 0),
            'cancelled' => (int) ($rawCounts[RegistrationStatus::Cancelled->value] ?? 0),
        ];
        $counts['active'] = $counts['pending_verification'] + $counts['needs_revision'] + $counts['confirmed'];

        $search = trim((string) $request->input('q', ''));
        $status = (string) $request->input('status', 'semua_aktif');
        $sort = (string) $request->input('sort', 'waktu_desc');

        if (! in_array($status, ['semua_aktif', 'semua', 'pending_verification', 'needs_revision', 'confirmed', 'rejected', 'cancelled'], true)) {
            $status = 'semua_aktif';
        }

        if (! in_array($sort, ['waktu_desc', 'waktu_asc', 'nama_asc', 'nama_desc', 'nim_asc', 'nim_desc'], true)) {
            $sort = 'waktu_desc';
        }

        $query = $event->registrations()
            ->with(['user.studyProgram.faculty']);

        // Filter status (default: semua aktif)
        if ($status === 'semua_aktif') {
            $query->whereIn('status', Registration::activeStatusValues());
        } elseif ($status !== 'semua') {
            $query->where('status', $status);
        }

        // Pencarian nama, NIM, atau kode tiket
        if ($search !== '') {
            $query->where(function (Builder $q) use ($search) {
                $q->whereHas('user', function (Builder $userQuery) use ($search) {
                    $userQuery->where(function (Builder $inner) use ($search) {
                        $inner->where('name', 'like', "%{$search}%")
                            ->orWhere('nim', 'like', "%{$search}%");
                    });
                })->orWhere('ticket_code', 'like', "%{$search}%");
            });
        }

        // Pengurutan berdasarkan nama, NIM, atau waktu daftar
        match ($sort) {
            'waktu_asc' => $query->orderBy('registrations.created_at', 'asc')->orderBy('registrations.id', 'asc'),
            'nama_asc' => $query->orderBy(
                User::select('name')->whereColumn('users.id', 'registrations.user_id'),
                'asc'
            )->orderBy('registrations.id', 'asc'),
            'nama_desc' => $query->orderBy(
                User::select('name')->whereColumn('users.id', 'registrations.user_id'),
                'desc'
            )->orderBy('registrations.id', 'desc'),
            'nim_asc' => $query->orderBy(
                User::select('nim')->whereColumn('users.id', 'registrations.user_id'),
                'asc'
            )->orderBy('registrations.id', 'asc'),
            'nim_desc' => $query->orderBy(
                User::select('nim')->whereColumn('users.id', 'registrations.user_id'),
                'desc'
            )->orderBy('registrations.id', 'desc'),
            default => $query->orderBy('registrations.created_at', 'desc')->orderBy('registrations.id', 'desc'),
        };

        $registrations = $query->paginate(20)->withQueryString();

        return view('panitia.registrations.index', [
            'event' => $event,
            'organization' => $event->organization,
            'registrations' => $registrations,
            'counts' => $counts,
            'status' => $status,
            'search' => $search,
            'sort' => $sort,
        ]);
    }

    /**
     * Alirkan (stream) berkas bukti pembayaran terotorisasi dari disk privat (docs/02-ARCHITECTURE.md §10.4 & §12, F-25).
     *
     * Hanya dapat diakses oleh panitia organisasi pemilik acara atau Superadmin.
     * Mengalirkan berkas dari disk privat 'proofs' dengan header keamanan:
     * - Content-Disposition: inline
     * - X-Content-Type-Options: nosniff
     * - Cache-Control: private
     */
    public function proof(Request $request, Registration $registration, ProofStorage $storage): StreamedResponse
    {
        /** @var User $user */
        $user = $request->user();

        // Rute area /panitia hanya dapat diakses oleh admin atau superadmin
        if (! in_array($user->role, [Role::Admin, Role::Superadmin], true)) {
            abort(403, 'Hanya panitia atau superadmin yang dapat mengakses rute ini.');
        }

        Gate::authorize('viewProof', $registration);

        if (! $registration->payment_proof_path) {
            abort(404, 'Bukti bayar tidak ditemukan.');
        }

        return $storage->response($registration->payment_proof_path);
    }
}
