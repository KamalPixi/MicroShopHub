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

<div class="max-w-2xl mx-auto px-4 sm:px-6 lg:px-8 py-6">
    <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">
        @php
            $statusSummary = match (true) {
                $isPickup => 'We are preparing your order for in-store collection.',
                (bool) $order->sendcloud_service_point_id => 'We are preparing your order for dispatch to your selected pickup point.',
                default => 'We have received your order and are preparing it for shipment.',
            };
        @endphp

        <div class="p-5 border-b border-gray-100 text-center">
            <div class="w-11 h-11 bg-green-100 text-green-600 rounded-full flex items-center justify-center mx-auto mb-2.5">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" />
                </svg>
            </div>
            <h1 class="text-lg font-bold text-gray-900">{{ __('store.order_placed_successfully') }}</h1>
            <p class="text-xs text-gray-500 mt-1">{{ $statusSummary }}</p>
            <div class="mt-2.5 inline-flex flex-wrap items-center justify-center gap-2 rounded-full bg-gray-100 px-3 py-1 text-xs text-gray-600">
                <span class="font-mono font-bold text-gray-900">#{{ $order->order_number }}</span>
                <span class="text-gray-400">·</span>
                <span>{{ $order->created_at?->format('d M Y, h:i A') }}</span>
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 divide-y sm:divide-y-0 sm:divide-x divide-gray-100 bg-gray-50/70 border-b border-gray-100 text-xs">
            <div class="p-4 space-y-2">
                <p class="text-[11px] text-gray-400 uppercase font-semibold tracking-wide">Order & Payment</p>
                <div class="flex items-center justify-between gap-2">
                    <span class="text-gray-500">{{ __('store.status') }}</span>
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-semibold capitalize
                        {{ $order->status === 'delivered' ? 'bg-green-100 text-green-700' : ($order->status === 'cancelled' ? 'bg-red-100 text-red-700' : ($order->status === 'processing' ? 'bg-blue-100 text-blue-700' : 'bg-amber-100 text-amber-800')) }}">
                        {{ __('store.' . $order->status) }}
                    </span>
                </div>
                <div class="flex items-center justify-between gap-2">
                    <span class="text-gray-500">{{ __('store.payment') }}</span>
                    <div class="flex items-center gap-1.5">
                        <span class="font-bold text-gray-900 uppercase">{{ str_replace('_', ' ', $order->payment_method ?? '—') }}</span>
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold capitalize {{ $order->payment_status === 'paid' ? 'bg-green-100 text-green-700' : 'bg-amber-100 text-amber-800' }}">
                            {{ $order->payment_status ? __('store.' . $order->payment_status) : __('store.pending') }}
                        </span>
                    </div>
                </div>
            </div>

            <div class="p-4 space-y-2">
                <p class="text-[11px] text-gray-400 uppercase font-semibold tracking-wide">{{ __('store.delivery_method') }}</p>
                <p class="font-bold text-gray-900 text-sm">{{ $order->shippingMethod?->name ?? 'Standard' }}</p>
                @if($isPickup)
                    <p class="text-gray-600">{{ $pickupAddress !== '' ? $pickupAddress : 'Collect your order in person from our shop.' }}</p>
                    @if($pickupHours !== '')
                        <p class="text-gray-500">Hours: {{ $pickupHours }}</p>
                    @endif
                    @if($googleMapsUrl)
                        <a href="{{ $googleMapsUrl }}" target="_blank" rel="noopener noreferrer"
                           class="cursor-pointer inline-flex items-center gap-1.5 text-xs font-semibold text-primary hover:underline pt-1">
                            <span>View on Google Maps →</span>
                        </a>
                    @endif
                @elseif($order->sendcloud_service_point_id)
                    <div class="flex flex-wrap items-center justify-between gap-2 rounded-lg border px-2.5 py-1.5" style="background-color: #eef2ff; border-color: #c7d2fe; color: #312e81;">
                        <span class="font-semibold">{{ $order->sendcloud_service_point_name ?: 'Service Point' }}</span>
                        <span class="font-mono text-[10px] font-semibold shrink-0">#{{ $order->sendcloud_service_point_id }}</span>
                    </div>
                @elseif($order->shippingAddress)
                    <p class="text-gray-600 leading-relaxed">
                        {{ $order->shippingAddress->name }} — {{ $order->shippingAddress->address_line1 }},
                        {{ $order->shippingAddress->city }} {{ $order->shippingAddress->postal_code }}
                    </p>
                @endif
            </div>
        </div>

        <div class="px-4 py-2 divide-y divide-gray-100">
            @foreach($order->items as $item)
                @php
                    $thumb = $item->product?->image_url;
                @endphp
                <div class="py-3 flex items-center justify-between gap-3 text-sm">
                    <div class="flex items-center gap-3 min-w-0">
                        <div class="w-11 h-11 bg-gray-100 rounded-lg overflow-hidden border border-gray-200 shrink-0 flex items-center justify-center">
                            @if($thumb)
                                <img src="{{ $thumb }}" alt="{{ $item->product?->name ?? 'Product' }}" class="w-full h-full object-cover">
                            @else
                                <svg class="w-5 h-5 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z" />
                                </svg>
                            @endif
                        </div>
                        <div class="min-w-0">
                            <p class="font-semibold text-gray-900">{{ $item->product?->name ?? $item->name ?? 'Product' }}</p>
                            <p class="text-xs text-gray-500">{{ __('store.qty') }}: {{ $item->quantity }} × {{ $currencySymbol }}{{ number_format($item->price, 2) }}</p>
                        </div>
                    </div>
                    <p class="font-bold text-gray-900 shrink-0">{{ $currencySymbol }}{{ number_format($item->total ?? ($item->price * $item->quantity), 2) }}</p>
                </div>
            @endforeach
        </div>

        <div class="p-4 bg-gray-50 border-t border-gray-100 space-y-2 text-xs">
            <div class="flex justify-between text-gray-600">
                <span>{{ __('store.subtotal') }}</span>
                <span class="font-medium text-gray-800">{{ $currencySymbol }}{{ number_format($order->subtotal, 2) }}</span>
            </div>
            @if((float) ($order->discount ?? $order->discount_amount ?? 0) > 0)
                <div class="flex justify-between text-green-600">
                    <span>{{ __('store.discount') }}</span>
                    <span class="font-medium">-{{ $currencySymbol }}{{ number_format($order->discount ?? $order->discount_amount, 2) }}</span>
                </div>
            @endif
            <div class="flex justify-between text-gray-600">
                <span>{{ __('store.shipping') }}</span>
                <span class="font-medium text-gray-800">{{ (float) $order->shipping_cost <= 0 ? 'Free' : $currencySymbol . number_format($order->shipping_cost, 2) }}</span>
            </div>
            <div class="flex justify-between text-sm font-bold text-gray-900 pt-2 border-t border-gray-200">
                <span>{{ __('store.total') }}</span>
                <span class="text-primary">{{ $currencySymbol }}{{ number_format($order->total, 2) }}</span>
            </div>
        </div>

        <div class="p-4 border-t border-gray-100 flex flex-wrap items-center justify-between gap-3">
            <a href="{{ route('store.index') }}" class="cursor-pointer rounded-lg bg-primary px-4 py-2 text-xs font-bold text-white hover:bg-primary/90 transition">
                {{ __('store.continue_shopping') }}
            </a>
            <a href="{{ auth()->check() ? route('customer.orders.show', $order) : route('login') }}" class="cursor-pointer rounded-lg border border-gray-200 bg-white px-4 py-2 text-xs font-semibold text-gray-700 hover:bg-gray-50 transition">
                {{ auth()->check() ? 'View Order Details' : __('store.login') }}
            </a>
        </div>
    </div>
</div>
@endsection
