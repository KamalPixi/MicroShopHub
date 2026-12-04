@props(['url', 'logoUrl' => null, 'storeName' => null, 'storeSlogan' => null, 'primaryColor' => '#053682'])
@php
    $branding = \App\Support\MailBranding::resolve();
    $resolvedLogo = $logoUrl ?: $branding['logoUrl'];
    $resolvedName = $storeName ?: (trim((string) $slot) !== '' && trim((string) $slot) !== 'Laravel' ? trim((string) $slot) : $branding['storeName']);
    $resolvedSlogan = $storeSlogan !== null ? $storeSlogan : $branding['storeSlogan'];
    $resolvedPrimary = $primaryColor ?: $branding['primaryColor'];
@endphp
<tr>
<td class="header" style="padding: 26px 0 18px 0; text-align: center;">
<a href="{{ $url ?: $branding['storeUrl'] }}" style="display: inline-block; text-decoration: none; color: #0f172a;">
<table cellpadding="0" cellspacing="0" border="0" align="center" role="presentation">
<tr>
@if($resolvedLogo)
<td style="vertical-align: middle; padding-right: 12px;">
<img src="{{ $resolvedLogo }}" alt="{{ $resolvedName }} Logo" width="44" height="44" style="display: block; width: 44px; height: 44px; border-radius: 12px; object-fit: cover; border: 1px solid #e2e8f0; background-color: #ffffff;">
</td>
@endif
<td style="vertical-align: middle; text-align: left;">
<div style="font-size: 20px; font-weight: 800; line-height: 1.15; color: {{ $resolvedPrimary }}; letter-spacing: -0.02em;">{{ $resolvedName }}</div>
@if($resolvedSlogan)
<div style="font-size: 11px; font-weight: 600; line-height: 1.3; color: #64748b; margin-top: 2px; letter-spacing: 0.04em; text-transform: uppercase;">{{ $resolvedSlogan }}</div>
@endif
</td>
</tr>
</table>
</a>
</td>
</tr>
