{{--
    Email verifikasi akun TemuKampus.

    Ditulis dengan tabel + inline style karena banyak klien email (Gmail,
    Outlook) membuang <style> dan flexbox. Motif tiket dibuat dari border
    putus-putus, bukan gambar, supaya tetap tampil walau gambar diblokir.
--}}
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Verifikasi Email TemuKampus</title>
</head>
<body style="margin:0;padding:0;background-color:#F4F6FB;font-family:'Helvetica Neue',Helvetica,Arial,sans-serif;color:#12162B;">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background-color:#F4F6FB;padding:28px 12px;">
    <tr>
        <td align="center">
            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:520px;background-color:#FFFFFF;border-radius:20px;overflow:hidden;box-shadow:0 12px 32px rgba(18,22,43,0.10);">

                {{-- Header cobalt dengan motif tiket --}}
                <tr>
                    <td style="background-color:#2447F5;background-image:linear-gradient(135deg,#2447F5 0%,#1B38C9 100%);padding:26px 28px 22px;">
                        <table role="presentation" width="100%" cellpadding="0" cellspacing="0">
                            <tr>
                                <td width="44" valign="middle">
                                    <div style="width:40px;height:40px;background-color:#FFFFFF;border-radius:11px;text-align:center;line-height:40px;font-size:20px;color:#2447F5;font-weight:bold;">
                                        &#127915;
                                    </div>
                                </td>
                                <td valign="middle" style="padding-left:12px;">
                                    <div style="color:#FFFFFF;font-size:16px;font-weight:800;letter-spacing:-0.2px;">TemuKampus</div>
                                    <div style="color:rgba(255,255,255,0.75);font-size:11px;">Universitas Mercu Buana</div>
                                </td>
                            </tr>
                        </table>
                        <div style="margin-top:18px;display:inline-block;padding:4px 10px;border:1px solid rgba(255,255,255,0.35);border-radius:999px;color:#FFFFFF;font-size:9px;letter-spacing:1.1px;font-weight:700;">
                            VERIFIKASI EMAIL
                        </div>
                        <div style="margin-top:10px;color:#FFFFFF;font-size:22px;line-height:1.25;font-weight:800;">
                            Satu langkah lagi, {{ $name ?? 'Kawan Kampus' }}!
                        </div>
                        <div style="margin-top:6px;color:rgba(255,255,255,0.82);font-size:13px;line-height:1.5;">
                            Masukkan kode di bawah ini pada halaman verifikasi TemuKampus untuk mengaktifkan akunmu.
                        </div>
                    </td>
                </tr>

                {{-- Kode OTP gaya tiket --}}
                <tr>
                    <td style="padding:26px 28px 8px;">
                        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border:2px dashed #2447F5;border-radius:16px;background-color:#E9EDFE;">
                            <tr>
                                <td align="center" style="padding:18px 12px 6px;">
                                    <div style="font-size:10px;letter-spacing:1.4px;color:#5C6482;font-weight:700;">KODE VERIFIKASI</div>
                                    <div style="font-size:38px;line-height:1.15;letter-spacing:10px;font-weight:800;color:#2447F5;font-family:'Courier New',Courier,monospace;">
                                        {{ $code }}
                                    </div>
                                </td>
                            </tr>
                            <tr>
                                <td align="center" style="padding:0 12px 16px;">
                                    <div style="font-size:11px;color:#5C6482;">Berlaku 60 menit &middot; hanya bisa dipakai sekali</div>
                                </td>
                            </tr>
                        </table>
                    </td>
                </tr>

                {{-- Tombol utama --}}
                <tr>
                    <td align="center" style="padding:18px 28px 4px;">
                        <a href="{{ $url }}" style="display:inline-block;background-color:#2447F5;color:#FFFFFF;text-decoration:none;font-size:14px;font-weight:800;padding:14px 28px;border-radius:12px;">
                            Verifikasi Email Saya
                        </a>
                    </td>
                </tr>

                {{-- Tautan cadangan --}}
                <tr>
                    <td style="padding:16px 28px 4px;">
                        <div style="font-size:11px;color:#5C6482;line-height:1.6;">
                            Tombol tidak berfungsi? Salin tautan ini ke browser:
                        </div>
                        <div style="margin-top:6px;font-size:10px;line-height:1.6;color:#2447F5;word-break:break-all;">
                            {{ $url }}
                        </div>
                    </td>
                </tr>

                {{-- Catatan --}}
                <tr>
                    <td style="padding:18px 28px 0;">
                        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background-color:#FFF4EC;border-left:4px solid #FF7A2F;border-radius:8px;">
                            <tr>
                                <td style="padding:12px 14px;font-size:11px;line-height:1.6;color:#12162B;">
                                    <strong>Bukan kamu yang mendaftar?</strong> Abaikan email ini — akun tidak akan aktif tanpa kode di atas.
                                </td>
                            </tr>
                        </table>
                    </td>
                </tr>

                {{-- Footer --}}
                <tr>
                    <td style="padding:22px 28px 26px;">
                        <div style="border-top:1px solid #E4E7F0;padding-top:14px;font-size:10px;line-height:1.7;color:#8A90A6;text-align:center;">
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
