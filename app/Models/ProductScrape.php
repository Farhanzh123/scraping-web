<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProductScrape extends Model
{
    protected $guarded = [];

    protected $casts = [
        'spesifikasi' => 'array',
        'harga' => 'decimal:2',
        'rating_produk' => 'float',
        'rating_toko' => 'float',
    ];
}