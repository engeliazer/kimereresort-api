<?php

namespace App\Models\purchase;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PurchaseRequestDetail extends Model
{
    use HasFactory;
    protected $primaryKey = 'id';
    protected $fillable = [
        'request_id',
        'product_id',
        'quantity',
        'initial_quantity',
        'rate',
        'amount',
        'initial_amount',
        'description',
        'created_by',
        'updated_by',
    ];
}
