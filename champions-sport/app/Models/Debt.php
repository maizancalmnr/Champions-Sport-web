<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Debt extends Model
{
    protected $fillable = [
        'sale_id',
        'customer_name',
        'customer_phone',
        'note',
        'amount',
        'status',
        'due_date',
        'paid_method',
        'paid_at',
        'pay_order_id',
        'pay_qr_url',
        'pay_expires_at',
    ];

    protected $casts = [
        'paid_at'        => 'datetime',
        'pay_expires_at' => 'datetime',
    ];

    public function sale()
    {
        return $this->belongsTo(Sale::class);
    }
}