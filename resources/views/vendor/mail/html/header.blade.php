@props(['url'])
@php($c = config('temukampus.palette'))
<tr>
<td class="header" style="background-color: {{ $c['cobalt'] }}; padding: 22px 28px;">
<a href="{{ $url }}" style="display: inline-block; text-decoration: none;">
<span style="display: block; color: {{ $c['surface'] }}; font-family: 'Plus Jakarta Sans', 'Segoe UI', Helvetica, Arial, sans-serif; font-size: 19px; font-weight: 800; letter-spacing: -0.2px; line-height: 1.2;">
TemuKampus
</span>
<span style="display: block; margin-top: 2px; color: rgba(255,255,255,0.72); font-family: 'Plus Jakarta Sans', 'Segoe UI', Helvetica, Arial, sans-serif; font-size: 11px; letter-spacing: 0.2px;">
Universitas Mercu Buana
</span>
</a>
</td>
</tr>
