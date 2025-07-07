<?php

namespace App\Models\sales;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Sales extends Model
{
    use HasFactory;

    public mixed $order_id;
    public mixed $store_id;
    public mixed $total_amount;
    public mixed $created_by;
    public mixed $updated_by;

    protected $fillable = [
        'order_id',
        'store_id',
        'total_amount',
        'payment_status',
        'created_by',
        'updated_by',
        'status',
        'cancelled_by',
    ];

    protected $primaryKey = 'id';
}
