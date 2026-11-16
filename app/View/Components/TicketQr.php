<?php

namespace App\View\Components;

use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\View\Component;
use Illuminate\View\View;

/**
 * QR tiket untuk halaman detail tiket.
 *
 * Payload-nya PERSIS sama dengan yang dipindai aplikasi panitia
 * (`ticket_code`, mis. `TK-V6ZG3Z`), jadi hasil pindai dari web maupun kamera
 * aplikasi berakhir di endpoint check-in yang sama.
 *
 * Dirender sebagai SVG inline (bukan PNG) supaya tetap tajam saat dicetak atau
 * diperbesar, dan tidak butuh JavaScript.
 */
class TicketQr extends Component
{
    public function __construct(
        public string $code,
        public int $size = 200,
        public int $margin = 1,
    ) {}

    public function render(): View
    {
        $writer = new Writer(
            new ImageRenderer(
                new RendererStyle($this->size, $this->margin),
                new SvgImageBackEnd
            )
        );

        // BaconQrCode menyertakan prolog XML di depan SVG; prolog itu tidak
        // sah untuk SVG inline di dalam HTML dan membuat QR gagal dirender.
        $svg = preg_replace('/<\?xml.*?\?>\s*/s', '', $writer->writeString($this->code));

        return view('components.ticket-qr', [
            'svg' => $svg,
        ]);
    }
}
