<?php

namespace App\Models\stock;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class StockRequest extends Model
{
    use HasFactory;
    protected $primaryKey = 'id';
    protected $fillable = [
        'from_store_id',
        'product_id',
        'to_store_id',
        'quantity',
        'status',
        'processed_by',
        'processed_at',
        'description',
        'process_comments',
        'created_by',
        'updated_by',
    ];
}
