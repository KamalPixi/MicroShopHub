<div class="mx-auto">
    <div class="flex items-center justify-between mb-3">
        <div class="flex items-center gap-3">
            <a href="{{ route('admin.orders.index') }}" class="inline-flex items-center gap-1.5 rounded-lg border border-gray-200 bg-white px-3 py-1.5 text-xs font-semibold text-gray-700 hover:bg-gray-50 hover:text-gray-900 transition">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" />
                </svg>
                <span>Back</span>
            </a>
            <div>
                <h1 class="text-base font-bold text-gray-900">Order #{{ $order->order_number ?? $order->id }}</h1>
                <p class="text-[11px] text-gray-500">Placed {{ $order->created_at?->format('Y-m-d H:i') }}</p>
            </div>
        </div>
        <div class="flex items-center gap-2">
            <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold
                {{ $order->status === 'delivered' ? 'bg-green-100 text-green-700' : ($order->status === 'cancelled' ? 'bg-red-100 text-red-700' : ($order->status === 'processing' ? 'bg-blue-100 text-blue-700' : 'bg-yellow-100 text-yellow-700')) }}">
                {{ ucfirst($order->status) }}
            </span>
        </div>
    </div>

    @if (session('message'))
        <div class="mb-4 rounded-lg bg-green-50 border border-green-100 px-4 py-3 text-sm text-green-700">
            {{ session('message') }}
        </div>
    @endif

    <script>
        document.addEventListener('click', function (event) {
            const button = event.target.closest('[data-copy]');
            if (!button) return;
            const value = button.getAttribute('data-copy') || '';
            if (!value) return;
            navigator.clipboard?.writeText(value).then(() => {
                if (typeof window.showAdminToast === 'function') {
                    window.showAdminToast('Copied to clipboard');
                }
            });
        });
    </script>

    @php
        $defaultCurrency = \App\Models\Currency::getActive();
        $defaultSymbol = $defaultCurrency?->symbol ?? '$';
        $defaultCode = $defaultCurrency?->code ?? 'BDT';
        $currencySymbol = $order->currency?->symbol ?? '';
        $currencyCode = $order->currency_code ?? '';
        $resolvedCode = $currencyCode ?: $defaultCode;
        $displaySymbol = $currencySymbol ?: ($resolvedCode ? $resolvedCode . ' ' : $defaultSymbol);
    @endphp

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-3">
        <div class="lg:col-span-2 space-y-3">
            <div class="bg-white border border-gray-200 rounded-lg p-4">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div class="flex flex-wrap items-center gap-3 flex-1 min-w-0">
                        <span class="text-xs font-bold text-gray-800 uppercase tracking-wide shrink-0">Order Action</span>
                        <select wire:model.live="statusSelection" class="w-44 border border-gray-300 rounded-lg px-3 py-2 text-xs focus:border-primary focus:ring-primary appearance-none bg-white">
                            <option value="">Select status...</option>
                            <option value="pending">Pending</option>
                            <option value="processing">Processing</option>
                            <option value="delivered">Delivered</option>
                            <option value="cancelled">Cancelled</option>
                        </select>
                        <label for="notifyCustomer" class="inline-flex items-center gap-1.5 text-xs text-gray-600 cursor-pointer select-none">
                            <input id="notifyCustomer" type="checkbox" wire:model="notifyCustomer" class="h-3.5 w-3.5 text-primary border-gray-300 rounded focus:ring-primary">
                            <span>Notify customer</span>
                        </label>
                    </div>
                    <button type="button" wire:click="saveOrderAction" wire:confirm="Save this order action?"
                        class="cursor-pointer bg-primary text-white text-xs font-semibold rounded-lg px-4 py-2 hover:bg-primary shrink-0">
                        Update Status
                    </button>
                </div>
                @if($statusSelection === 'cancelled' && $order->payment?->checkout_reference && $order->payment->status === 'pending')
                    <label class="mt-2 flex items-start gap-2 text-xs text-gray-700">
                        <input type="checkbox" wire:model="gatewayClosed" class="mt-0.5">
                        I verified at the gateway that this payment can no longer complete.
                    </label>
                @endif
                @error('statusSelection') <p class="text-xs text-red-600 mt-2">{{ $message }}</p> @enderror
            </div>

            <div class="bg-white border border-gray-200 rounded-lg p-4">
                <div class="flex items-center justify-between mb-3">
                    <h2 class="text-xs font-bold text-gray-800 uppercase tracking-wide">Order Items</h2>
                    <span class="text-[11px] text-gray-500">{{ $order->items->count() }} {{ $order->items->count() === 1 ? 'item' : 'items' }}</span>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-xs text-left">
                        <thead class="bg-gray-50 text-gray-600">
                            <tr>
                                <th class="px-3 py-2 font-semibold">Product</th>
                                <th class="px-3 py-2 font-semibold">Variation</th>
                                <th class="px-3 py-2 font-semibold text-right">Qty</th>
                                <th class="px-3 py-2 font-semibold text-right">Price</th>
                                <th class="px-3 py-2 font-semibold text-right">Total</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @forelse($order->items as $item)
                                <tr>
                                    <td class="px-3 py-2">
                                        <p class="font-medium text-gray-900 text-sm">{{ $item->name }}</p>
                                        <p class="text-[11px] text-gray-400">#{{ $item->product_id }}</p>
                                    </td>
                                    <td class="px-3 py-2 text-gray-600">
                                        @if($item->attributes)
                                            @foreach($item->attributes as $attrKey => $attrValue)
                                                <div>{{ $attrKey }}: {{ $attrValue }}</div>
                                            @endforeach
                                        @else
                                            —
                                        @endif
                                    </td>
                                    <td class="px-3 py-2 text-right font-medium text-gray-800">{{ $item->quantity }}</td>
                                    <td class="px-3 py-2 text-right text-gray-700">{{ $displaySymbol }}{{ number_format($item->price, 2) }}</td>
                                    <td class="px-3 py-2 text-right font-semibold text-gray-900">{{ $displaySymbol }}{{ number_format($item->price * $item->quantity, 2) }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="p-3 text-center text-gray-500">No items found.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="bg-white border border-gray-200 rounded-lg p-4">
                <div class="flex flex-wrap items-center justify-between gap-2 pb-3 mb-3 border-b border-gray-100">
                    <h2 class="text-xs font-bold text-gray-800 uppercase tracking-wide">Delivery Details</h2>
                    <div class="flex items-center gap-1.5 text-xs">
                        <span class="text-gray-500">Method:</span>
                        <span class="font-semibold text-gray-900">{{ $order->shippingMethod?->name ?? '—' }}</span>
                        @if($order->shippingMethod?->type === 'local_pickup')
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold bg-amber-100 text-amber-800">Collect from Shop</span>
                        @endif
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-3 text-xs">
                    <div class="rounded-lg bg-gray-50/70 border border-gray-100 p-3">
                        <div class="flex items-center justify-between mb-1">
                            <p class="text-[11px] font-semibold text-gray-500 uppercase">Shipping Address</p>
                            @php
                                $shippingAddressText = trim(collect([
                                    $order->shippingAddress?->name,
                                    $order->shippingAddress?->address_line1,
                                    trim(($order->shippingAddress?->city ?? '').' '.($order->shippingAddress?->state ?? '').' '.($order->shippingAddress?->postal_code ?? '')),
                                ])->filter()->implode(', '));
                            @endphp
                            <button type="button" class="cursor-pointer text-gray-400 hover:text-gray-700" data-copy="{{ $shippingAddressText }}" title="Copy address">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5h7a2 2 0 012 2v7"/>
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 9h7a2 2 0 012 2v7H7a2 2 0 01-2-2V9z"/>
                                </svg>
                            </button>
                        </div>
                        <p class="text-gray-800 leading-relaxed">
                            <span class="font-medium">{{ $order->shippingAddress?->name ?? '—' }}</span><br>
                            {{ $order->shippingAddress?->address_line1 ?? '' }}<br>
                            {{ $order->shippingAddress?->city ?? '' }} {{ $order->shippingAddress?->state ?? '' }} {{ $order->shippingAddress?->postal_code ?? '' }}
                        </p>
                    </div>
                    <div class="rounded-lg bg-gray-50/70 border border-gray-100 p-3">
                        <div class="flex items-center justify-between mb-1">
                            <p class="text-[11px] font-semibold text-gray-500 uppercase">Billing Address</p>
                            @php
                                $billingAddressText = trim(collect([
                                    $order->billingAddress?->name,
                                    $order->billingAddress?->address_line1,
                                    trim(($order->billingAddress?->city ?? '').' '.($order->billingAddress?->state ?? '').' '.($order->billingAddress?->postal_code ?? '')),
                                ])->filter()->implode(', '));
                            @endphp
                            <button type="button" class="cursor-pointer text-gray-400 hover:text-gray-700" data-copy="{{ $billingAddressText }}" title="Copy address">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5h7a2 2 0 012 2v7"/>
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 9h7a2 2 0 012 2v7H7a2 2 0 01-2-2V9z"/>
                                </svg>
                            </button>
                        </div>
                        <p class="text-gray-800 leading-relaxed">
                            <span class="font-medium">{{ $order->billingAddress?->name ?? '—' }}</span><br>
                            {{ $order->billingAddress?->address_line1 ?? '' }}<br>
                            {{ $order->billingAddress?->city ?? '' }} {{ $order->billingAddress?->state ?? '' }} {{ $order->billingAddress?->postal_code ?? '' }}
                        </p>
                    </div>
                </div>

                @if(($sendcloudEnabled && $order->shippingMethod?->type !== 'local_pickup') || $order->sendcloud_parcel_id)
                    <div class="mt-3 rounded-lg border border-gray-200 bg-gray-50/70 p-3 space-y-2.5">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="text-xs font-bold text-gray-800 uppercase tracking-wide">Sendcloud Gateway</span>
                                @if($sendcloudEnabled)
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold {{ $sendcloudMode === 'production' ? 'bg-green-100 text-green-700' : 'bg-amber-100 text-amber-800' }}">
                                        {{ $sendcloudMode === 'production' ? 'Live' : 'Test Mode' }}
                                    </span>
                                @endif
                                @if($order->shipping_status)
                                    <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold bg-blue-100 text-blue-700">{{ $order->shipping_status }}</span>
                                @endif
                            </div>

                            @if($order->sendcloud_parcel_id)
                                <button type="button" wire:click="refreshSendcloudParcel" wire:loading.attr="disabled" wire:target="refreshSendcloudParcel" class="cursor-pointer inline-flex items-center gap-1.5 border border-gray-300 bg-white hover:bg-gray-50 disabled:opacity-60 disabled:cursor-not-allowed text-gray-700 rounded-lg px-4 py-2 text-xs font-semibold shadow-sm">
                                    <svg wire:loading wire:target="refreshSendcloudParcel" class="animate-spin h-3.5 w-3.5 text-gray-600" fill="none" viewBox="0 0 24 24">
                                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path>
                                    </svg>
                                    <span wire:loading.remove wire:target="refreshSendcloudParcel">Refresh Tracking</span>
                                    <span wire:loading wire:target="refreshSendcloudParcel">Refreshing...</span>
                                </button>
                            @elseif($sendcloudEnabled)
                                <div class="flex flex-wrap items-center gap-2">
                                    <input type="text" inputmode="numeric" pattern="[0-9]*" wire:model="sendcloudMethodOverride" placeholder="Method ID (optional)" class="w-44 border border-gray-300 bg-white rounded-lg px-3 py-2 text-xs font-mono focus:border-primary focus:ring-primary">
                                    <button type="button" wire:click="createSendcloudParcel" wire:loading.attr="disabled" wire:target="createSendcloudParcel" class="cursor-pointer inline-flex items-center gap-1.5 bg-primary hover:bg-primary disabled:opacity-60 disabled:cursor-not-allowed text-white rounded-lg px-4 py-2 text-xs font-semibold shadow-sm">
                                        <svg wire:loading wire:target="createSendcloudParcel" class="animate-spin h-3.5 w-3.5 text-white" fill="none" viewBox="0 0 24 24">
                                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path>
                                        </svg>
                                        <span wire:loading.remove wire:target="createSendcloudParcel">Create Sendcloud Parcel</span>
                                        <span wire:loading wire:target="createSendcloudParcel">Creating Parcel...</span>
                                    </button>
                                </div>
                            @endif
                        </div>

                        @if($order->sendcloud_service_point_id)
                            <div class="flex flex-wrap items-center justify-between gap-2 rounded-lg border px-3 py-2 text-xs" style="background-color: #eef2ff; border-color: #c7d2fe; color: #312e81;">
                                <div class="flex items-center gap-2 min-w-0">
                                    <svg class="w-4 h-4 shrink-0" style="color: #4f46e5;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a2 2 0 01-2.828 0l-4.243-4.243a8 8 0 1111.314 0z" />
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                                    </svg>
                                    <span class="font-semibold shrink-0">Pickup Point:</span>
                                    <span>{{ $order->sendcloud_service_point_name ?: 'Service Point' }}</span>
                                </div>
                                <span class="px-2 py-0.5 rounded font-mono text-[11px] font-semibold shrink-0" style="background-color: #e0e7ff; color: #3730a3;">
                                    #{{ $order->sendcloud_service_point_id }}
                                </span>
                            </div>
                        @endif

                        @if($order->sendcloud_parcel_id)
                            <div class="grid grid-cols-1 md:grid-cols-3 gap-3 text-xs bg-white p-3 rounded-lg border border-gray-200">
                                <div>
                                    <span class="font-semibold text-gray-500 uppercase block">Parcel ID</span>
                                    <span class="font-mono text-gray-800">{{ $order->sendcloud_parcel_id }}</span>
                                </div>
                                <div>
                                    <span class="font-semibold text-gray-500 uppercase block">Tracking Number</span>
                                    @if($order->tracking_url)
                                        <a href="{{ $order->tracking_url }}" target="_blank" rel="noopener noreferrer" class="font-mono text-blue-600 hover:underline">
                                            {{ $order->tracking_number ?: 'Track Parcel' }}
                                        </a>
                                    @else
                                        <span class="font-mono text-gray-800">{{ $order->tracking_number ?: '—' }}</span>
                                    @endif
                                </div>
                                <div>
                                    <span class="font-semibold text-gray-500 uppercase block">Shipping Label</span>
                                    @if($order->shipping_label_url)
                                        <a href="{{ $order->shipping_label_url }}" target="_blank" rel="noopener noreferrer" class="text-blue-600 font-semibold hover:underline">
                                            Download Label PDF
                                        </a>
                                    @else
                                        <span class="text-gray-500">Not requested</span>
                                    @endif
                                </div>
                            </div>
                        @endif
                    </div>
                @endif
            </div>

            <div x-data="{ open: @json($errors->has('emailSubject') || $errors->has('emailMessage')) }" class="bg-white border border-gray-200 rounded-lg p-4">
                <button type="button" @click="open = !open" class="cursor-pointer w-full flex flex-wrap items-center justify-between gap-2 text-left">
                    <h2 class="text-xs font-bold text-gray-800 uppercase tracking-wide">Message Customer</h2>
                    <div class="flex items-center gap-2 text-xs text-gray-500">
                        <span>To: <span class="font-medium text-gray-800">{{ $order->user?->email ?? ($order->billingAddress?->email ?? '—') }}</span></span>
                        <svg class="w-4 h-4 text-gray-400 transition-transform duration-200" :class="open ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                        </svg>
                    </div>
                </button>
                <div x-show="open" x-cloak class="mt-3 pt-3 border-t border-gray-100 space-y-2.5 text-xs">
                    <div>
                        <input type="text" wire:model.live="emailSubject" class="w-full border border-gray-300 rounded-lg px-3 py-1.5 text-sm focus:border-primary focus:ring-primary" placeholder="Subject (e.g. Order update)">
                        @error('emailSubject') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <textarea rows="3" wire:model.live="emailMessage" class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:border-primary focus:ring-primary" placeholder="Write your message to the customer..."></textarea>
                        @error('emailMessage') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                    </div>
                    <div class="flex justify-end">
                        <button type="button" wire:click="sendCustomerEmail" wire:loading.attr="disabled" class="cursor-pointer bg-primary text-white text-xs font-semibold rounded-lg px-4 py-2 hover:bg-primary">
                            Send Email
                        </button>
                    </div>
                </div>
            </div>

            <div x-data="{ open: false }" class="bg-white border border-gray-200 rounded-lg p-4">
                <button type="button" @click="open = !open" class="cursor-pointer w-full flex items-center justify-between gap-2 text-left">
                    <div class="flex items-center gap-2">
                        <h2 class="text-xs font-bold text-gray-800 uppercase tracking-wide">Email History</h2>
                        <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold bg-gray-100 text-gray-600">{{ $order->emailLogs->count() }}</span>
                    </div>
                    <svg class="w-4 h-4 text-gray-400 transition-transform duration-200" :class="open ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                    </svg>
                </button>
                <div x-show="open" x-cloak class="mt-3 pt-3 border-t border-gray-100 overflow-x-auto">
                    <table class="w-full text-xs text-left">
                        <thead class="bg-gray-50 text-gray-600">
                            <tr>
                                <th class="px-3 py-1.5 font-semibold">Sent At</th>
                                <th class="px-3 py-1.5 font-semibold">To</th>
                                <th class="px-3 py-1.5 font-semibold">Subject</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @forelse($order->emailLogs->sortByDesc('sent_at') as $log)
                                <tr>
                                    <td class="px-3 py-1.5 text-gray-600">{{ $log->sent_at?->format('Y-m-d H:i') ?? $log->created_at?->format('Y-m-d H:i') }}</td>
                                    <td class="px-3 py-1.5 text-gray-700">{{ $log->to_email }}</td>
                                    <td class="px-3 py-1.5 text-gray-900">{{ $log->subject }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="3" class="p-3 text-center text-gray-500">No emails sent yet.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

        </div>

        <div class="space-y-3">
            @if($order->offlinePayments->isNotEmpty())
                <div class="bg-white border border-gray-200 rounded-lg p-4">
                    <h2 class="text-xs font-bold text-gray-800 uppercase tracking-wide mb-3">Offline Payment Proof</h2>
                    @error('offlinePayment') <p class="mb-2 text-xs text-red-600">{{ $message }}</p> @enderror
                    <div class="space-y-2.5 text-xs">
                        @foreach($order->offlinePayments as $payment)
                            <div class="border border-gray-200 rounded-lg p-3">
                                <div class="flex items-center justify-between">
                                    <div>
                                        <div class="font-semibold text-gray-800">{{ $payment->method_name }}</div>
                                        <div class="text-xs text-gray-500">
                                            Status:
                                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-semibold
                                                {{ $payment->status === 'approved' ? 'bg-green-100 text-green-700' : ($payment->status === 'rejected' ? 'bg-red-100 text-red-700' : 'bg-yellow-100 text-yellow-700') }}">
                                                {{ ucfirst($payment->status) }}
                                            </span>
                                        </div>
                                    </div>
                                    <div class="flex items-center gap-2">
                                        @if($payment->attachment_path)
                                            <a href="{{ route('admin.orders.payment-proof', [$order, $payment->id]) }}" target="_blank" class="text-xs text-primary hover:underline font-bold flex items-center gap-1">
                                                <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"></path></svg>
                                                View Proof
                                            </a>
                                        @endif
                                    </div>
                                </div>
                                <div class="mt-2 text-xs text-gray-600">
                                    <div>Amount: {{ $displaySymbol }}{{ number_format($payment->amount, 2) }}</div>
                                    @if($payment->reference)
                                        <div>Reference: {{ $payment->reference }}</div>
                                    @endif
                                    @if($payment->instructions)
                                        <div class="whitespace-pre-line">Instructions: {{ $payment->instructions }}</div>
                                    @endif
                                    @if($payment->reviewed_at)
                                        <div>Reviewed: {{ $payment->reviewed_at->format('Y-m-d H:i') }}</div>
                                    @endif
                                </div>
                                @if($payment->status === 'pending')
                                    <div class="mt-3 flex items-center gap-2">
                                        <button type="button" wire:click="approveOfflinePayment({{ $payment->id }})" wire:confirm="Approve this offline payment?" class="cursor-pointer admin-action-btn admin-action-success" title="Approve">
                                            <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                                            </svg>
                                        </button>
                                        <button type="button" wire:click="rejectOfflinePayment({{ $payment->id }})" wire:confirm="Reject this offline payment?" class="cursor-pointer admin-action-btn admin-action-delete" title="Reject">
                                            <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3m5 0H6" />
                                            </svg>
                                        </button>
                                    </div>
                                @endif
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

            <div class="bg-white border border-gray-200 rounded-lg p-4">
                <div class="flex items-center justify-between mb-3">
                    <h2 class="text-xs font-bold text-gray-800 uppercase tracking-wide">Payment & Order Summary</h2>
                    <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold
                        {{ ($order->payment_status ?? '') === 'paid' ? 'bg-green-100 text-green-700' : (($order->payment_status ?? '') === 'failed' ? 'bg-red-100 text-red-700' : 'bg-amber-100 text-amber-800') }}">
                        {{ ucfirst(str_replace('_', ' ', $order->payment_status ?? 'pending')) }}
                    </span>
                </div>
                <div class="space-y-2 text-xs">
                    <div class="flex justify-between text-gray-600">
                        <span>Payment Method</span>
                        <span class="font-semibold text-gray-900 uppercase">{{ $order->payment_method ?? '—' }}</span>
                    </div>
                    <div class="flex justify-between text-gray-600">
                        <span>Currency</span>
                        <span class="font-semibold text-gray-900">{{ $resolvedCode ?: 'N/A' }}</span>
                    </div>
                    <div class="border-t border-gray-100 pt-2 flex justify-between text-gray-600">
                        <span>Subtotal</span>
                        <span class="font-semibold text-gray-900">{{ $displaySymbol }}{{ number_format($order->subtotal, 2) }}</span>
                    </div>
                    @if((float) $order->discount > 0 || $order->discounts->isNotEmpty())
                        <div class="flex justify-between text-gray-600">
                            <span>Discount</span>
                            <span class="font-semibold text-green-700">- {{ $displaySymbol }}{{ number_format($order->discount, 2) }}</span>
                        </div>
                    @endif
                    @if($order->discounts->isNotEmpty())
                        <div class="flex justify-between text-gray-600">
                            <span>Coupon</span>
                            <span class="font-mono font-semibold text-gray-900">{{ $order->discounts->pluck('code')->join(', ') }}</span>
                        </div>
                    @endif
                    <div class="flex justify-between text-gray-600">
                        <span>Shipping</span>
                        <span class="font-semibold text-gray-900">{{ $displaySymbol }}{{ number_format($order->shipping_cost, 2) }}</span>
                    </div>
                    <div class="border-t border-gray-200 pt-2 flex justify-between text-sm text-gray-900">
                        <span class="font-bold">Order Total</span>
                        <span class="font-bold">{{ $displaySymbol }}{{ number_format($order->total, 2) }}</span>
                    </div>
                </div>

                @if($order->transactions->isNotEmpty())
                    <div class="mt-3 space-y-2 border-t border-gray-100 pt-3 text-xs">
                        @foreach($order->transactions->sortBy('created_at') as $entry)
                            <div class="flex items-start justify-between gap-2">
                                <div>
                                    <p>{{ $entry->type === 'credit' ? 'Payment received' : 'Refund' }} · {{ $entry->created_at->format('d M Y, H:i') }}</p>
                                    @if($reference = $entry->type === 'credit' ? $order->payment?->transaction_id : $entry->reference)
                                        <p class="break-all text-gray-500">{{ $reference }}</p>
                                    @endif
                                </div>
                                <span class="shrink-0 font-semibold">{{ $entry->type === 'debit' ? '−' : '' }}{{ $displaySymbol }}{{ number_format($entry->amount, 2) }}</span>
                            </div>
                        @endforeach
                    </div>
                @endif

                @if($order->payment_status === 'pending' && in_array($order->payment_method, ['cod', 'pay_at_shop'], true) && $order->status !== 'cancelled')
                    <form wire:submit="recordManualPayment" class="mt-3 space-y-2 border-t border-gray-100 pt-3 text-xs">
                        <label class="flex items-center justify-between gap-2">Date received
                            <input type="date" wire:model="paymentDate" class="rounded-lg border-gray-300 text-xs">
                        </label>
                        @error('paymentDate') <p class="text-red-600">{{ $message }}</p> @enderror
                        <button type="submit" class="cursor-pointer rounded-lg bg-primary px-4 py-2 font-semibold text-white">Record Payment</button>
                    </form>
                @endif
                @if(in_array($order->payment?->status, ['paid', 'partially_refunded'], true) && $order->payment->amount > 0)
                    <form wire:submit="recordRefund" class="mt-3 space-y-2 border-t border-gray-100 pt-3 text-xs">
                        <p class="text-gray-600">Record a refund after issuing it through the original payment method.</p>
                        <label class="block">Refund amount ({{ $resolvedCode }})
                            <input type="number" min="0.01" step="0.01" wire:model="refundAmount" class="block w-full rounded-lg border-gray-300 text-xs">
                        </label>
                        <label class="block">Refund reference
                            <input type="text" maxlength="128" wire:model="refundReference" class="block w-full rounded-lg border-gray-300 text-xs">
                        </label>
                        <label class="block">Refund date
                            <input type="date" wire:model="refundDate" class="block w-full rounded-lg border-gray-300 text-xs">
                        </label>
                        @foreach(['refundAmount', 'refundReference', 'refundDate'] as $field)
                            @error($field) <p class="text-red-600">{{ $message }}</p> @enderror
                        @endforeach
                        <button type="submit" class="cursor-pointer rounded-lg border border-gray-300 px-4 py-2 font-semibold text-gray-800">Record Refund</button>
                    </form>
                @endif
            </div>

            <div class="bg-white border border-gray-200 rounded-lg p-4">
                <h2 class="text-xs font-bold text-gray-800 uppercase tracking-wide mb-3">Customer</h2>
                <div class="text-xs text-gray-700 space-y-1.5">
                    <p class="text-sm font-semibold text-gray-900">{{ $order->user?->name ?? 'Guest' }}</p>
                    <div class="flex items-center justify-between gap-2">
                        <p class="break-all text-gray-600">{{ $order->user?->email ?? ($order->billingAddress?->email ?? '—') }}</p>
                        @php
                            $customerEmail = $order->user?->email ?? $order->billingAddress?->email ?? '';
                        @endphp
                        <button type="button" class="cursor-pointer text-gray-400 hover:text-gray-700 shrink-0" data-copy="{{ $customerEmail }}" title="Copy email">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5h7a2 2 0 012 2v7"/>
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 9h7a2 2 0 012 2v7H7a2 2 0 01-2-2V9z"/>
                            </svg>
                        </button>
                    </div>
                    <div class="pt-2 mt-2 border-t border-gray-100 flex items-center justify-between text-[11px] text-gray-500">
                        <span>Orders: <strong class="text-gray-800">{{ $customerOrderCount }}</strong></span>
                        <span>Net receipts: <strong class="text-gray-800">{{ $displaySymbol }}{{ number_format($customerTotalSpend, 2) }}</strong></span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
