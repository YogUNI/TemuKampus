<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\TicketResource;
use App\Models\Registration;
use App\Models\User;
use App\Services\ProofStorage;
use App\Services\TicketFeed;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Daftar & detail tiket peserta untuk aplikasi mobile.
 *
 * Query tab memakai `TicketFeed` — sumber yang sama dengan halaman /tiket web,
 * jadi isi tab tidak pernah berbeda antara web dan aplikasi.
 */
class TicketController extends Controller
{
    /**
     * GET /api/v1/tickets?tab=upcoming|pending|completed|cancelled
     */
    public function index(Request $request, TicketFeed $feed): AnonymousResourceCollection
    {
        /** @var User $user */
        $user = $request->user();

        $tab = $feed->normalizeTab($request->query('tab') !== null ? (string) $request->query('tab') : null);

        $registrations = $feed
            ->queryFor($user, $tab)
            ->with(['user.studyProgram', 'event'])
            ->paginate(15)
            ->withQueryString();

        return TicketResource::collection($registrations)->additional([
            'success' => true,
            'tab' => $tab,
            'counts' => $feed->counts($user),
        ]);
    }

    /**
     * GET /api/v1/tickets/{code}
     */
    public function show(Request $request, string $code): JsonResponse
    {
        $registration = $this->owned($request, $code);

        return response()->json([
            'success' => true,
            'data' => new TicketResource($registration),
        ]);
    }

    /**
     * GET /api/v1/tickets/{code}/proof — berkas bukti transfer (privat).
     */
    public function proof(Request $request, string $code, ProofStorage $storage): StreamedResponse
    {
        $registration = $this->owned($request, $code);

        // Peserta hanya boleh melihat bukti miliknya; panitia acara lewat policy.
        if ($request->user()->cannot('viewProof', $registration)) {
            abort(404);
        }

        if (! $registration->payment_proof_path) {
            abort(404, 'Bukti bayar tidak ditemukan.');
        }

        return $storage->response($registration->payment_proof_path);
    }

    /**
     * Ambil tiket milik pengguna (tiket orang lain dianggap tidak ada → 404).
     */
    private function owned(Request $request, string $code): Registration
    {
        $registration = Registration::query()
            ->with(['user.studyProgram', 'event.organization'])
            ->where('ticket_code', $code)
            ->firstOrFail();

        abort_if($registration->user_id !== $request->user()->id, 404);

        return $registration;
    }
}
