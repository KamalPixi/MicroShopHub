@props([
    'url',
    'color' => 'primary',
    'align' => 'center',
])
@php
    $branding = \App\Support\MailBranding::resolve();
    $btnColor = match ($color) {
        'success', 'green' => '#16a34a',
        'error', 'red' => $branding['secondaryColor'],
        default => $branding['primaryColor'],
    };
@endphp
<table class="action" align="{{ $align }}" width="100%" cellpadding="0" cellspacing="0" role="presentation">
<tr>
<td align="{{ $align }}">
<table width="100%" border="0" cellpadding="0" cellspacing="0" role="presentation">
<tr>
<td align="{{ $align }}">
<table border="0" cellpadding="0" cellspacing="0" role="presentation">
<tr>
<td>
<a href="{{ $url }}" class="button button-{{ $color }}" target="_blank" rel="noopener" style="background-color: {{ $btnColor }}; border-top: 10px solid {{ $btnColor }}; border-bottom: 10px solid {{ $btnColor }}; border-left: 22px solid {{ $btnColor }}; border-right: 22px solid {{ $btnColor }}; border-radius: 8px; color: #ffffff; display: inline-block; font-size: 14px; font-weight: 700; text-decoration: none;">{!! $slot !!}</a>
</td>
</tr>
</table>
</td>
</tr>
</table>
</td>
</tr>
</table>
