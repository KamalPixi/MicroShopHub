<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Order extends Model
{

    protected $fillable = [
        'user_id',
        'order_number',
        'checkout_token',
        'status',
        'currency_code',
        'exchange_rate',
        'subtotal',
        'discount',
        'shipping_cost',
        'total',
        'shipping_method_id',
        'shipping_provider',
        'sendcloud_parcel_id',
        'sendcloud_service_point_id',
        'sendcloud_service_point_name',
        'tracking_number',
        'tracking_url',
        'shipping_label_url',
        'shipping_status',
        'payment_method',
        'payment_status',
        'payment_method_id',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function items()
    {
        return $this->hasMany(OrderItem::class);
    }

    public function currency()
    {
        return $this->belongsTo(Currency::class, 'currency_code', 'code');
    }

    public function shippingMethod()
    {
        return $this->belongsTo(ShippingMethod::class);
    }

    public function discounts()
    {
        return $this->belongsToMany(Discount::class, 'discount_order')->withPivot('applied_value')->withTimestamps();
    }

    public function addresses()
    {
        return $this->morphMany(Address::class, 'addressable');
    }

    // Helper to get specifically the billing address
    public function billingAddress()
    {
        return $this->morphOne(Address::class, 'addressable')->where('type', 'billing');
    }

    // Helper to get specifically the shipping address
    public function shippingAddress()
    {
        return $this->morphOne(Address::class, 'addressable')->where('type', 'shipping');
    }

    public function emailLogs()
    {
        return $this->hasMany(OrderEmailLog::class);
    }

    public function payment()
    {
        return $this->hasOne(Payment::class);
    }

    public function transactions()
    {
        return $this->hasMany(Transaction::class);
    }

    public function offlinePayments()
    {
        return $this->hasMany(OrderOfflinePayment::class);
    }
}
