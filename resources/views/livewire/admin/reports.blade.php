<div class="space-y-4">
    @php
        $summary = $report['summary'] ?? [];
        $presets = [
            'today' => 'Today',
            '7days' => '7 Days',
            'month' => 'This Month',
            '30days' => '30 Days',
            'all' => 'All Time',
        ];
    @endphp

    <div class="bg-white border border-gray-200 rounded-xl p-4 shadow-sm space-y-3">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-base font-bold text-gray-900">Sales and Payments</h1>
                <p class="text-xs text-gray-500">
                    {{ $report['range_label'] ?? 'This Month' }}
                    @if(!empty($report['from_date']) && !empty($report['to_date']))
                        · {{ $report['from_date'] }} to {{ $report['to_date'] }}
                    @endif
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <label class="text-xs text-gray-700">
                    Currency
                    <select wire:model.live="currencyCode" class="ml-1 rounded-md border border-gray-300 bg-white px-2 py-1">
                        @foreach($currencies as $code => $symbol)
                            <option value="{{ $code }}">{{ $code }}</option>
                        @endforeach
                    </select>
                </label>
                <div class="inline-flex items-center rounded-lg bg-gray-100 p-1 border border-gray-200 text-xs">
                    @foreach($presets as $key => $label)
                        <button type="button" wire:click="setPreset('{{ $key }}')"
                            class="cursor-pointer px-3 py-1 rounded-md transition {{ $preset === $key ? 'bg-white text-gray-900 font-semibold shadow-sm' : 'text-gray-600 hover:text-gray-900 font-medium' }}">
                            {{ $label }}
                        </button>
                    @endforeach
                </div>

                <button type="button" wire:click="exportCsv" wire:loading.attr="disabled" wire:target="exportCsv"
                    class="cursor-pointer inline-flex items-center gap-2 rounded-lg bg-primary text-white px-4 py-2 text-xs font-semibold hover:bg-primary disabled:opacity-60">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                    </svg>
                    <span wire:loading.remove wire:target="exportCsv">Export Orders CSV</span>
                    <span wire:loading wire:target="exportCsv">Exporting...</span>
                </button>
                <button type="button" wire:click="exportLedgerCsv" wire:loading.attr="disabled"
                    class="cursor-pointer rounded-lg border border-gray-300 bg-white px-4 py-2 text-xs font-semibold text-gray-700">
                    Export Cash Ledger CSV
                </button>
                @error('currencyCode') <p class="text-xs text-red-600">{{ $message }}</p> @enderror
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-2 pt-2 border-t border-gray-100 text-xs">
            <span class="text-gray-500 font-medium">Custom Range:</span>
            <input type="date" wire:model="customFrom" class="border border-gray-300 rounded-lg px-3 py-1 text-xs bg-white">
            <span class="text-gray-400">to</span>
            <input type="date" wire:model="customTo" class="border border-gray-300 rounded-lg px-3 py-1 text-xs bg-white">
            <button type="button" wire:click="applyCustomRange"
                class="cursor-pointer rounded-lg border border-gray-300 bg-white hover:bg-gray-50 px-3 py-1 text-xs font-semibold text-gray-700">
                Apply
            </button>
            @error('customFrom') <p class="text-xs text-red-600">{{ $message }}</p> @enderror
            @error('customTo') <p class="text-xs text-red-600">{{ $message }}</p> @enderror
        </div>
    </div>

    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
        <div class="bg-white border border-gray-200 rounded-xl p-4">
            <p class="text-[11px] font-semibold uppercase tracking-wide text-gray-400">Net Receipts</p>
            <p class="text-xl font-bold text-gray-900 mt-1">{{ $currencySymbol }}{{ number_format($summary['net_receipts'] ?? 0, 2) }}</p>
            <p class="text-[11px] text-gray-500 mt-1">
                Received {{ $currencySymbol }}{{ number_format($summary['receipts'] ?? 0, 2) }} · Refunded {{ $currencySymbol }}{{ number_format($summary['refunds'] ?? 0, 2) }}
            </p>
        </div>

        <div class="bg-white border border-gray-200 rounded-xl p-4">
            <p class="text-[11px] font-semibold uppercase tracking-wide text-gray-400">Order Value</p>
            <p class="text-xl font-bold text-gray-900 mt-1">{{ $currencySymbol }}{{ number_format($summary['order_value'] ?? 0, 2) }}</p>
            <p class="text-[11px] text-gray-500 mt-1">
                Unpaid {{ $currencySymbol }}{{ number_format($summary['outstanding_order_value'] ?? 0, 2) }}
            </p>
        </div>

        <div class="bg-white border border-gray-200 rounded-xl p-4">
            <p class="text-[11px] font-semibold uppercase tracking-wide text-gray-400">Orders</p>
            <p class="text-xl font-bold text-gray-900 mt-1">{{ $summary['orders_count'] ?? 0 }}</p>
            <p class="text-[11px] text-gray-500 mt-1">
                Average: {{ $currencySymbol }}{{ number_format($summary['avg_order_value'] ?? 0, 2) }} · Cancelled: {{ $summary['cancelled_count'] ?? 0 }}
            </p>
        </div>

        <div class="bg-white border border-gray-200 rounded-xl p-4">
            <p class="text-[11px] font-semibold uppercase tracking-wide text-gray-400">Shipping Charged</p>
            <p class="text-xl font-bold text-gray-900 mt-1">{{ $currencySymbol }}{{ number_format($summary['shipping_charged'] ?? 0, 2) }}</p>
            <p class="text-[11px] text-gray-500 mt-1">
                Paid: {{ $summary['paid_orders_count'] ?? 0 }} · Pending: {{ $summary['pending_orders_count'] ?? 0 }}
            </p>
        </div>
    </div>

    <div class="bg-white border border-gray-200 rounded-xl p-3">
        <div class="flex items-center justify-between mb-2">
            <h2 class="text-xs font-bold uppercase tracking-wide text-gray-800">Sales Orders in Period</h2>
            <span class="text-[11px] text-gray-400">Showing latest {{ count($report['orders'] ?? []) }}</span>
        </div>
        <div class="overflow-x-auto rounded-lg border border-gray-200" style="max-height: 320px; overflow-y: auto;">
            <table class="w-full text-left text-[11px]">
                <thead class="bg-gray-50 text-gray-600 sticky top-0">
                    <tr>
                        <th class="px-3 py-2 font-semibold whitespace-nowrap">Order</th>
                        <th class="px-3 py-2 font-semibold whitespace-nowrap">Date</th>
                        <th class="px-3 py-2 font-semibold">Customer</th>
                        <th class="px-3 py-2 font-semibold">Delivery</th>
                        <th class="px-3 py-2 font-semibold whitespace-nowrap">Payment</th>
                        <th class="px-3 py-2 font-semibold whitespace-nowrap">Status</th>
                        <th class="px-3 py-2 font-semibold text-right whitespace-nowrap">Total</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse($report['orders'] ?? [] as $orderRow)
                        <tr class="hover:bg-gray-50">
                            <td class="px-3 py-1 whitespace-nowrap">
                                <a href="{{ route('admin.orders.show', $orderRow['id']) }}" class="font-bold text-primary hover:underline">
                                    #{{ $orderRow['order_number'] }}
                                </a>
                            </td>
                            <td class="px-3 py-1 text-gray-500 whitespace-nowrap">{{ $orderRow['created_at'] }}</td>
                            <td class="px-3 py-1 text-gray-800 font-medium whitespace-nowrap">{{ $orderRow['customer'] }}</td>
                            <td class="px-3 py-1 text-gray-600">{{ $orderRow['delivery'] }}</td>
                            <td class="px-3 py-1 whitespace-nowrap">
                                <span class="uppercase font-semibold text-gray-800">{{ str_replace('_', ' ', $orderRow['payment_method']) }}</span>
                                <span class="ml-1 px-1.5 py-0.5 rounded text-[10px] font-semibold capitalize {{ $orderRow['payment_status'] === 'paid' ? 'bg-green-100 text-green-700' : 'bg-amber-100 text-amber-800' }}">
                                    {{ str_replace('_', ' ', $orderRow['payment_status']) }}
                                </span>
                            </td>
                            <td class="px-3 py-1 whitespace-nowrap">
                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-semibold capitalize
                                    {{ $orderRow['status'] === 'delivered' ? 'bg-green-100 text-green-700' : ($orderRow['status'] === 'cancelled' ? 'bg-red-100 text-red-700' : ($orderRow['status'] === 'processing' ? 'bg-blue-100 text-blue-700' : 'bg-amber-100 text-amber-800')) }}">
                                    {{ $orderRow['status'] }}
                                </span>
                            </td>
                            <td class="px-3 py-1 text-right font-bold text-gray-900 whitespace-nowrap">{{ $currencySymbol }}{{ number_format($orderRow['total'], 2) }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-3 py-3 text-center text-gray-400">No orders found in this period.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="bg-white border border-gray-200 rounded-xl p-3">
        <h2 class="text-xs font-bold uppercase tracking-wide text-gray-800 mb-2">Daily Order Value</h2>
        <div class="overflow-x-auto rounded-lg border border-gray-200">
            <table class="w-full text-left text-[11px]">
                <thead class="bg-gray-50 text-gray-600">
                    <tr>
                        <th class="px-3 py-2 font-semibold">Date</th>
                        <th class="px-3 py-2 font-semibold text-right">Orders</th>
                        <th class="px-3 py-2 font-semibold text-right">Items</th>
                        <th class="px-3 py-2 font-semibold text-right">Discounts</th>
                        <th class="px-3 py-2 font-semibold text-right">Shipping</th>
                        <th class="px-3 py-2 font-semibold text-right">Total</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse($report['daily_sales'] ?? [] as $day)
                        <tr class="hover:bg-gray-50">
                            <td class="px-3 py-1 font-medium text-gray-900">{{ $day['date'] }}</td>
                            <td class="px-3 py-1 text-right text-gray-700">{{ $day['orders_count'] }}</td>
                            <td class="px-3 py-1 text-right text-gray-700">{{ $currencySymbol }}{{ number_format($day['gross_sales'], 2) }}</td>
                            <td class="px-3 py-1 text-right text-green-700">-{{ $currencySymbol }}{{ number_format($day['discounts'], 2) }}</td>
                            <td class="px-3 py-1 text-right text-gray-700">{{ $currencySymbol }}{{ number_format($day['shipping'], 2) }}</td>
                            <td class="px-3 py-1 text-right font-bold text-gray-900">{{ $currencySymbol }}{{ number_format($day['order_value'], 2) }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-3 py-3 text-center text-gray-400">No daily sales data in this period.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-3 items-start">
        <div class="bg-white border border-gray-200 rounded-xl p-3">
            <h2 class="text-xs font-bold uppercase tracking-wide text-gray-800 mb-2">Top Selling Products</h2>
            <div class="overflow-x-auto rounded-lg border border-gray-200">
                <table class="w-full text-left text-[11px]">
                    <thead class="bg-gray-50 text-gray-600">
                        <tr>
                            <th class="px-3 py-2 font-semibold">Product</th>
                            <th class="px-3 py-2 font-semibold text-right">Units</th>
                            <th class="px-3 py-2 font-semibold text-right">Gross Item Value</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse($report['top_products'] ?? [] as $item)
                            <tr class="hover:bg-gray-50">
                                <td class="px-3 py-1">
                                    <span class="font-medium text-gray-900">{{ $item['name'] }}</span>
                                    <span class="text-[10px] text-gray-400 ml-1">{{ $item['sku'] }}</span>
                                </td>
                                <td class="px-3 py-1 text-right font-medium text-gray-800">{{ $item['units_sold'] }}</td>
                                <td class="px-3 py-1 text-right font-bold text-gray-900">{{ $currencySymbol }}{{ number_format($item['revenue'], 2) }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="3" class="px-3 py-3 text-center text-gray-400">No product sales in this period.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="bg-white border border-gray-200 rounded-xl p-3">
            <h2 class="text-xs font-bold uppercase tracking-wide text-gray-800 mb-2">Coupon &amp; Discount Usage</h2>
            <div class="overflow-x-auto rounded-lg border border-gray-200">
                <table class="w-full text-left text-[11px]">
                    <thead class="bg-gray-50 text-gray-600">
                        <tr>
                            <th class="px-3 py-2 font-semibold">Coupon Code</th>
                            <th class="px-3 py-2 font-semibold text-right">Uses</th>
                            <th class="px-3 py-2 font-semibold text-right">Discounted</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse($report['coupon_usage'] ?? [] as $coupon)
                            <tr class="hover:bg-gray-50">
                                <td class="px-3 py-1 font-mono font-bold text-gray-900">{{ $coupon['code'] }}</td>
                                <td class="px-3 py-1 text-right text-gray-800">{{ $coupon['uses_count'] }}</td>
                                <td class="px-3 py-1 text-right font-semibold text-green-700">-{{ $currencySymbol }}{{ number_format($coupon['discount_total'], 2) }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="3" class="px-3 py-3 text-center text-gray-400">No coupons used in this period.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="grid grid-cols-1 xl:grid-cols-3 gap-3 items-start">
        <div class="bg-white border border-gray-200 rounded-xl p-4">
            <h2 class="text-xs font-bold uppercase tracking-wide text-gray-800 mb-3">Net Receipts by Payment Method</h2>
            <div class="space-y-3">
                @forelse($report['payment_breakdown'] ?? [] as $row)
                    <div class="text-xs">
                        <div class="flex items-center justify-between mb-1">
                            <span class="font-bold text-gray-800 uppercase">{{ str_replace('_', ' ', $row['method'] ?? 'Unknown') }}</span>
                            <span class="font-semibold text-gray-900">{{ $currencySymbol }}{{ number_format($row['net'], 2) }}</span>
                        </div>
                        <div class="flex justify-between text-[11px] text-gray-500">
                            <span>Received {{ $currencySymbol }}{{ number_format($row['receipts'], 2) }}</span>
                            <span>Refunded {{ $currencySymbol }}{{ number_format($row['refunds'], 2) }}</span>
                        </div>
                    </div>
                @empty
                    <p class="text-xs text-gray-400">No payments or refunds in this period.</p>
                @endforelse
            </div>
        </div>

        <div class="bg-white border border-gray-200 rounded-xl p-4">
            <h2 class="text-xs font-bold uppercase tracking-wide text-gray-800 mb-3">Delivery Methods</h2>
            <div class="space-y-3">
                @forelse($report['shipping_breakdown'] ?? [] as $row)
                    @php
                        $maxShip = max(1, (int) collect($report['shipping_breakdown'] ?? [])->max('orders_count'));
                        $pct = min(100, round(($row['orders_count'] / $maxShip) * 100));
                    @endphp
                    <div class="text-xs">
                        <div class="flex items-center justify-between gap-2 mb-1">
                            <span class="font-semibold text-gray-800">{{ $row['name'] }}</span>
                            <span class="font-bold text-gray-900 shrink-0">{{ $row['orders_count'] }} orders</span>
                        </div>
                        <div class="w-full rounded-full bg-gray-100 overflow-hidden mb-1" style="height: 6px;">
                            <div class="h-full rounded-full" style="width: {{ $pct }}%; background-color: #3b82f6;"></div>
                        </div>
                        <div class="flex justify-between text-[11px] text-gray-500">
                            <span>Shipping: {{ $currencySymbol }}{{ number_format($row['shipping_total'], 2) }}</span>
                            <span>Order Value: {{ $currencySymbol }}{{ number_format($row['order_total'], 2) }}</span>
                        </div>
                    </div>
                @empty
                    <p class="text-xs text-gray-400">No deliveries in this period.</p>
                @endforelse
            </div>
        </div>

        <div class="bg-white border border-gray-200 rounded-xl p-4">
            <h2 class="text-xs font-bold uppercase tracking-wide text-gray-800 mb-3">Order Statuses</h2>
            <div class="space-y-2">
                @forelse($report['status_breakdown'] ?? [] as $row)
                    <div class="flex items-center justify-between text-xs border border-gray-100 rounded-lg px-3 py-2 bg-gray-50">
                        <span class="font-semibold capitalize text-gray-800">{{ $row['status'] }}</span>
                        <div class="text-right">
                            <span class="font-bold text-gray-900">{{ $row['orders_count'] }}</span>
                            <span class="text-gray-400 ml-1">· {{ $currencySymbol }}{{ number_format($row['total'], 2) }}</span>
                        </div>
                    </div>
                @empty
                    <p class="text-xs text-gray-400">No orders in this period.</p>
                @endforelse
            </div>
        </div>
    </div>
</div>
