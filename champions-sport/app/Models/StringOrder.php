<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StringOrder extends Model
{
    protected $fillable = [
        'customer_name',
        'customer_phone',
        'racket_name',
        'string_type',
        'string_variant_id',
        'string_price',
        'tension',
        'price',
        'received_at',
        'estimated_at',
        'status',
        'payment_status',
        'note',
        'finished_at',
        'picked_up_at',
        'user_id',
        'sale_id',
    ];

    protected $casts = [
        'tension' => 'integer',
        'price' => 'integer',
        'string_price' => 'integer',
        'received_at' => 'datetime',
        'estimated_at' => 'datetime',
        'finished_at' => 'datetime',
        'picked_up_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function sale(): BelongsTo
    {
        return $this->belongsTo(Sale::class);
    }

    public function stringVariant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class, 'string_variant_id');
    }
}