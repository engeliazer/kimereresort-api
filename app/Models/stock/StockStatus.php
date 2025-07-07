<?php

namespace App\Models\stock;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class StockStatus extends Model
{
    use HasFactory;
    protected $primaryKey = 'id';
    protected $fillable = [
        'product_id',
        'store_id',
        'quantity',
        'activity',
        'created_by',
        'updated_by',
    ];
}
