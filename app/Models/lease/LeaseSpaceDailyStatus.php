<?php

namespace App\Models\lease;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class LeaseSpaceDailyStatus extends Model
{
    use HasFactory;

    protected $primaryKey = 'id';
    protected $fillable = [
        'lease_space_id','status_date','status','created_by','updated_by','is_current'
    ];
}
