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
        'tension',
        'received_at',
        'estimated_at',
        'status',
        'note',
        'finished_at',
        'picked_up_at',
        'user_id',
    ];

    protected $casts = [
        'tension' => 'integer',
        'received_at' => 'datetime',
        'estimated_at' => 'datetime',
        'finished_at' => 'datetime',
        'picked_up_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}