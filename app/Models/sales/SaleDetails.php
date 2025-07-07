<?php

namespace App\Models\sales;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SaleDetails extends Model
{
    use HasFactory;

    protected $fillable = [
        'sale_id',
        'product_id',
        'store_id',
        'quantity',
        'unit_price',
        'subtotal',
        'created_by',
        'updated_by',
        'description',
        'stock_session_id'
    ];
}
