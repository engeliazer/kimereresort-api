<?php

namespace App\Models\utilities;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Utilities extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'utility_id',
        'amount',
        'description',
        'from_date',
        'to_date',
        'status',
        'created_by',
        'updated_by',
        'store_id',
        'stock_session_id',
        'attachment',
        'vendor_id'

    ];

    public $primaryKey = 'id';
}
