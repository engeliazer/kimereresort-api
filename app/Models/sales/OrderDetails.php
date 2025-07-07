<?php

namespace App\Models\sales;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class OrderDetails extends Model
{
    use HasFactory;

    public mixed $order_id;
    public mixed $product_id;
    public mixed $batch_id;
    public mixed $quantity;
    public mixed $unit_price;
    public mixed $subtotal;
    public mixed $created_by;
    public mixed $updated_by;

    protected $fillable = [
        'order_id',
        'product_id',
        'batch_id',
        'quantity',
        'unit_price',
        'purchase_price',
        'discount_rate',
        'subtotal',
        'status',
        'created_by',
        'updated_by',
        'description',
    ];
    protected $primaryKey = 'id';
}
