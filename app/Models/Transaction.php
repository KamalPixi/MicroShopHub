<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Transaction extends Model
{
    protected $fillable = ['payment_id', 'type', 'amount', 'note', 'reference'];

    protected $casts = ['amount' => 'decimal:2'];
}
