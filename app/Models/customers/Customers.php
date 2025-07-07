<?php

namespace App\Models\customers;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Customers extends Model
{
    use HasFactory;
    protected $primaryKey = 'id';
    protected $fillable = [
        'name',
        'company',
        'address',
        'email',
        'phone',
        'store_id',
        'company_id',
        'created_by',
        'updated_by',
    ];
}
