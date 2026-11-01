<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ApplicationStatus;
use App\Enums\OrganizationStatus;
use App\Enums\Role;
use App\Models\Event;
use App\Models\ModerationLog;
use App\Models\Organization;
use App\Models\OrganizerApplication;
use App\Models\Registration;
use App\Models\User;
use App\Support\ModerationAction;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

/**
 * Ringkasan superadmin (F-29, docs/04-DESIGN.md §6.7).
 *
 * Angka di-cache 60 detik sebagai ARRAY skalar — bukan koleksi Eloquent —
 * supaya cache store tidak pernah menyimpan model (model yang di-cache akan
 * rusak saat di-unserialize). Pemeriksaan role superadmin masih inline sampai
 * policy lengkap di Fase 5.
 */
class DashboardController
{
    public const CACHE_KEY = 'admin.dashboard.v1';

    public function __invoke(Request $request): View
    {
        /** @var User|null $user */
        $user = $request->user();

        if (! $user || $user->role !== Role::Superadmin) {
            abort(403, 'Akses ditolak. Halaman khusus Superadmin.');
        }

        if ($request->has('refresh')) {
            Cache::forget(self::CACHE_KEY);
        }

        $data = Cache::remember(self::CACHE_KEY, 60, fn (): array => $this->collect());

        return view('admin.dashboard', $data);
    }

    /**
     * @return array<string, mixed>
     */
    private function collect(): array
    {
        $now = now();
        $sevenDaysAgo = $now->copy()->subDays(7);
        $thirtyDaysAgo = $now->copy()->subDays(30);

        return [
            'asOf' => $now->translatedFormat('j F Y, H.i'),

            'usersTotal' => User::query()->count(),
            'usersNew7d' => User::query()->where('created_at', '>=', $sevenDaysAgo)->count(),
            'organizationsActive' => Organization::query()->where('status', OrganizationStatus::Active)->count(),
            'eventsUpcoming' => Event::query()->visible()->upcoming()->count(),
            'registrations30d' => Registration::query()->where('created_at', '>=', $thirtyDaysAgo)->count(),
            'applicationsPending' => OrganizerApplication::query()->where('status', ApplicationStatus::Pending)->count(),

            'applications' => $this->latestApplications(),
            'logs' => $this->latestLogs(),
            'unknownPrograms' => $this->unknownPrograms(),
        ];
    }

    /**
     * @return array<int, array{id: int, applicant: string, organization: string, created_at: string}>
     */
    private function latestApplications(): array
    {
        $applications = OrganizerApplication::query()
            ->with(['user', 'organization'])
            ->where('status', ApplicationStatus::Pending)
            ->latest('id')
            ->limit(5)
            ->get();

        $rows = [];

        foreach ($applications as $application) {
            $orgName = $application->organization_id === null
                ? $application->proposed_org_name
                : ($application->organization !== null ? $application->organization->name : $application->proposed_org_name);

            $rows[] = [
                'id' => $application->id,
                'applicant' => $application->user->name,
                'organization' => $orgName,
                'created_at' => $application->created_at->translatedFormat('j M, H.i'),
            ];
        }

        return $rows;
    }

    /**
     * @return array<int, array{id: int, actor: string, action: string, target: string, time: string}>
     */
    private function latestLogs(): array
    {
        $logs = ModerationLog::query()
            ->with('actor')
            ->latest('id')
            ->limit(6)
            ->get();

        $rows = [];

        foreach ($logs as $log) {
            $actorName = $log->actor ? $log->actor->name : __('admin.dashboard.system');
            $targetTypeKey = 'admin.dashboard.target.'.$log->target_type;
            $targetLabel = __($targetTypeKey);
            if ($targetLabel === $targetTypeKey) {
                $targetLabel = ucfirst((string) $log->target_type);
            }

            $rows[] = [
                'id' => $log->id,
                'actor' => $actorName,
                'action' => ModerationAction::label($log->action),
                'target' => $targetLabel.' #'.$log->target_id,
                'time' => $log->created_at->translatedFormat('j M, H.i'),
            ];
        }

        return $rows;
    }

    /**
     * Akun yang NIM-nya tidak cocok dengan program studi mana pun (F-29).
     *
     * @return array<int, array{id: int, name: string, nim: string}>
     */
    private function unknownPrograms(): array
    {
        $accounts = User::query()
            ->whereNotNull('nim')
            ->whereNull('study_program_id')
            ->latest('id')
            ->limit(5)
            ->get(['id', 'name', 'nim']);

        $rows = [];

        foreach ($accounts as $account) {
            $rows[] = [
                'id' => $account->id,
                'name' => $account->name,
                'nim' => (string) $account->nim,
            ];
        }

        return $rows;
    }
}
