<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ProductVariant extends Model
{
    use HasFactory;

    protected $guarded = [];

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    // Dipakai Laporan dan Piutang supaya transaksi lama tetap menampilkan
    // nama produk walaupun produknya sudah dihapus (soft delete).
    public function productWithTrashed()
    {
        return $this->belongsTo(Product::class, 'product_id')->withTrashed();
    }

    public function stockMutations()
    {
        return $this->hasMany(StockMutation::class);
    }
}