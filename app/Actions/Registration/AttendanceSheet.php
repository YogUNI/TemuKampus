<?php

namespace App\Actions\Registration;

use App\Enums\RegistrationStatus;
use App\Models\Event;
use App\Models\Registration;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Barryvdh\DomPDF\PDF as DomPdfWrapper;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Response;

/**
 * Generator lembar daftar hadir cetak A4 format PDF (F-27, ARCH §7.8, docs/03-IMPLEMENTATION-PLAN.md §9.7).
 *
 * Spesifikasi:
 * - A4 potret, font DejaVu Sans (dukungan penuh Latin-Extended / UTF-8, E-42).
 * - Hanya peserta berstatus confirmed (ARCH §7.8, F-27, E-40).
 * - Pengurutan default berdasarkan abjad nama (opsi ?urut=nim).
 * - 25 baris per halaman dengan header tabel diulang pada tiap lembar.
 * - Kolom: No, Nama Lengkap, NIM, Prodi / Institusi, Tanda Tangan (lebar TTD >= 35%).
 * - Footer dinamis: "Halaman x dari y — dicetak <waktu WIB> — <jumlah> peserta terkonfirmasi".
 * - Nama berkas standar: daftar-hadir-{slug}.pdf.
 */
class AttendanceSheet
{
    /**
     * Buat dan konfigurasi instance PDF daftar hadir untuk acara tertentu (ARCH §7.8, F-27).
     *
     * @param  array<string, mixed>  $options
     */
    public static function forEvent(Event $event, array $options = []): DomPdfWrapper
    {
        $urut = (string) ($options['urut'] ?? 'nama');

        $event->loadMissing(['organization']);

        /** @var Builder<Registration> $query */
        $query = $event->registrations()
            ->where('status', RegistrationStatus::Confirmed)
            ->with(['user.studyProgram.faculty']);

        if ($urut === 'nim') {
            $query->orderBy(
                User::select('nim')->whereColumn('users.id', 'registrations.user_id'),
                'asc'
            )->orderBy(
                User::select('name')->whereColumn('users.id', 'registrations.user_id'),
                'asc'
            );
        } else {
            $query->orderBy(
                User::select('name')->whereColumn('users.id', 'registrations.user_id'),
                'asc'
            );
        }

        $registrations = $query->get();
        $totalConfirmed = $registrations->count();
        $printedAt = now()->timezone('Asia/Jakarta');

        /** @var DomPdfWrapper $pdf */
        $pdf = Pdf::loadView('panitia.registrations.sheet', [
            'event' => $event,
            'organization' => $event->organization,
            'registrations' => $registrations,
            'totalConfirmed' => $totalConfirmed,
            'printedAt' => $printedAt,
            'urut' => $urut,
        ]);

        $pdf->setPaper('a4', 'portrait');

        return $pdf;
    }

    /**
     * Render HTTP Response berkas PDF dengan nomor halaman footer otomatis (F-27).
     *
     * @param  array<string, mixed>  $options
     */
    public function render(Event $event, array $options = []): Response
    {
        $pdf = static::forEvent($event, $options);
        $filename = sprintf('daftar-hadir-%s.pdf', $event->slug);

        // Render canvas Dompdf untuk nomor halaman footer otomatis
        $pdf->render();
        $dompdf = $pdf->getDomPDF();
        $canvas = $dompdf->getCanvas();
        $fontMetrics = $dompdf->getFontMetrics();
        $font = $fontMetrics->getFont('DejaVu Sans', 'normal');

        $totalConfirmed = $event->registrations()->where('status', RegistrationStatus::Confirmed)->count();
        $printedAtWib = now()->timezone('Asia/Jakarta')->translatedFormat('d M Y, H:i').' WIB';
        $footerText = sprintf(
            'Halaman {PAGE_NUM} dari {PAGE_COUNT} — dicetak %s — %d peserta terkonfirmasi',
            $printedAtWib,
            $totalConfirmed
        );

        // A4 portrait: lebar 595.28 pt, tinggi 841.89 pt.
        // Garis batas footer di y = 810 pt, teks footer di y = 818 pt, margin kiri x = 36 pt
        $canvas->line(36, 810, 559, 810, [0.75, 0.75, 0.75], 0.5);
        $canvas->page_text(36, 816, $footerText, $font, 8, [0.3, 0.3, 0.3]);

        $downloadMode = isset($options['download']) && (bool) $options['download'];

        if ($downloadMode) {
            return $pdf->download($filename);
        }

        return $pdf->stream($filename);
    }
}
