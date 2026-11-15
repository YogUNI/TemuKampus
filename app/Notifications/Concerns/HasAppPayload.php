<?php

namespace App\Notifications\Concerns;

use Illuminate\Support\Facades\Route;

/**
 * Payload notifikasi dalam aplikasi (channel `database`).
 *
 * Semua kelas notifikasi mengirim bentuk yang sama supaya lonceng di aplikasi
 * bisa merender satu komponen untuk kategori apa pun:
 *
 * ```
 * {
 *   "title": "Pendaftaran terkonfirmasi",
 *   "message": "Kamu terdaftar di Seminar AI. Kode tiket TK-XXXXXX.",
 *   "category": "registration",   // registration|event|organization|account
 *   "icon": "ticket",             // kunci ikon di aplikasi
 *   "action": { "label": "Lihat tiket", "route": "/tickets/TK-XXXXXX" }
 * }
 * ```
 *
 * `action.route` memakai rute aplikasi (bukan URL web), jadi aplikasi bisa
 * langsung membuka layar yang tepat.
 */
trait HasAppPayload
{
    /**
     * Kanal notifikasi: tersimpan di database **dan** dikirim lewat email.
     *
     * @return array<int, string>
     */
    protected function appChannels(): array
    {
        return ['database', 'mail'];
    }

    /**
     * @param  array{label: string, route: string}|null  $action
     * @return array<string, mixed>
     */
    protected function appPayload(
        string $title,
        string $message,
        string $category,
        ?array $action = null,
        string $icon = 'bell',
    ): array {
        return [
            'title' => $title,
            'message' => $message,
            'category' => $category,
            'icon' => $icon,
            'action' => $action,
        ];
    }

    /**
     * URL web yang setara, bila rutenya ada (dipakai untuk notifikasi web).
     */
    protected function webUrl(string $routeName, mixed $parameters = []): ?string
    {
        return Route::has($routeName) ? route($routeName, $parameters) : null;
    }
}
