<?php

namespace App\Actions\Registration;

use App\Enums\RegistrationStatus;
use App\Models\Event;
use App\Models\Registration;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Ekspor data pendaftar acara ke format CSV streaming aman (F-25, E-43, docs/03-IMPLEMENTATION-PLAN.md §9.6).
 *
 * Fitur utama:
 * 1. Output streaming langsung (response()->streamDownload) dengan chunk(500) agar memori O(1).
 * 2. UTF-8 Byte Order Mark (BOM) di awal berkas agar Microsoft Excel di Windows membaca karakter dengan benar.
 * 3. Proteksi Formula Injection (CWE-1236, E-43) pada seluruh masukan pengguna (=, +, -, @, \t, \r diberi prefiks ').
 * 4. Penamaan berkas standar: peserta-{slug}-{YYYYMMDD}.csv.
 * 5. Filter status: default hanya confirmed (?status=semua untuk semua status pendaftaran).
 */
class ExportRegistrationsCsv
{
    /**
     * Eksekusi ekspor berkas CSV secara streaming.
     *
     * @param  array<string, mixed>  $filters
     */
    public function handle(Event $event, array $filters = []): StreamedResponse
    {
        $statusFilter = $filters['status'] ?? null;
        $search = isset($filters['search']) ? trim((string) $filters['search']) : null;
        $sort = (string) ($filters['sort'] ?? 'waktu_asc');

        /** @var Builder<Registration> $query */
        $query = $event->registrations()
            ->with(['user.studyProgram']);

        // Default F-25: hanya confirmed. Bila 'semua' atau 'all', tidak difilter.
        if ($statusFilter === 'semua' || $statusFilter === 'all') {
            // Semua status diikutsertakan
        } elseif ($statusFilter !== null && $statusFilter !== '') {
            $enumStatus = RegistrationStatus::tryFrom((string) $statusFilter);
            if ($enumStatus !== null) {
                $query->where('status', $enumStatus);
            } else {
                $query->where('status', RegistrationStatus::Confirmed);
            }
        } else {
            $query->where('status', RegistrationStatus::Confirmed);
        }

        // Filter pencarian jika diisi
        if ($search !== null && $search !== '') {
            $query->where(function (Builder $q) use ($search) {
                $q->where('ticket_code', 'like', "%{$search}%")
                    ->orWhereHas('user', function (Builder $uq) use ($search) {
                        $uq->where('name', 'like', "%{$search}%")
                            ->orWhere('nim', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%")
                            ->orWhere('phone', 'like', "%{$search}%");
                    });
            });
        }

        // Pengurutan data (default: waktu_asc agar urut pendaftaran pertama)
        match ($sort) {
            'waktu_desc' => $query->orderBy('registrations.created_at', 'desc')->orderBy('registrations.id', 'desc'),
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
            default => $query->orderBy('registrations.created_at', 'asc')->orderBy('registrations.id', 'asc'),
        };

        $filename = sprintf(
            'peserta-%s-%s.csv',
            $event->slug,
            now()->timezone('Asia/Jakarta')->format('Ymd')
        );

        return response()->streamDownload(function () use ($query) {
            $handle = fopen('php://output', 'wb');

            if ($handle === false) {
                return;
            }

            // 1. Output UTF-8 BOM untuk Excel
            fwrite($handle, "\xEF\xBB\xBF");

            // 2. Baris Header CSV
            fputcsv($handle, [
                'No',
                'Kode Tiket',
                'Nama Peserta',
                'NIM',
                'Email',
                'Program Studi / Institusi',
                'Angkatan',
                'Nomor WhatsApp',
                'Status Pendaftaran',
                'Nominal Tagihan (Rp)',
                'Waktu Pendaftaran (WIB)',
            ]);

            // 3. Streaming data per chunk 500
            $rowNumber = 1;

            $query->chunk(500, function ($registrations) use ($handle, &$rowNumber) {
                /** @var Registration $registration */
                foreach ($registrations as $registration) {
                    $user = $registration->user;

                    $institution = $user->isUmbStudent()
                        ? ($user->studyProgram ? $user->studyProgram->name : 'Mahasiswa UMB')
                        : ($user->institution_name ?: 'Eksternal');

                    $cohort = $user->isUmbStudent() && $user->cohort_year
                        ? (string) $user->cohort_year
                        : '-';

                    $nim = $user->isUmbStudent() && $user->nim
                        ? (string) $user->nim
                        : '-';

                    $phone = $user->phone ?? '-';

                    $waktuWib = $registration->created_at
                        ? $registration->created_at->timezone('Asia/Jakarta')->format('d/m/Y H:i:s')
                        : '-';

                    fputcsv($handle, [
                        $rowNumber++,
                        self::escapeCsvCell($registration->ticket_code),
                        self::escapeCsvCell($user->name),
                        self::escapeCsvCell($nim),
                        self::escapeCsvCell($user->email),
                        self::escapeCsvCell($institution),
                        self::escapeCsvCell($cohort),
                        self::escapeCsvCell($phone),
                        self::escapeCsvCell($registration->status->label()),
                        $registration->amount_due,
                        self::escapeCsvCell($waktuWib),
                    ]);
                }

                if (function_exists('ob_flush')) {
                    @ob_flush();
                }
                flush();
            });

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Cache-Control' => 'no-store, no-cache, must-revalidate, post-check=0, pre-check=0',
            'Pragma' => 'no-cache',
            'Expires' => '0',
        ]);
    }

    /**
     * Sanitasi nilai sel CSV untuk mencegah Formula Injection (CWE-1236, F-25, E-43).
     *
     * Jika diawali dengan karakter =, +, -, @, \t, atau \r, berikan prefiks tanda petik tunggal (').
     */
    public static function escapeCsvCell(?string $value): string
    {
        if ($value === null || $value === '') {
            return '';
        }

        $firstChar = $value[0];

        if (in_array($firstChar, ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'".$value;
        }

        return $value;
    }
}
