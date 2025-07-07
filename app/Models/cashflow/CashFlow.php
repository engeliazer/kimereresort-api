<?php

namespace App\Models\cashflow;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CashFlow extends Model
{
    use HasFactory;

    protected $primaryKey = 'id';
    protected $fillable = [
        'category_id',
        'description',
        'date',
        'source',
        'reference',
        'status',
        'store_id',
        'amount',
        'created_by',
        'updated_by',
    ];
}
