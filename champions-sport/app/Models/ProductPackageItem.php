<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ProductPackageItem extends Model
{
    use HasFactory;

    protected $guarded = []; 

    public function package()
    {
        return $this->belongsTo(Product::class, 'package_id');
    }

    public function component()
    {
        return $this->belongsTo(Product::class, 'component_id');
    }
}