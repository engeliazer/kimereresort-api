<?php

namespace App\Models\lease;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class LeaseStatus extends Model
{
    use HasFactory;
    protected $primaryKey = 'id';
    protected $fillable = [
        'lease_id',
        'status',
        'created_by',
        'updated_by',
    ];
}
