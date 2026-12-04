<x-mail::message>
@if(!empty($heading))
# {{ $heading }}
@endif

{!! nl2br(e(trim((string) $body))) !!}

@if(!empty($actionUrl) && !empty($actionText))
<x-mail::button :url="$actionUrl">
{{ $actionText }}
</x-mail::button>
@endif
</x-mail::message>
