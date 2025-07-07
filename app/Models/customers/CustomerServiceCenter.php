<?php

namespace App\Models\customers;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CustomerServiceCenter extends Model
{
    use HasFactory;
    protected $primaryKey = 'id';
    protected $fillable = [
        'customer_id',
        'store_id',
        'description',
        'created_by',
        'updated_by',
    ];
}
