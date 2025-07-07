<?php

namespace App\Models\utilities;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class UtilityTypes extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'store_id',
        'recurring',
        'created_by',
        'updated_by',
    ];

    public $primaryKey = 'id';

}
