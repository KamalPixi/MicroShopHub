@php
    $branding = \App\Support\MailBranding::resolve();
@endphp
<x-mail::layout :title="$branding['storeName']" :primary-color="$branding['primaryColor']" :secondary-color="$branding['secondaryColor']">
{{-- Header --}}
<x-slot:header>
<x-mail::header
    :url="$branding['storeUrl']"
    :logo-url="$branding['logoUrl']"
    :store-name="$branding['storeName']"
    :store-slogan="$branding['storeSlogan']"
    :primary-color="$branding['primaryColor']"
>
{{ $branding['storeName'] }}
</x-mail::header>
</x-slot:header>

{{-- Body --}}
{!! $slot !!}

{{-- Subcopy --}}
@isset($subcopy)
<x-slot:subcopy>
<x-mail::subcopy>
{!! $subcopy !!}
</x-mail::subcopy>
</x-slot:subcopy>
@endisset

{{-- Footer --}}
<x-slot:footer>
<x-mail::footer>
{{ $branding['copyright'] }}
@if(!empty($branding['supportEmail']))
&nbsp;&middot;&nbsp;[{{ $branding['supportEmail'] }}](mailto:{{ $branding['supportEmail'] }})
@endif
</x-mail::footer>
</x-slot:footer>
</x-mail::layout>
