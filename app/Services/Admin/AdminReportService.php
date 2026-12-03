<?php

namespace App\Services\Admin;

use App\Models\Currency;
use App\Models\Order;
use App\Models\OrderItem;
use App\Services\OrderLedger;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdminReportService
{
    public function __construct(private OrderLedger $ledger) {}

    public function resolveDateRange(string $preset, ?string $from = null, ?string $to = null): array
    {
        return match ($preset) {
            'today' => [
                'from' => Carbon::today()->startOfDay(),
                'to' => Carbon::today()->endOfDay(),
                'label' => 'Today',
            ],
            '7days' => [
                'from' => Carbon::now()->subDays(6)->startOfDay(),
                'to' => Carbon::now()->endOfDay(),
                'label' => 'Last 7 Days',
            ],
            'month' => [
                'from' => Carbon::now()->startOfMonth(),
                'to' => Carbon::now()->endOfMonth(),
                'label' => 'This Month',
            ],
            '30days' => [
                'from' => Carbon::now()->subDays(29)->startOfDay(),
                'to' => Carbon::now()->endOfDay(),
                'label' => 'Last 30 Days',
            ],
            'custom' => [
                'from' => $from ? Carbon::parse($from)->startOfDay() : Carbon::now()->startOfMonth(),
                'to' => $to ? Carbon::parse($to)->endOfDay() : Carbon::now()->endOfDay(),
                'label' => 'Custom Range',
            ],
            default => [
                'from' => null,
                'to' => null,
                'label' => 'All Time',
            ],
        };
    }

    public function buildReport(string $preset, ?string $from = null, ?string $to = null, ?string $currency = null): array
    {
        $range = $this->resolveDateRange($preset, $from, $to);
        $start = $range['from'];
        $end = $range['to'];

        $currency ??= Currency::getActive()->code;
        $allOrders = $this->applyRange(Order::where('currency_code', $currency), 'created_at', $start, $end);
        $activeOrders = $this->applyRange($this->ledger->placedOrders($currency), 'created_at', $start, $end);
        $cash = $this->ledger->totals($currency, $start, $end);
        $cancelledOrders = (clone $allOrders)->where('status', 'cancelled');

        $ordersCount = (int) (clone $activeOrders)->count();
        $orderValue = (float) (clone $activeOrders)->sum('total');
        $grossSales = (float) (clone $activeOrders)->sum('subtotal');
        $discountsTotal = (float) (clone $activeOrders)->sum('discount');
        $shippingCharged = (float) (clone $activeOrders)->sum('shipping_cost');
        $outstandingOrderValue = (float) (clone $activeOrders)->whereIn('payment_status', ['pending', 'pending_verification'])->sum('total');
        $paidOrdersCount = (int) (clone $activeOrders)->where('payment_status', 'paid')->count();
        $pendingOrdersCount = (int) (clone $activeOrders)->whereIn('payment_status', ['pending', 'pending_verification'])->count();
        $cancelledCount = (int) (clone $cancelledOrders)->count();
        $cancelledTotal = (float) (clone $cancelledOrders)->sum('total');

        $summary = [
            'gross_sales' => $grossSales,
            'discounts_total' => $discountsTotal,
            'shipping_charged' => $shippingCharged,
            'order_value' => $orderValue,
            'net_receipts' => $cash['net'],
            'receipts' => $cash['receipts'],
            'refunds' => $cash['refunds'],
            'outstanding_order_value' => $outstandingOrderValue,
            'orders_count' => $ordersCount,
            'paid_orders_count' => $paidOrdersCount,
            'pending_orders_count' => $pendingOrdersCount,
            'cancelled_count' => $cancelledCount,
            'cancelled_total' => $cancelledTotal,
            'avg_order_value' => $ordersCount > 0 ? $orderValue / $ordersCount : 0.0,
        ];

        $dailySales = (clone $activeOrders)
            ->selectRaw('DATE(created_at) as sale_date, COUNT(*) as orders_count, SUM(subtotal) as gross_sales, SUM(discount) as discounts, SUM(shipping_cost) as shipping, SUM(total) as order_value')
            ->groupBy('sale_date')
            ->orderByDesc('sale_date')
            ->get()
            ->map(fn ($row) => [
                'date' => $row->sale_date,
                'orders_count' => (int) $row->orders_count,
                'gross_sales' => (float) $row->gross_sales,
                'discounts' => (float) $row->discounts,
                'shipping' => (float) $row->shipping,
                'order_value' => (float) $row->order_value,
            ])
            ->all();

        $paymentBreakdown = $this->ledger->entries($currency, $start, $end)
            ->selectRaw("payments.method, SUM(CASE WHEN transactions.type = 'credit' THEN transactions.amount ELSE 0 END) as receipts,
                SUM(CASE WHEN transactions.type = 'debit' THEN transactions.amount ELSE 0 END) as refunds")
            ->groupBy('payments.method')
            ->orderByDesc('receipts')
            ->get()
            ->map(fn ($row) => [
                'method' => $row->method,
                'receipts' => (float) $row->receipts,
                'refunds' => (float) $row->refunds,
                'net' => round((float) $row->receipts - (float) $row->refunds, 2),
            ])
            ->all();

        $shippingBreakdown = $this->applyRange($this->ledger->placedOrders($currency), 'orders.created_at', $start, $end)
            ->leftJoin('shipping_methods', 'orders.shipping_method_id', '=', 'shipping_methods.id')
            ->selectRaw("COALESCE(shipping_methods.name, 'Standard / Unassigned') as method_name, COALESCE(shipping_methods.type, 'flat_rate') as method_type, COUNT(orders.id) as orders_count, SUM(orders.shipping_cost) as shipping_total, SUM(orders.total) as order_total")
            ->groupBy('orders.shipping_method_id', 'shipping_methods.name', 'shipping_methods.type')
            ->orderByDesc('orders_count')
            ->get()
            ->map(fn ($row) => [
                'name' => $row->method_name,
                'type' => $row->method_type,
                'orders_count' => (int) $row->orders_count,
                'shipping_total' => (float) $row->shipping_total,
                'order_total' => (float) $row->order_total,
            ])
            ->all();

        $statusBreakdown = (clone $allOrders)
            ->selectRaw('status, COUNT(*) as orders_count, SUM(total) as total')
            ->groupBy('status')
            ->orderByDesc('orders_count')
            ->get()
            ->map(fn ($row) => [
                'status' => $row->status,
                'orders_count' => (int) $row->orders_count,
                'total' => (float) $row->total,
            ])
            ->all();

        $eligibleIds = (clone $activeOrders)->select('orders.id');
        $topProducts = OrderItem::query()
            ->whereIn('order_items.order_id', clone $eligibleIds)
            ->selectRaw("order_items.product_id, MAX(order_items.name) as name, COALESCE(MAX(order_items.sku), '—') as sku, SUM(order_items.quantity) as units_sold, SUM(order_items.price * order_items.quantity) as revenue")
            ->groupBy('order_items.product_id')
            ->orderByDesc('revenue')
            ->limit(10)
            ->get()
            ->map(fn ($row) => [
                'product_id' => $row->product_id,
                'name' => $row->name,
                'sku' => $row->sku,
                'units_sold' => (int) $row->units_sold,
                'revenue' => (float) $row->revenue,
            ])
            ->all();

        $couponUsage = DB::table('discount_order')
            ->join('discounts', 'discount_order.discount_id', '=', 'discounts.id')
            ->whereIn('discount_order.order_id', $eligibleIds)
            ->selectRaw('discounts.code, COUNT(discount_order.id) as uses_count, SUM(discount_order.applied_value) as discount_total')
            ->groupBy('discounts.id', 'discounts.code')
            ->orderByDesc('uses_count')
            ->limit(10)
            ->get()
            ->map(fn ($row) => [
                'code' => $row->code,
                'uses_count' => (int) $row->uses_count,
                'discount_total' => (float) $row->discount_total,
            ])
            ->all();

        $ordersList = (clone $activeOrders)->with(['user', 'shippingMethod', 'billingAddress'])
            ->orderByDesc('created_at')
            ->limit(25)
            ->get()
            ->map(fn ($order) => [
                'id' => $order->id,
                'order_number' => $order->order_number,
                'created_at' => $order->created_at?->format('d M Y, H:i'),
                'customer' => $order->user?->name ?? ($order->billingAddress?->name ?? 'Guest'),
                'delivery' => $order->shippingMethod?->name ?? 'Standard',
                'payment_method' => $order->payment_method ?? '—',
                'payment_status' => $order->payment_status ?? 'pending',
                'status' => $order->status ?? 'pending',
                'total' => (float) $order->total,
            ])
            ->all();

        return [
            'range_label' => $range['label'],
            'from_date' => $start?->format('Y-m-d'),
            'to_date' => $end?->format('Y-m-d'),
            'summary' => $summary,
            'orders' => $ordersList,
            'daily_sales' => $dailySales,
            'payment_breakdown' => $paymentBreakdown,
            'shipping_breakdown' => $shippingBreakdown,
            'status_breakdown' => $statusBreakdown,
            'top_products' => $topProducts,
            'coupon_usage' => $couponUsage,
        ];
    }

    public function streamOrdersCsv(string $preset, ?string $from = null, ?string $to = null, ?string $currency = null): StreamedResponse
    {
        $range = $this->resolveDateRange($preset, $from, $to);
        $start = $range['from'];
        $end = $range['to'];

        $orders = $this->applyRange(
            $this->ledger->placedOrders($currency ?? Currency::getActive()->code)
                ->with(['user', 'shippingMethod', 'billingAddress', 'discounts']),
            'created_at',
            $start,
            $end
        )->orderByDesc('created_at')->orderByDesc('id')->lazy(500);

        $filename = 'sales-report-' . now()->format('Y-m-d-His') . '.csv';

        return response()->streamDownload(function () use ($orders) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, [
                'Order Number',
                'Date',
                'Customer',
                'Email',
                'Order Status',
                'Payment Method',
                'Payment Status',
                'Delivery Method',
                'Coupon',
                'Currency',
                'Subtotal',
                'Discount',
                'Shipping',
                'Total',
            ], ',', '"', '');

            foreach ($orders as $order) {
                fputcsv($handle, [
                    $this->csvText($order->order_number),
                    $order->created_at?->format('Y-m-d H:i:s'),
                    $this->csvText($order->user?->name ?? ($order->billingAddress?->name ?? 'Guest')),
                    $this->csvText($order->user?->email ?? ($order->billingAddress?->email ?? '')),
                    $order->status,
                    $order->payment_method,
                    $order->payment_status,
                    $this->csvText($order->shippingMethod?->name ?? 'Standard'),
                    $this->csvText($order->discounts->pluck('code')->join(', ')),
                    $order->currency_code,
                    number_format((float) $order->subtotal, 2, '.', ''),
                    number_format((float) $order->discount, 2, '.', ''),
                    number_format((float) $order->shipping_cost, 2, '.', ''),
                    number_format((float) $order->total, 2, '.', ''),
                ], ',', '"', '');
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function streamLedgerCsv(string $preset, ?string $from, ?string $to, string $currency): StreamedResponse
    {
        $range = $this->resolveDateRange($preset, $from, $to);
        $entries = $this->ledger->entries($currency, $range['from'], $range['to'])
            ->select('transactions.*', 'orders.order_number', 'payments.method', 'payments.transaction_id')
            ->orderBy('transactions.created_at')->orderBy('transactions.id')->lazy(500);

        return response()->streamDownload(function () use ($entries, $currency) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['Date', 'Order Number', 'Payment Method', 'Entry', 'Currency', 'Amount', 'Reference'], ',', '"', '');
            foreach ($entries as $entry) {
                fputcsv($handle, [
                    $entry->created_at,
                    $this->csvText($entry->order_number),
                    $entry->method,
                    $entry->type === 'credit' ? 'Receipt' : 'Refund',
                    $currency,
                    number_format($entry->type === 'credit' ? $entry->amount : -$entry->amount, 2, '.', ''),
                    $this->csvText($entry->type === 'credit' ? ($entry->transaction_id ?? $entry->note ?? '') : ($entry->reference ?? '')),
                ], ',', '"', '');
            }
            fclose($handle);
        }, 'cash-ledger-'.$currency.'-'.now()->format('Y-m-d').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function csvText(string $value): string
    {
        return preg_match('/^\s*[=+@-]|^[\t\r\n]/', $value) ? "'".$value : $value;
    }

    protected function applyRange(Builder $query, string $column, ?Carbon $start, ?Carbon $end): Builder
    {
        if ($start && $end) {
            $query->whereBetween($column, [$start, $end]);
        }

        return $query;
    }
}
