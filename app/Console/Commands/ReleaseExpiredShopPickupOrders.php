<?php

namespace App\Console\Commands;

use App\Models\Order;
use App\Models\Setting;
use App\Services\OrderSettlement;
use Illuminate\Console\Command;

class ReleaseExpiredShopPickupOrders extends Command
{
    protected $signature = 'orders:release-expired-pickup';

    protected $description = 'Release reserved stock from expired pickup orders and unstarted online checkouts.';

    public function handle(OrderSettlement $settlement): int
    {
        $holdHours = max(1, (int) (Setting::where('key', 'shop_pickup_hold_hours')->value('value') ?? 24));
        $cutoff = now()->subHours($holdHours);

        $expiredOrders = Order::query()
            ->where('payment_method', 'pay_at_shop')
            ->where('payment_status', 'pending')
            ->whereIn('status', ['pending', 'processing'])
            ->where('created_at', '<=', $cutoff)
            ->lazyById();

        $releasedCount = 0;

        foreach ($expiredOrders as $order) {
            if ($settlement->expireUnpaid($order->id, 'pay_at_shop')) {
                $releasedCount++;
            }
        }

        $unstarted = Order::whereIn('payment_method', OrderSettlement::ONLINE_METHODS)
            ->where('payment_status', 'pending')
            ->where('status', 'pending')
            ->where('created_at', '<=', now()->subDay())
            ->doesntHave('payment')
            ->lazyById();

        foreach ($unstarted as $order) {
            if ($settlement->expireUnpaid($order->id, $order->payment_method)) {
                $releasedCount++;
            }
        }

        $this->info("Released reserved stock from {$releasedCount} expired order(s).");

        return self::SUCCESS;
    }
}
