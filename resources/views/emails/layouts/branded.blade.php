{{--
    Kerangka email TemuKampus (dipakai semua email transaksional).

    Ditulis dengan tabel + inline style karena klien email membuang <style> dan
    flexbox; motif tiket dibuat dari border putus-putus, bukan gambar, supaya
    tetap tampil walau gambar diblokir. Warna diambil dari
    config('temukampus.palette') — view dilarang menyimpan hex sendiri.

    Variabel: pageTitle, badge, heading, intro, codeLabel, code, codeNote,
    actionLabel, actionUrl, noteTitle, noteBody.
--}}
@php
    $c = config('temukampus.palette');
    $tahun = date('Y');
    $name = null;
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $pageTitle }}</title>
</head>
<body style="margin:0;padding:0;background-color:{{ $c['paper'] }};font-family:'Helvetica Neue',Helvetica,Arial,sans-serif;color:{{ $c['ink'] }};">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background-color:{{ $c['paper'] }};padding:28px 12px;">
    <tr>
        <td align="center">
            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:520px;background-color:{{ $c['surface'] }};border-radius:20px;overflow:hidden;box-shadow:0 12px 32px rgba(18,22,43,0.10);">

                {{-- Header cobalt dengan motif tiket --}}
                <tr>
                    <td style="background-color:{{ $c['cobalt'] }};background-image:linear-gradient(135deg,{{ $c['cobalt'] }} 0%,{{ $c['cobalt_dark'] }} 100%);padding:26px 28px 22px;">
                        <table role="presentation" width="100%" cellpadding="0" cellspacing="0">
                            <tr>
                                <td width="44" valign="middle">
                                    <div style="width:40px;height:40px;background-color:{{ $c['surface'] }};border-radius:11px;text-align:center;line-height:40px;font-size:20px;color:{{ $c['cobalt'] }};font-weight:bold;">
                                        TK
                                    </div>
                                </td>
                                <td valign="middle" style="padding-left:12px;">
                                    <div style="color:{{ $c['surface'] }};font-size:16px;font-weight:800;letter-spacing:-0.2px;">TemuKampus</div>
                                    <div style="color:rgba(255,255,255,0.75);font-size:11px;">Universitas Mercu Buana</div>
                                </td>
                            </tr>
                        </table>
                        <div style="margin-top:18px;display:inline-block;padding:4px 10px;border:1px solid rgba(255,255,255,0.35);border-radius:999px;color:{{ $c['surface'] }};font-size:9px;letter-spacing:1.1px;font-weight:700;">
                            {{ $badge }}
                        </div>
                        <div style="margin-top:10px;color:{{ $c['surface'] }};font-size:22px;line-height:1.25;font-weight:800;">
                            {{ $heading }}
                        </div>
                        <div style="margin-top:6px;color:rgba(255,255,255,0.82);font-size:13px;line-height:1.5;">
                            {{ $intro }}
                        </div>
                    </td>
                </tr>

                {{-- Kode OTP gaya tiket --}}
                <tr>
                    <td style="padding:26px 28px 8px;">
                        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border:2px dashed {{ $c['cobalt'] }};border-radius:16px;background-color:{{ $c['cobalt_soft'] }};">
                            <tr>
                                <td align="center" style="padding:18px 12px 6px;">
                                    <div style="font-size:10px;letter-spacing:1.4px;color:{{ $c['ink_muted'] }};font-weight:700;">{{ $codeLabel }}</div>
                                    <div style="font-size:38px;line-height:1.15;letter-spacing:10px;font-weight:800;color:{{ $c['cobalt'] }};font-family:'Courier New',Courier,monospace;">
                                        {{ $code }}
                                    </div>
                                </td>
                            </tr>
                            <tr>
                                <td align="center" style="padding:0 12px 16px;">
                                    <div style="font-size:11px;color:{{ $c['ink_muted'] }};">{{ $codeNote }}</div>
                                </td>
                            </tr>
                        </table>
                    </td>
                </tr>

                {{-- Tombol utama --}}
                <tr>
                    <td align="center" style="padding:18px 28px 4px;">
                        <a href="{{ $actionUrl }}" style="display:inline-block;background-color:{{ $c['cobalt'] }};color:{{ $c['surface'] }};text-decoration:none;font-size:14px;font-weight:800;padding:14px 28px;border-radius:12px;">
                            {{ $actionLabel }}
                        </a>
                    </td>
                </tr>

                {{-- Tautan cadangan --}}
                <tr>
                    <td style="padding:16px 28px 4px;">
                        <div style="font-size:11px;color:{{ $c['ink_muted'] }};line-height:1.6;">
                            Tombol tidak berfungsi? Salin tautan ini ke browser:
                        </div>
                        <div style="margin-top:6px;font-size:10px;line-height:1.6;color:{{ $c['cobalt'] }};word-break:break-all;">
                            {{ $actionUrl }}
                        </div>
                    </td>
                </tr>

                {{-- Catatan --}}
                <tr>
                    <td style="padding:18px 28px 0;">
                        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background-color:{{ $c['signal_soft'] }};border-left:4px solid {{ $c['signal'] }};border-radius:8px;">
                            <tr>
                                <td style="padding:12px 14px;font-size:11px;line-height:1.6;color:{{ $c['ink'] }};">
                                    <strong>{{ $noteTitle }}</strong> {{ $noteBody }}
                                </td>
                            </tr>
                        </table>
                    </td>
                </tr>

                {{-- Footer --}}
                <tr>
                    <td style="padding:22px 28px 26px;">
                        <div style="border-top:1px solid {{ $c['border'] }};padding-top:14px;font-size:10px;line-height:1.7;color:{{ $c['ink_faint'] }};text-align:center;">
                            &copy; {{ date('Y') }} TemuKampus &middot; Universitas Mercu Buana<br>
                            Email otomatis, mohon tidak dibalas.
                        </div>
                    </td>
                </tr>
            </table>
        </td>
    </tr>
</table>
</body>
</html>
