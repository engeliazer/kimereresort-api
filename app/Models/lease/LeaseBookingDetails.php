<?php

namespace App\Models\lease;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class LeaseBookingDetails extends Model
{
    use HasFactory;
    protected $primaryKey = 'id';
    protected $fillable = [
        'booking_id',
        'check_in_at',
        'check_out_date',
        'check_out_time',
        'created_by',
        'updated_by',
        'status'
    ];
}
