<?php

namespace App\Models\sales;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TableBilling extends Model
{
    use HasFactory;
    protected $primaryKey = 'id';
    protected $fillable = [
        'order_id',
        'name',
        'description',
        'bill_amount',
        'status',
        'stock_session_id',
        'created_by',
        'updated_by',
    ];
}
