<?php

namespace App\Models\purchase;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ProductPurchaseDetail extends Model
{
    use HasFactory;
    protected $primaryKey = 'id';
    protected $fillable = [
        'product_purchase_id',
        'product_id',
        'quantity',
        'price',
        'amount',
        'created_by',
        'updated_by'
    ];
}
