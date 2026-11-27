<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SupplierBill extends Model
{
    protected $fillable = [
        'supplier_name',
        'total',
        'received_date',
        'due_date',
        'paid_at',
        'note',
        'user_id',
    ];

    protected $casts = [
        'total' => 'decimal:2',
        'received_date' => 'date',
        'due_date' => 'date',
        'paid_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}