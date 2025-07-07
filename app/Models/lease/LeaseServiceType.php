<?php

namespace App\Models\lease;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class LeaseServiceType extends Model
{
    use HasFactory;
    protected $primaryKey = 'id';

    protected $fillable = [
        'name','billing_type','store_id','created_by','updated_by','category'
    ];
}
