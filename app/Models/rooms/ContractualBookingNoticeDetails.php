<?php

namespace App\Models\rooms;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ContractualBookingNoticeDetails extends Model
{
    use HasFactory;
    protected $primaryKey = 'id';
    protected $fillable = [
        'notice_id',
        'customer_id',
        'days',
        'rate',
        'amount',
        'start_date',
        'end_date',
        'status',
        'created_by',
        'updated_by'
    ];
}
