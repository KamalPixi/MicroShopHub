@extends('store.layouts.app')

@section('title', 'Order Confirmed #' . $order->order_number)

@section('content')
@php
    $currencySymbol = $order->currency?->symbol ?: ($order->currency_code ? $order->currency_code . ' ' : '€');
    $isPickup = ($order->shippingMethod?->type ?? 'flat_rate') === 'local_pickup';
    $pickupAddress = trim((string) ($pickupSettings['shop_pickup_address'] ?? ''));
    $pickupHours = trim((string) ($pickupSettings['shop_pickup_hours'] ?? ''));
    $pickupLat = trim((string) ($pickupSettings['shop_pickup_latitude'] ?? ''));
    $pickupLng = trim((string) ($pickupSettings['shop_pickup_longitude'] ?? ''));
    $hasCoords = $pickupLat !== '' && $pickupLng !== '';
    $googleMapsUrl = $hasCoords
        ? 'https://www.google.com/maps?q=' . urlencode($pickupLat . ',' . $pickupLng)
        : ($pickupAddress !== '' ? 'https://www.google.com/maps/search/?api=1&query=' . urlencode($pickupAddress) : null);
@endphp

<div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8 py-6 md:py-8">
    <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">
        <div class="p-6 border-b border-gray-100 text-center">
            <div class="w-12 h-12 bg-green-100 text-green-600 rounded-full flex items-center justify-center mx-auto mb-3">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" />
                </svg>
            </div>
            <h1 class="text-xl font-bold text-gray-900">{{ __('store.order_placed_successfully') }}</h1>
            <p class="text-sm text-gray-500 mt-1">
                Order <span class="font-semibold text-gray-900">#{{ $order->order_number }}</span> · {{ $order->created_at?->format('d M Y, h:i A') }}
            </p>
        </div>

        <div class="grid grid-cols-2 sm:grid-cols-4 gap-4 p-4 bg-gray-50 border-b border-gray-100 text-xs">
            <div>
                <p class="text-gray-400 uppercase font-semibold">{{ __('store.status') }}</p>
                <p class="mt-0.5 font-bold text-gray-900 capitalize">{{ __('store.' . $order->status) }}</p>
            </div>
            <div>
                <p class="text-gray-400 uppercase font-semibold">{{ __('store.payment') }}</p>
                <p class="mt-0.5 font-bold text-gray-900 uppercase">
                    {{ str_replace('_', ' ', $order->payment_method ?? '—') }}
                    <span class="ml-1 text-[10px] px-1.5 py-0.5 rounded {{ $order->payment_status === 'paid' ? 'bg-green-100 text-green-700' : 'bg-amber-100 text-amber-800' }}">
                        {{ $order->payment_status ? __('store.' . $order->payment_status) : __('store.pending') }}
                    </span>
                </p>
            </div>
            <div>
                <p class="text-gray-400 uppercase font-semibold">{{ __('store.delivery_method') }}</p>
                <p class="mt-0.5 font-bold text-gray-900">{{ $order->shippingMethod?->name ?? 'Standard' }}</p>
            </div>
            <div>
                <p class="text-gray-400 uppercase font-semibold">{{ __('store.total') }}</p>
                <p class="mt-0.5 font-bold text-primary">{{ $currencySymbol }}{{ number_format($order->total, 2) }}</p>
            </div>
        </div>

        @if($isPickup)
            <div class="p-4 border-b border-gray-100 bg-amber-50/60 flex flex-wrap items-center justify-between gap-3 text-xs">
                <div class="space-y-1">
                    <p class="font-bold text-gray-900">Shop Collection Details</p>
                    <p class="text-gray-700">{{ $pickupAddress !== '' ? $pickupAddress : 'Collect your order in person from our shop.' }}</p>
                    @if($pickupHours !== '')
                        <p class="text-gray-500">Hours: {{ $pickupHours }}</p>
                    @endif
                </div>
                @if($googleMapsUrl)
                    <a href="{{ $googleMapsUrl }}" target="_blank" rel="noopener noreferrer"
                       class="inline-flex items-center gap-2 rounded-lg border border-gray-300 bg-white px-3 py-2 text-xs font-semibold text-gray-800 shadow-sm hover:bg-gray-50">
                        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                            <path d="M12 2C8.13 2 5 5.13 5 9c0 5.25 7 13 7 13s7-7.75 7-13c0-3.87-3.13-7-7-7z" fill="#EA4335"/>
                            <circle cx="12" cy="9" r="2.5" fill="#FFFFFF"/>
                        </svg>
                        <span>Google Maps</span>
                    </a>
                @endif
            </div>
        @elseif($order->shippingAddress)
            <div class="p-4 border-b border-gray-100 text-xs">
                <p class="text-gray-400 uppercase font-semibold mb-1">{{ __('store.shipping_address') }}</p>
                <p class="text-gray-800 font-medium">
                    {{ $order->shippingAddress->name }} — {{ $order->shippingAddress->address_line1 }},
                    {{ $order->shippingAddress->city }} {{ $order->shippingAddress->postal_code }}
                </p>
            </div>
        @endif

        <div class="p-4 divide-y divide-gray-100">
            @foreach($order->items as $item)
                <div class="py-2.5 flex items-center justify-between text-sm">
                    <div>
                        <p class="font-semibold text-gray-900">{{ $item->name }}</p>
                        <p class="text-xs text-gray-500">{{ __('store.qty') }}: {{ $item->quantity }} × {{ $currencySymbol }}{{ number_format($item->price, 2) }}</p>
                    </div>
                    <p class="font-bold text-gray-900">{{ $currencySymbol }}{{ number_format($item->total ?? ($item->price * $item->quantity), 2) }}</p>
                </div>
            @endforeach
        </div>

        <div class="p-4 bg-gray-50 border-t border-gray-100 space-y-1.5 text-xs">
            <div class="flex justify-between text-gray-600">
                <span>{{ __('store.subtotal') }}</span>
                <span>{{ $currencySymbol }}{{ number_format($order->subtotal, 2) }}</span>
            </div>
            @if((float) $order->discount_amount > 0)
                <div class="flex justify-between text-green-600">
                    <span>{{ __('store.discount') }}</span>
                    <span>-{{ $currencySymbol }}{{ number_format($order->discount_amount, 2) }}</span>
                </div>
            @endif
            <div class="flex justify-between text-gray-600">
                <span>{{ __('store.shipping') }}</span>
                <span>{{ (float) $order->shipping_cost <= 0 ? 'Free' : $currencySymbol . number_format($order->shipping_cost, 2) }}</span>
            </div>
            <div class="flex justify-between text-sm font-bold text-gray-900 pt-2 border-t border-gray-200">
                <span>{{ __('store.total') }}</span>
                <span class="text-primary">{{ $currencySymbol }}{{ number_format($order->total, 2) }}</span>
            </div>
        </div>

        <div class="p-4 border-t border-gray-100 flex flex-wrap items-center justify-between gap-3">
            <a href="{{ route('store.index') }}" class="rounded-lg bg-primary px-4 py-2 text-xs font-bold text-white hover:bg-primary/90 transition">
                {{ __('store.continue_shopping') }}
            </a>
            <a href="{{ auth()->check() ? route('customer.dashboard') : route('login') }}" class="rounded-lg border border-gray-200 bg-white px-4 py-2 text-xs font-semibold text-gray-700 hover:bg-gray-50 transition">
                {{ auth()->check() ? __('store.my_orders') : __('store.login') }}
            </a>
        </div>
    </div>
</div>
@endsection
