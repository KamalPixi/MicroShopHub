<div class="space-y-3">
    <!-- Analytics Cards -->
    <div class="space-y-3">
        <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm space-y-3">
            @php
                $periodLabels = [
                    'today' => 'Today',
                    'week' => 'This Week',
                    'month' => 'This Month',
                    'all' => 'All Time',
                ];
                $activePeriodLabel = $periodLabels[$period] ?? 'Today';
            @endphp
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div class="flex items-center gap-2">
                    <h3 class="text-sm font-bold text-gray-800 uppercase tracking-wide">Overview · {{ $shopName }}</h3>
                    <span class="hidden sm:inline text-xs text-gray-400">· {{ $activePeriodLabel }}</span>
                </div>
                <div class="inline-flex items-center rounded-lg bg-gray-100 p-1 border border-gray-200 text-xs">
                    @foreach($periodLabels as $key => $label)
                        <button type="button" wire:click="setPeriod('{{ $key }}')"
                            class="cursor-pointer px-3 py-1 rounded-md transition {{ $period === $key ? 'bg-white text-gray-900 font-semibold shadow-sm' : 'text-gray-600 hover:text-gray-900 font-medium' }}">
                            {{ $label }}
                        </button>
                    @endforeach
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-3">
                <div class="rounded-lg border border-gray-200 bg-white p-3 flex items-center gap-3">
                    <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg" style="background-color: #eff6ff; color: #2563eb;">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                        </svg>
                    </div>
                    <div class="min-w-0">
                        <p class="text-[11px] font-semibold uppercase tracking-wide text-gray-400">Net Receipts ({{ $activePeriodLabel }})</p>
                        <p class="text-xl font-bold leading-tight text-gray-900">{{ $currencySymbol }}{{ number_format($periodSales, 2) }}</p>
                        <p class="text-[11px] text-gray-500">All-time: {{ $currencySymbol }}{{ number_format($totalSales, 2) }}</p>
                    </div>
                </div>

                <div class="rounded-lg border border-gray-200 bg-white p-3 flex items-center gap-3">
                    <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg" style="background-color: #f0fdf4; color: #16a34a;">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z"></path>
                        </svg>
                    </div>
                    <div class="min-w-0">
                        <p class="text-[11px] font-semibold uppercase tracking-wide text-gray-400">Orders ({{ $activePeriodLabel }})</p>
                        <p class="text-xl font-bold leading-tight text-gray-900">{{ $periodOrders }}</p>
                        <p class="text-[11px] text-gray-500">All-time: {{ $totalOrders }}</p>
                    </div>
                </div>

                <div class="rounded-lg border border-gray-200 bg-white p-3 flex items-center gap-3">
                    <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg" style="background-color: #eef2ff; color: #4f46e5;">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 13h2v-2H3v2zm0 4h2v-2H3v2zm0-8h2V7H3v2zm4 4h14v-2H7v2zm0 4h14v-2H7v2zM7 7v2h14V7H7z"></path>
                        </svg>
                    </div>
                    <div class="min-w-0">
                        <p class="text-[11px] font-semibold uppercase tracking-wide text-gray-400">Avg Order ({{ $activePeriodLabel }})</p>
                        <p class="text-xl font-bold leading-tight text-gray-900">{{ $currencySymbol }}{{ number_format($periodAverageOrderValue, 2) }}</p>
                        <p class="text-[11px] text-gray-500">All-time: {{ $currencySymbol }}{{ number_format($averageOrderValue, 2) }}</p>
                    </div>
                </div>

                <div class="rounded-lg border border-gray-200 bg-white p-3 flex items-center gap-3">
                    <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg" style="background-color: #faf5ff; color: #9333ea;">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"></path>
                        </svg>
                    </div>
                    <div class="min-w-0">
                        <p class="text-[11px] font-semibold uppercase tracking-wide text-gray-400">Customers ({{ $activePeriodLabel }})</p>
                        <p class="text-xl font-bold leading-tight text-gray-900">{{ $periodCustomers }}</p>
                        <p class="text-[11px] text-gray-500">Total: {{ $totalCustomers }}</p>
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                <div class="rounded-lg border border-gray-200 bg-gray-50 px-3 py-2 flex items-center justify-between gap-2">
                    <span class="text-xs font-medium text-gray-600">Pending Orders</span>
                    <span class="text-sm font-bold {{ $pendingOrders > 0 ? 'text-amber-700' : 'text-gray-900' }}">{{ $pendingOrders }}</span>
                </div>
                <div class="rounded-lg border border-gray-200 bg-gray-50 px-3 py-2 flex items-center justify-between gap-2">
                    <span class="text-xs font-medium text-gray-600">Products</span>
                    <span class="text-sm font-bold text-gray-900">{{ $totalProducts }}</span>
                </div>
                <div class="rounded-lg border border-gray-200 bg-gray-50 px-3 py-2 flex items-center justify-between gap-2">
                    <span class="text-xs font-medium text-gray-600">Out / Low Stock</span>
                    <span class="text-sm font-bold {{ $outOfStockCount > 0 ? 'text-red-600' : 'text-gray-900' }}">{{ $outOfStockCount }} <span class="text-xs font-normal text-gray-400">/ {{ $lowStockProductsTotal }}</span></span>
                </div>
                <div class="rounded-lg border border-gray-200 bg-gray-50 px-3 py-2 flex items-center justify-between gap-2">
                    <span class="text-xs font-medium text-gray-600">Active Shipping</span>
                    <span class="text-sm font-bold text-gray-900">{{ $activeShippingMethods }}</span>
                </div>
            </div>
        </div>
    </div>

    <!-- Recent Orders (Full Width & Compact) -->
    <div class="bg-white p-3 rounded-xl border border-gray-200 shadow-sm">
        <div class="mb-2 flex items-center justify-between gap-3">
            <h3 class="text-sm font-bold text-gray-800 uppercase tracking-wide flex items-center gap-2">
                <svg class="w-4 h-4 text-gray-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M3 14h18m-9-4v8m-7 0h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v8a2 2 0 002 2z"></path>
                </svg>
                <span>Recent Orders</span>
            </h3>
            <span class="text-[11px] font-semibold text-gray-500">
                Showing {{ $recentOrders?->firstItem() ?? 0 }}–{{ $recentOrders?->lastItem() ?? 0 }} of {{ $recentOrders?->total() ?? 0 }}
            </span>
        </div>
        <div class="overflow-x-auto rounded-lg border border-gray-200">
            <table class="w-full text-left text-[11px]">
                <thead>
                    <tr class="text-gray-600 bg-gray-50">
                        <th class="px-3 py-2 font-semibold whitespace-nowrap">Order</th>
                        <th class="px-3 py-2 font-semibold">Customer</th>
                        <th class="px-3 py-2 font-semibold">Delivery</th>
                        <th class="px-3 py-2 font-semibold whitespace-nowrap">Payment</th>
                        <th class="px-3 py-2 font-semibold whitespace-nowrap">Status</th>
                        <th class="px-3 py-2 font-semibold whitespace-nowrap">Created</th>
                        <th class="px-3 py-2 font-semibold text-right whitespace-nowrap">Total</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                @forelse ($recentOrders as $order)
                    <tr class="hover:bg-gray-50">
                        <td class="px-3 py-1 whitespace-nowrap">
                            <a href="{{ route('admin.orders.show', $order['id']) }}" class="font-bold text-primary hover:underline">
                                #{{ $order['order_number'] }}
                            </a>
                        </td>
                        <td class="px-3 py-1 font-medium text-gray-800 whitespace-nowrap">{{ $order['customer_name'] }}</td>
                        <td class="px-3 py-1 text-gray-600">{{ $order['delivery'] }}</td>
                        <td class="px-3 py-1 whitespace-nowrap">
                            <span class="uppercase font-semibold text-gray-800">{{ str_replace('_', ' ', $order['payment_method']) }}</span>
                            <span class="ml-1 px-1.5 py-0.5 rounded text-[10px] font-semibold capitalize {{ $order['payment_status'] === 'paid' ? 'bg-green-100 text-green-700' : 'bg-amber-100 text-amber-800' }}">
                                {{ str_replace('_', ' ', $order['payment_status']) }}
                            </span>
                        </td>
                        <td class="px-3 py-1 whitespace-nowrap">
                            <span class="inline-block text-[10px] font-semibold px-2 py-0.5 rounded-full
                                {{
                                    $order['status'] === 'pending' ? 'bg-yellow-100 text-yellow-800' :
                                    ($order['status'] === 'processing' ? 'bg-blue-100 text-blue-800' :
                                    ($order['status'] === 'delivered' ? 'bg-green-100 text-green-800' :
                                    ($order['status'] === 'cancelled' ? 'bg-red-100 text-red-800' : 'bg-gray-100 text-gray-800')))
                                }}">
                                {{ ucfirst($order['status']) }}
                            </span>
                        </td>
                        <td class="px-3 py-1 text-gray-500 whitespace-nowrap">
                            {{ $order['created_at_time'] }} <span class="text-gray-400">· {{ $order['created_at_human'] }}</span>
                        </td>
                        <td class="px-3 py-1 text-right font-bold text-gray-900 whitespace-nowrap">{{ $order['currency_code'] }} {{ number_format($order['total'], 2) }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="px-3 py-3 text-center text-gray-500">No recent orders.</td>
                    </tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-2">
            {{ $recentOrders?->links() }}
        </div>
    </div>

    <!-- Top Products Table -->
    <div class="bg-white p-3 rounded-xl border border-gray-200 shadow-sm">
        <div class="mb-2 flex items-center justify-between gap-3">
            <h3 class="text-sm font-bold text-gray-800 uppercase tracking-wide flex items-center gap-2">
                <svg class="w-4 h-4 text-gray-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 7h18M3 12h18m-7 5h7"></path>
                </svg>
                <span>Top Products</span>
            </h3>
            <span class="text-[11px] font-semibold text-gray-500">
                Showing {{ $topProducts?->firstItem() ?? 0 }}–{{ $topProducts?->lastItem() ?? 0 }} of {{ $topProducts?->total() ?? 0 }}
            </span>
        </div>
        <div class="overflow-x-auto rounded-lg border border-gray-200">
            <table class="w-full text-left text-[11px]">
                <thead>
                    <tr class="text-gray-600 bg-gray-50">
                        <th class="px-3 py-2 font-semibold">Product Name</th>
                        <th class="px-3 py-2 font-semibold text-right">Gross Item Value</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                @forelse ($topProducts as $product)
                    <tr class="hover:bg-gray-50">
                        <td class="px-3 py-1 font-medium text-gray-900">{{ $product['name'] }}</td>
                        <td class="px-3 py-1 text-right font-bold text-gray-900">{{ $currencySymbol }}{{ number_format($product['total_sales'], 2) }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="2" class="px-3 py-3 text-center text-gray-500">No top products.</td>
                    </tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-2">
            {{ $topProducts?->links() }}
        </div>
    </div>

    <div class="bg-white p-4 rounded-xl border border-gray-200 shadow-sm space-y-3">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div class="flex items-center gap-2">
                <svg class="w-4 h-4 text-primary shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 13l4-4 4 4 4-4 4 4 2-2"></path>
                </svg>
                <h3 class="text-sm font-bold text-gray-800 uppercase tracking-wide">Site Analytics</h3>
                <span class="hidden sm:inline text-xs text-gray-400">· Traffic, referrers &amp; browsing</span>
            </div>
            <button
                type="button"
                wire:click="clearSiteAnalytics"
                onclick="return confirm('Clear all site analytics data?')"
                class="cursor-pointer inline-flex items-center gap-1.5 rounded-lg border border-red-200 bg-red-50 px-3 py-1.5 text-xs font-semibold text-red-700 hover:bg-red-100 transition"
            >
                <svg xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3m5 0H6" />
                </svg>
                Clear
            </button>
        </div>

        <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
            <div class="rounded-lg border border-gray-200 bg-gray-50 px-3 py-2 flex items-center justify-between gap-2">
                <span class="text-xs font-medium text-gray-600">Sessions</span>
                <span class="text-sm font-bold text-gray-900">{{ number_format($siteSessions) }}</span>
            </div>
            <div class="rounded-lg border border-gray-200 bg-gray-50 px-3 py-2 flex items-center justify-between gap-2">
                <span class="text-xs font-medium text-gray-600">Visitors</span>
                <span class="text-sm font-bold text-gray-900">{{ number_format($siteVisitors) }}</span>
            </div>
            <div class="rounded-lg border border-gray-200 bg-gray-50 px-3 py-2 flex items-center justify-between gap-2">
                <span class="text-xs font-medium text-gray-600">Page Views</span>
                <span class="text-sm font-bold text-gray-900">{{ number_format($sitePageViews) }}</span>
            </div>
            <div class="rounded-lg border border-gray-200 bg-gray-50 px-3 py-2 flex items-center justify-between gap-2">
                <span class="text-xs font-medium text-gray-600">Bounce Rate</span>
                <span class="text-sm font-bold text-gray-900">{{ number_format($siteBounceRate, 1) }}%</span>
            </div>
        </div>

        <div class="grid grid-cols-1 xl:grid-cols-3 gap-3 items-start">
            <div class="rounded-lg border border-gray-200 p-3">
                <div class="flex items-center justify-between mb-2">
                    <h4 class="text-xs font-bold uppercase tracking-wide text-gray-700">Top Browsers</h4>
                    <span class="text-[11px] text-gray-400">Sessions</span>
                </div>
                @php
                    $maxBrowser = max(1, (int) collect($topBrowsers)->max('total_sessions'));
                @endphp
                <div class="space-y-2">
                    @forelse($topBrowsers as $browser)
                        @php
                            $pct = min(100, round(((int) $browser['total_sessions'] / $maxBrowser) * 100));
                        @endphp
                        <div class="text-xs">
                            <div class="flex items-center justify-between mb-1">
                                <span class="font-medium text-gray-700">{{ $browser['label'] }}</span>
                                <span class="font-semibold text-gray-900">{{ number_format($browser['total_sessions']) }}</span>
                            </div>
                            <div class="w-full h-1.5 rounded-full bg-gray-100 overflow-hidden">
                                <div class="h-full rounded-full" style="width: {{ $pct }}%; background-color: #3b82f6;"></div>
                            </div>
                        </div>
                    @empty
                        <p class="text-xs text-gray-400 py-1">No analytics data yet.</p>
                    @endforelse
                </div>
            </div>

            <div class="rounded-lg border border-gray-200 p-3">
                <div class="flex items-center justify-between mb-2">
                    <h4 class="text-xs font-bold uppercase tracking-wide text-gray-700">Top Referrers</h4>
                    <span class="text-[11px] text-gray-400">Views</span>
                </div>
                @php
                    $maxRef = max(1, (int) collect($topReferrers)->max('total_views'));
                @endphp
                <div class="space-y-2">
                    @forelse($topReferrers as $referrer)
                        @php
                            $pct = min(100, round(((int) $referrer['total_views'] / $maxRef) * 100));
                        @endphp
                        <div class="text-xs">
                            <div class="flex items-center justify-between gap-2 mb-1">
                                <span class="font-medium text-gray-700 break-all">{{ $referrer['label'] }}</span>
                                <span class="font-semibold text-gray-900 shrink-0">{{ number_format($referrer['total_views']) }}</span>
                            </div>
                            <div class="w-full h-1.5 rounded-full bg-gray-100 overflow-hidden">
                                <div class="h-full rounded-full" style="width: {{ $pct }}%; background-color: #10b981;"></div>
                            </div>
                        </div>
                    @empty
                        <p class="text-xs text-gray-400 py-1">No analytics data yet.</p>
                    @endforelse
                </div>
            </div>

            <div class="rounded-lg border border-gray-200 p-3">
                <div class="flex items-center justify-between mb-2">
                    <h4 class="text-xs font-bold uppercase tracking-wide text-gray-700">Most Visited Pages</h4>
                    <span class="text-[11px] text-gray-400">Views</span>
                </div>
                @php
                    $maxPage = max(1, (int) collect($mostVisitedPages)->max('total_views'));
                @endphp
                <div class="space-y-2">
                    @forelse($mostVisitedPages as $page)
                        @php
                            $pct = min(100, round(((int) $page['total_views'] / $maxPage) * 100));
                        @endphp
                        <div class="text-xs">
                            <div class="flex items-start justify-between gap-2 mb-1">
                                <div class="min-w-0">
                                    <span class="font-medium text-gray-800">{{ $page['label'] }}</span>
                                    <span class="text-[11px] text-gray-400 ml-1 break-all">{{ $page['path'] }}</span>
                                </div>
                                <span class="font-semibold text-gray-900 shrink-0">{{ number_format($page['total_views']) }}</span>
                            </div>
                            <div class="w-full h-1.5 rounded-full bg-gray-100 overflow-hidden">
                                <div class="h-full rounded-full" style="width: {{ $pct }}%; background-color: #6366f1;"></div>
                            </div>
                        </div>
                    @empty
                        <p class="text-xs text-gray-400 py-1">No analytics data yet.</p>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</div>
