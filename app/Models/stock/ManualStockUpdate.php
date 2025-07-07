<?php

namespace App\Models\stock;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ManualStockUpdate extends Model
{
    use HasFactory;
    protected $fillable = [
        'store_id',
        'product_id',
        'previous_quantity',
        'new_quantity',
        'stock_session_id',
        'reason',
        'created_by',
        'updated_by',
        'purchase_price'
    ];
    protected $primaryKey = 'id';
}
