<?php

namespace App\Models\lease;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class LeaseStatusChangeRequest extends Model
{
    use HasFactory;
    protected $primaryKey = 'id';
    protected $fillable = [
        'lease_id',
        'previous_status',
        'new_status',
        'status',
        'description',
        'created_by',
        'updated_by',
    ];
}
