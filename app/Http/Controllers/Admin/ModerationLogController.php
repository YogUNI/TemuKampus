<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\ModerationLog;
use App\Models\User;
use App\Support\ModerationAction;
use Carbon\Carbon;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Controller Log Moderasi Superadmin (F-33, Step 10.6).
 * Bersifat append-only (hanya view & export, tanpa edit/delete).
 */
class ModerationLogController extends Controller
{
    /**
     * Tampilkan daftar log audit moderasi.
     */
    public function index(Request $request): View
    {
        $this->authorizeSuperadmin($request->user());

        $search = trim((string) $request->input('q', ''));
        $action = trim((string) $request->input('action', ''));
        $actorId = $request->input('actor_id');
        $targetType = trim((string) $request->input('target_type', ''));
        $dateFrom = $request->input('date_from');
        $dateTo = $request->input('date_to');

        $query = $this->buildFilterQuery($request);

        $logs = $query->paginate(20)->withQueryString();

        // Data pendukung untuk filter dropdown
        $actorIds = ModerationLog::query()->select('actor_id')->distinct()->pluck('actor_id');
        $actors = User::query()->whereIn('id', $actorIds)->orderBy('name')->get();

        $actions = ModerationAction::all();
        $targetTypes = [
            'event' => 'Acara',
            'user' => 'Pengguna',
            'organization' => 'Organisasi',
            'organizer_application' => 'Pengajuan Organisasi',
            'faculty' => 'Fakultas',
            'study_program' => 'Program Studi',
            'category' => 'Kategori Acara',
        ];

        // Metrik ringkasan
        $totalLogsCount = ModerationLog::query()->count();
        $todayLogsCount = ModerationLog::query()->whereDate('created_at', Carbon::today())->count();
        $userModerationCount = ModerationLog::query()->where('target_type', 'user')->count();
        $eventModerationCount = ModerationLog::query()->where('target_type', 'event')->count();

        return view('admin.logs.index', [
            'logs' => $logs,
            'actors' => $actors,
            'actions' => $actions,
            'targetTypes' => $targetTypes,
            'search' => $search,
            'selectedAction' => $action,
            'selectedActorId' => $actorId,
            'selectedTargetType' => $targetType,
            'dateFrom' => $dateFrom,
            'dateTo' => $dateTo,
            'totalLogsCount' => $totalLogsCount,
            'todayLogsCount' => $todayLogsCount,
            'userModerationCount' => $userModerationCount,
            'eventModerationCount' => $eventModerationCount,
        ]);
    }

    /**
     * Ekspor log moderasi ke format CSV (F-33).
     */
    public function export(Request $request): StreamedResponse
    {
        $this->authorizeSuperadmin($request->user());

        $query = $this->buildFilterQuery($request);
        $filename = 'log-moderasi-temukampus-'.now()->format('Ymd-His').'.csv';

        return response()->streamDownload(function () use ($query) {
            $handle = fopen('php://output', 'w');
            if ($handle === false) {
                return;
            }

            // UTF-8 BOM untuk kompatibilitas Microsoft Excel
            fwrite($handle, "\xEF\xBB\xBF");

            // Header CSV
            fputcsv($handle, [
                'ID',
                'Waktu (WIB)',
                'Aktor',
                'Email Aktor',
                'Aksi',
                'Jenis Target',
                'ID Target',
                'Nama/Judul Target',
                'Alasan',
                'Rincian Perubahan (Meta)',
            ]);

            $query->chunk(200, function ($logs) use ($handle) {
                /** @var Collection<int, ModerationLog> $logs */
                foreach ($logs as $log) {
                    $metaString = '';
                    if (! empty($log->meta)) {
                        $metaString = json_encode($log->meta, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '';
                    }

                    $actorName = $log->actor !== null ? $log->actor->name : 'Sistem';
                    $actorEmail = $log->actor !== null ? $log->actor->email : '-';

                    fputcsv($handle, [
                        $log->id,
                        $log->created_at->format('Y-m-d H:i:s'),
                        $actorName,
                        $actorEmail,
                        $log->actionLabel(),
                        $log->targetTypeLabel(),
                        $log->target_id,
                        $log->targetTitle(),
                        $log->reason ?? '-',
                        $metaString,
                    ]);
                }
            });

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Cache-Control' => 'no-store, no-cache',
        ]);
    }

    /**
     * Bangun query log dengan filter yang konsisten antara tabel dan ekspor.
     *
     * @return Builder<ModerationLog>
     */
    protected function buildFilterQuery(Request $request): Builder
    {
        $search = trim((string) $request->input('q', ''));
        $action = trim((string) $request->input('action', ''));
        $actorId = $request->input('actor_id');
        $targetType = trim((string) $request->input('target_type', ''));
        $dateFrom = $request->input('date_from');
        $dateTo = $request->input('date_to');

        $query = ModerationLog::query()
            ->with('actor')
            ->orderByDesc('id');

        if ($search !== '') {
            $query->where(function (Builder $q) use ($search) {
                $q->where('reason', 'like', "%{$search}%")
                    ->orWhere('action', 'like', "%{$search}%")
                    ->orWhereHas('actor', function (Builder $aq) use ($search) {
                        $aq->where('name', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%");
                    });
            });
        }

        if ($action !== '' && $action !== 'all') {
            $query->where('action', $action);
        }

        if ($actorId !== null && $actorId !== '' && $actorId !== 'all') {
            $query->where('actor_id', (int) $actorId);
        }

        if ($targetType !== '' && $targetType !== 'all') {
            $query->where('target_type', $targetType);
        }

        if ($dateFrom) {
            try {
                $parsedFrom = Carbon::parse($dateFrom)->startOfDay();
                $query->where('created_at', '>=', $parsedFrom);
            } catch (\Throwable) {
                // Ignore invalid date
            }
        }

        if ($dateTo) {
            try {
                $parsedTo = Carbon::parse($dateTo)->endOfDay();
                $query->where('created_at', '<=', $parsedTo);
            } catch (\Throwable) {
                // Ignore invalid date
            }
        }

        return $query;
    }

    /**
     * Pastikan pengguna adalah superadmin aktif.
     */
    protected function authorizeSuperadmin(?User $user): void
    {
        if (! $user || ! $user->isActive() || $user->role !== Role::Superadmin) {
            abort(403, 'Akses ditolak. Halaman khusus Superadmin.');
        }
    }
}
