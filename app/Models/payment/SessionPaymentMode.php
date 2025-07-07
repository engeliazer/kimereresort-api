<?php

namespace App\Models\payment;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SessionPaymentMode extends Model
{
    use HasFactory;
    protected $primaryKey = 'id';
    protected $fillable = [
        'session_id',
        'mode_id',
        'reference_no',
        'amount',
        'created_by',
        'updated_by',
    ];
}
