<?php

namespace App\Models\Models\food;

use Illuminate\Database\Eloquent\Model;

class FoodBom extends Model
{
    protected $table = 'food_bom';
    protected $primaryKey = 'id';
    
    protected $fillable = [
        'product_id',
        'food_type_id',
        'component_product_id',
        'component_qty',
        'uom',
        'store_id',
        'is_active',
        'effective_from',
        'effective_to',
        'notes',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'component_qty' => 'decimal:6',
        'is_active' => 'boolean',
        'effective_from' => 'date',
        'effective_to' => 'date',
    ];
}

