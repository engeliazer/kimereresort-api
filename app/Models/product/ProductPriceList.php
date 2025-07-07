<?php

namespace App\Models\product;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ProductPriceList extends Model
{
    use HasFactory;
    protected $primaryKey = 'id';
    protected $fillable = [
        'category_id',
        'product_id',
        'service_center_id',
        'current_quantity',
        'price',
        'created_by',
        'updated_by',
    ];
}
