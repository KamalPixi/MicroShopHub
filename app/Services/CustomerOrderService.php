<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Setting;

class CustomerOrderService
{
    public function getOrderDetails(Order $order): array
    {
        $order->load([
            'items.product',
            'shippingAddress',
            'billingAddress',
            'shippingMethod',
            'currency',
            'discounts',
            'offlinePayments',
        ]);

        $pickupSettings = $order->shippingMethod?->type === 'local_pickup'
            ? $this->getShopPickupSettings()
            : [];

        return [
            'order' => $order,
            'pickupSettings' => $pickupSettings,
        ];
    }

    public function getShopPickupSettings(): array
    {
        return Setting::whereIn('key', [
            'shop_pickup_address',
            'shop_pickup_hours',
            'shop_pickup_latitude',
            'shop_pickup_longitude',
        ])->pluck('value', 'key')->toArray();
    }
}
