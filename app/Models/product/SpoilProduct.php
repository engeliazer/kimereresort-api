<?php

namespace App\Models\product;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SpoilProduct extends Model
{
    use HasFactory;
    protected $primaryKey = 'id';
    protected $fillable = [
        'product_id',
        'store_id',
        'quantity',
        'rate',
        'value',
        'description',
        'status',
        'created_by',
        'updated_by'
    ];
}
