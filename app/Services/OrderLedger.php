<?php

namespace App\Services;

use App\Models\Order;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Facades\DB;

final class OrderLedger
{
    public function entries(string $currency, ?CarbonInterface $from = null, ?CarbonInterface $to = null): QueryBuilder
    {
        return DB::table('transactions')
            ->join('payments', 'payments.id', '=', 'transactions.payment_id')
            ->join('orders', 'orders.id', '=', 'transactions.order_id')
            ->where('payments.currency_code', $currency)
            ->when($from && $to, fn ($query) => $query->whereBetween('transactions.created_at', [$from, $to]));
    }

    public function totals(string $currency, ?CarbonInterface $from = null, ?CarbonInterface $to = null, ?int $customerId = null): array
    {
        $sums = $this->entries($currency, $from, $to)
            ->when($customerId, fn ($query) => $query->where('orders.user_id', $customerId))
            ->groupBy('transactions.type')
            ->selectRaw('transactions.type, SUM(transactions.amount) AS amount')->pluck('amount', 'type');
        $receipts = (float) ($sums['credit'] ?? 0);
        $refunds = (float) ($sums['debit'] ?? 0);

        return ['receipts' => $receipts, 'refunds' => $refunds, 'net' => round($receipts - $refunds, 2)];
    }

    public function placedOrders(string $currency): Builder
    {
        return Order::query()->where('orders.currency_code', $currency)
            ->where('orders.status', '!=', 'cancelled')
            ->whereNotIn('orders.payment_status', ['failed', 'refunded', 'expired']);
    }
}
