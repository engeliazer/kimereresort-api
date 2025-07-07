<?php

namespace App\Models\stock;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class StockVerifications extends Model
{
    use HasFactory;

    public mixed $store_id;
    public mixed $product_id;
    public mixed $quantity;
    public mixed $system_quantity;
    public mixed $difference;
    public mixed $reason;
    public mixed $created_by;
    public mixed $updated_by;
    public mixed $schedule_id;


    protected $fillable = [
        'store_id',
        'product_id',
        'schedule_id',
        'batch_id',
        'quantity',
        'system_quantity',
        'difference',
        'status',
        'details',
        'reason',
        'created_by',
        'updated_by',
    ];

    protected $primaryKey = 'id';
}
