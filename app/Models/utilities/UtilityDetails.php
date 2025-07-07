<?php

namespace App\Models\utilities;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class UtilityDetails extends Model
{
    use HasFactory;

    protected $fillable = [
        'utility_id',
        'expense_date',
        'amount',
        'created_by',
        'updated_by',
    ];

    public $primaryKey = 'id';
}
