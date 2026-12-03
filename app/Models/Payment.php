<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Payment extends Model
{
    protected $fillable = [
        'payment_gateway_id', 'amount', 'currency_code', 'status', 'transaction_id',
        'method', 'checkout_reference', 'checkout_url',
    ];

    protected $casts = ['amount' => 'decimal:2'];

    public function order()
    {
        return $this->belongsTo(Order::class);
    }
}
