@extends('store.layouts.app')

@section('title', 'Order #' . ($order->order_number ?? $order->id))

@section('content')
@php
    $user = auth()->user();
    $existingAvatar = $user->avatar ?? null;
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

<div class="bg-gradient-to-br from-gray-50 via-white to-gray-50 min-h-screen font-sans rounded-xl">
    <div class="md:hidden bg-white border-b border-gray-200 p-3 sticky top-0 z-10">
        <h1 class="text-base font-bold text-gray-900">{{ __('store.my_account') }}</h1>
    </div>

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-4 md:py-5">
        <div class="flex flex-col lg:flex-row gap-4 xl:gap-6">
            <aside class="w-full lg:w-64 flex-shrink-0">
                <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden sticky top-24">
                    <div class="p-4 border-b border-gray-100 flex items-center gap-3">
                        <div class="w-12 h-12 rounded-full overflow-hidden bg-gray-200 shrink-0">
                            @if($existingAvatar)
                                <img src="{{ Storage::url($existingAvatar) }}" class="w-full h-full object-cover">
                            @else
                                <div class="w-full h-full flex items-center justify-center bg-primary text-white text-lg font-bold">
                                    {{ substr($user->name, 0, 1) }}
                                </div>
                            @endif
                        </div>
                        <div class="min-w-0 flex-1">
                            <h2 class="font-bold text-sm text-gray-900 truncate">{{ $user->name }}</h2>
                            <p class="text-xs text-gray-500 truncate">{{ $user->email }}</p>
                            <div class="mt-1 flex flex-wrap items-center gap-1.5">
                                <span class="inline-flex items-center rounded px-1.5 py-0.5 text-[10px] font-semibold uppercase
                                    {{ $user->hasVerifiedEmail() ? 'bg-green-50 text-green-700' : 'bg-amber-50 text-amber-700' }}">
                                    {{ $user->hasVerifiedEmail() ? __('store.verified') : __('store.unverified') }}
                                </span>
                                <span class="text-[11px] text-gray-400">· {{ $user->created_at?->format('M Y') }}</span>
                            </div>
                        </div>
                    </div>

                    <nav class="p-2 space-y-1">
                        @foreach([
                            'overview' => ['label' => __('store.overview'), 'icon' => 'M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z'],
                            'orders' => ['label' => __('store.my_orders'), 'icon' => 'M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z'],
                            'addresses' => ['label' => __('store.address_book'), 'icon' => 'M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z'],
                            'profile' => ['label' => __('store.profile_settings'), 'icon' => 'M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z'],
                        ] as $key => $item)
                            <a href="{{ route('customer.dashboard', ['tab' => $key]) }}"
                               class="w-full flex items-center space-x-3 px-3 py-2 rounded-lg transition-all duration-200 text-sm font-medium border
                               {{ $key === 'orders'
                                    ? 'bg-primary text-white shadow-sm border-primary/10'
                                    : 'text-gray-600 border-transparent hover:bg-gray-50 hover:text-primary hover:border-gray-200' }}">
                                <svg class="w-4 h-4 shrink-0 {{ $key === 'orders' ? 'text-white' : 'text-gray-400' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="{{ $item['icon'] }}" />
                                </svg>
                                <span>{{ $item['label'] }}</span>
                            </a>
                        @endforeach

                        <form method="POST" action="{{ route('logout') }}" class="mt-2 pt-2 border-t border-gray-100">
                            @csrf
                            <button type="submit" class="cursor-pointer w-full flex items-center space-x-3 px-3 py-2 rounded-lg text-sm font-medium text-red-500 hover:bg-red-50 transition-colors border border-transparent hover:border-red-100">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"></path></svg>
                                <span>{{ __('store.logout') }}</span>
                            </button>
                        </form>
                    </nav>
                </div>
            </aside>

            <main class="flex-1 min-w-0 space-y-4">
                <div class="bg-white border border-gray-200 rounded-xl p-4 flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <a href="{{ route('customer.dashboard', ['tab' => 'orders']) }}" class="inline-flex items-center gap-1 text-xs font-semibold text-gray-500 hover:text-gray-900 mb-1">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" />
                            </svg>
                            <span>Back to My Orders</span>
                        </a>
                        <h1 class="text-lg font-bold text-gray-900">Order #{{ $order->order_number ?? $order->id }}</h1>
                        <p class="text-xs text-gray-500 mt-0.5">Placed {{ $order->created_at?->format('d M Y · h:i A') }}</p>
                    </div>

                    <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold capitalize
                        {{ $order->status === 'delivered' ? 'bg-green-100 text-green-700' : ($order->status === 'cancelled' ? 'bg-red-100 text-red-700' : ($order->status === 'processing' ? 'bg-blue-100 text-blue-700' : 'bg-amber-100 text-amber-800')) }}">
                        {{ __('store.' . $order->status) }}
                    </span>
                </div>

                <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 text-xs">
                    <div class="bg-white border border-gray-200 rounded-xl p-3">
                        <div class="text-[11px] font-semibold text-gray-400 uppercase">{{ __('store.status') }}</div>
                        <div class="mt-1">
                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-semibold capitalize
                                {{ $order->status === 'delivered' ? 'bg-green-100 text-green-700' : ($order->status === 'cancelled' ? 'bg-red-100 text-red-700' : ($order->status === 'processing' ? 'bg-blue-100 text-blue-700' : 'bg-amber-100 text-amber-800')) }}">
                                {{ __('store.' . $order->status) }}
                            </span>
                        </div>
                    </div>
                    <div class="bg-white border border-gray-200 rounded-xl p-3">
                        <div class="text-[11px] font-semibold text-gray-400 uppercase">{{ __('store.payment') }}</div>
                        <div class="mt-1 flex flex-wrap items-center gap-1">
                            <span class="font-bold text-gray-900 uppercase">{{ str_replace('_', ' ', $order->payment_method ?? '—') }}</span>
                            <span class="px-1.5 py-0.5 rounded text-[10px] font-semibold capitalize {{ $order->payment_status === 'paid' ? 'bg-green-100 text-green-700' : 'bg-amber-100 text-amber-800' }}">
                                {{ $order->payment_status ? __('store.' . $order->payment_status) : __('store.pending') }}
                            </span>
                        </div>
                    </div>
                    <div class="bg-white border border-gray-200 rounded-xl p-3">
                        <div class="text-[11px] font-semibold text-gray-400 uppercase">{{ __('store.delivery_method') }}</div>
                        <div class="mt-1 font-semibold text-gray-900 truncate" title="{{ $order->shippingMethod?->name ?? 'Standard' }}">
                            {{ $order->shippingMethod?->name ?? 'Standard' }}
                        </div>
                    </div>
                    <div class="bg-white border border-gray-200 rounded-xl p-3">
                        <div class="text-[11px] font-semibold text-gray-400 uppercase">{{ __('store.total') }}</div>
                        <div class="mt-1 font-bold text-primary text-sm">{{ $currencySymbol }}{{ number_format($order->total, 2) }}</div>
                    </div>
                </div>

                @if($isPickup)
                    <div class="rounded-xl border border-amber-200 bg-amber-50/70 p-4 flex flex-wrap items-center justify-between gap-3 text-xs">
                        <div class="space-y-1">
                            <p class="font-bold text-gray-900">Shop Collection Details</p>
                            <p class="text-gray-700">{{ $pickupAddress !== '' ? $pickupAddress : 'Collect your order in person from our shop.' }}</p>
                            @if($pickupHours !== '')
                                <p class="text-gray-500">Hours: {{ $pickupHours }}</p>
                            @endif
                        </div>
                        @if($googleMapsUrl)
                            <a href="{{ $googleMapsUrl }}" target="_blank" rel="noopener noreferrer"
                               class="cursor-pointer inline-flex items-center gap-2 rounded-lg border border-gray-300 bg-white px-3 py-2 text-xs font-semibold text-gray-800 shadow-sm hover:bg-gray-50">
                                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                    <path d="M12 2C8.13 2 5 5.13 5 9c0 5.25 7 13 7 13s7-7.75 7-13c0-3.87-3.13-7-7-7z" fill="#EA4335"/>
                                    <circle cx="12" cy="9" r="2.5" fill="#FFFFFF"/>
                                </svg>
                                <span>Google Maps</span>
                            </a>
                        @endif
                    </div>
                @elseif($order->sendcloud_service_point_id)
                    <div class="rounded-xl border px-4 py-3 text-xs flex flex-wrap items-center justify-between gap-2" style="background-color: #eef2ff; border-color: #c7d2fe; color: #312e81;">
                        <div class="flex items-center gap-2 min-w-0">
                            <svg class="w-4 h-4 shrink-0" style="color: #4f46e5;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a2 2 0 01-2.828 0l-4.243-4.243a8 8 0 1111.314 0z" />
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                            </svg>
                            <div class="min-w-0">
                                <p class="text-[11px] uppercase font-semibold" style="color: #4f46e5;">Selected Pickup Point</p>
                                <p class="font-bold truncate">{{ $order->sendcloud_service_point_name ?: 'Service Point' }}</p>
                            </div>
                        </div>
                        <span class="px-2 py-0.5 rounded font-mono text-[11px] font-semibold shrink-0" style="background-color: #e0e7ff; color: #3730a3;">
                            #{{ $order->sendcloud_service_point_id }}
                        </span>
                    </div>
                @endif

                @if($order->tracking_number || $order->tracking_url)
                    <div class="flex flex-wrap items-center justify-between gap-2 rounded-xl border border-blue-200 bg-blue-50 px-4 py-3 text-xs text-blue-900">
                        <span><span class="font-semibold">Tracking Number:</span> <span class="font-mono">{{ $order->tracking_number ?: 'Available' }}</span></span>
                        @if($order->tracking_url)
                            <a href="{{ $order->tracking_url }}" target="_blank" rel="noopener noreferrer" class="font-semibold text-blue-700 hover:underline">Track Parcel →</a>
                        @endif
                    </div>
                @endif

                <div class="bg-white border border-gray-200 rounded-xl overflow-hidden">
                    <div class="px-4 py-3 border-b border-gray-100 flex items-center justify-between">
                        <h2 class="text-xs font-bold text-gray-800 uppercase tracking-wide">Order Items</h2>
                        <span class="text-xs text-gray-500">{{ $order->items->count() }} {{ $order->items->count() === 1 ? 'item' : 'items' }}</span>
                    </div>
                    <div class="divide-y divide-gray-100 px-4">
                        @foreach($order->items as $item)
                            @php
                                $thumb = $item->product?->image_url;
                            @endphp
                            <div class="py-3 flex items-center justify-between gap-3">
                                <div class="flex items-center gap-3 min-w-0">
                                    <div class="w-12 h-12 bg-gray-100 rounded-lg overflow-hidden border border-gray-200 shrink-0 flex items-center justify-center">
                                        @if($thumb)
                                            <img src="{{ $thumb }}" alt="{{ $item->product?->name ?? 'Product' }}" class="w-full h-full object-cover">
                                        @else
                                            <svg class="w-5 h-5 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z" />
                                            </svg>
                                        @endif
                                    </div>
                                    <div class="min-w-0">
                                        <p class="text-sm font-bold text-gray-900 truncate">{{ $item->product?->name ?? $item->name ?? 'Product' }}</p>
                                        <p class="text-xs text-gray-500">{{ __('store.qty') }}: {{ $item->quantity }} × {{ $currencySymbol }}{{ number_format($item->price, 2) }}</p>
                                    </div>
                                </div>
                                <p class="text-sm font-bold text-gray-900 shrink-0">{{ $currencySymbol }}{{ number_format($item->price * $item->quantity, 2) }}</p>
                            </div>
                        @endforeach
                    </div>
                    <div class="bg-gray-50 border-t border-gray-100 p-4 space-y-2 text-xs">
                        <div class="flex justify-between text-gray-600">
                            <span>{{ __('store.subtotal') }}</span>
                            <span class="font-medium text-gray-900">{{ $currencySymbol }}{{ number_format($order->subtotal, 2) }}</span>
                        </div>
                        @if((float) ($order->discount ?? 0) > 0)
                            <div class="flex justify-between text-green-600">
                                <span>{{ __('store.discount') }}</span>
                                <span class="font-medium">-{{ $currencySymbol }}{{ number_format($order->discount, 2) }}</span>
                            </div>
                        @endif
                        <div class="flex justify-between text-gray-600">
                            <span>{{ __('store.shipping') }}</span>
                            <span class="font-medium text-gray-900">{{ (float) $order->shipping_cost <= 0 ? 'Free' : $currencySymbol . number_format($order->shipping_cost, 2) }}</span>
                        </div>
                        <div class="flex justify-between text-sm font-bold text-gray-900 pt-2 border-t border-gray-200">
                            <span>{{ __('store.total') }}</span>
                            <span class="text-primary">{{ $currencySymbol }}{{ number_format($order->total, 2) }}</span>
                        </div>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-xs text-gray-600">
                    <div class="bg-white border border-gray-200 rounded-xl p-4">
                        <div class="text-[11px] font-semibold text-gray-400 uppercase">{{ __('store.shipping_address') }}</div>
                        <div class="mt-2 leading-relaxed text-gray-800">
                            <span class="font-semibold">{{ $order->shippingAddress?->name ?? '—' }}</span><br>
                            {{ $order->shippingAddress?->address_line1 ?? '' }}<br>
                            {{ $order->shippingAddress?->city ?? '' }} {{ $order->shippingAddress?->state ?? '' }} {{ $order->shippingAddress?->postal_code ?? '' }}
                        </div>
                    </div>
                    <div class="bg-white border border-gray-200 rounded-xl p-4">
                        <div class="text-[11px] font-semibold text-gray-400 uppercase">{{ __('store.billing_address') }}</div>
                        <div class="mt-2 leading-relaxed text-gray-800">
                            <span class="font-semibold">{{ $order->billingAddress?->name ?? '—' }}</span><br>
                            {{ $order->billingAddress?->address_line1 ?? '' }}<br>
                            {{ $order->billingAddress?->city ?? '' }} {{ $order->billingAddress?->state ?? '' }} {{ $order->billingAddress?->postal_code ?? '' }}
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>
</div>
@endsection
