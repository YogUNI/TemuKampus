@php($c = config('temukampus.palette'))
<tr>
<td style="padding: 18px 28px 24px;">
<table class="footer" align="center" width="570" cellpadding="0" cellspacing="0" role="presentation">
<tr>
<td class="content-cell" align="center" style="border-top: 1px solid {{ $c['border'] }}; padding-top: 16px;">
<p style="margin: 0; color: {{ $c['ink_faint'] }}; font-size: 11px; line-height: 1.7; text-align: center;">
&copy; {{ date('Y') }} TemuKampus &middot; Universitas Mercu Buana<br>
Email otomatis dari sistem pendaftaran acara &mdash; mohon tidak dibalas.
</p>
</td>
</tr>
</table>
</td>
</tr>
