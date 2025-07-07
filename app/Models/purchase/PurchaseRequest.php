<?php

namespace App\Models\purchase;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PurchaseRequest extends Model
{
    use HasFactory;
    protected $primaryKey = 'id';
    protected $fillable = [
        'store_id',
        'additional_amount',
        'total_amount',
        'description',
        'status',
        'created_by',
        'updated_by',
    ];
}
