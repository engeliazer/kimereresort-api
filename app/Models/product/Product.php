<?php

namespace App\Models\product;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    use HasFactory;
    protected $primaryKey = 'id';
    protected $fillable = [
        'category_id',
        'store_id',
        'name',
        'description',
        'quantity',
        'measure_id',
        'current_purchase_price',
        'created_by',
        'updated_by',
    ];
}
