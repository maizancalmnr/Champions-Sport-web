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
    ];

    public function sale()
    {
        return $this->belongsTo(Sale::class);
    }
}