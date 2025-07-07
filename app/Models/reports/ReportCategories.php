<?php

namespace App\Models\reports;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ReportCategories extends Model
{
    use HasFactory;
    protected $primaryKey = 'id';
    protected $fillable = [
        'store_id',
        'name',
        'description',
        'type',
        'created_by',
        'updated_by',
    ];
}
