<?php

namespace App\Models\stock;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class StockRequisitionDetail extends Model
{
    use HasFactory;
    protected $primaryKey = 'id';
    protected $fillable = [
        'stock_requisition_id',
        'product_id',
        'quantity',
        'price',
        'amount',
        'created_by',
        'updated_by'
    ];
}
