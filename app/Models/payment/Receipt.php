<?php

namespace App\Models\payment;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Receipt extends Model
{
    use HasFactory;
    protected $primaryKey = 'id';
    protected $fillable = [
        'receipt_number',
        'amount',
        'reference',
        'payment_source',
        'store_id',
        'customer_id',
        'description',
        'created_by',
        'updated_by',
        'stock_session_id'
    ];
}
