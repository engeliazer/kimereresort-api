<?php

namespace App\Models\assets;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AssetCategory extends Model
{
    use HasFactory;
    protected $primaryKey = 'id';
    protected $fillable = [
        'name',
        'description',
        'depreciation_rate',
        'store_id',
        'created_by',
        'updated_by'
    ];
}
