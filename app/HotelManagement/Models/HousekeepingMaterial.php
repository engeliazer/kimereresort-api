<?php

namespace App\HotelManagement\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HousekeepingMaterial extends Model
{
    use SoftDeletes;

    protected $table = 'hm_housekeeping_materials';

    // Define material statuses
    const STATUS_CONFIRMED = 'confirmed';
    const STATUS_USED = 'used';
    const STATUS_RETURNED = 'returned';

    // Array of all possible statuses
    const MATERIAL_STATUSES = [
        self::STATUS_CONFIRMED,
        self::STATUS_USED,
        self::STATUS_RETURNED
    ];

    protected $fillable = [
        'session_id',
        'assignment_id',
        'product_id',
        'quantity',
        'status',
        'created_by',
        'updated_by'
    ];

    /**
     * Get the stock session that owns the housekeeping material.
     */
    public function session(): BelongsTo
    {
        return $this->belongsTo(\App\Models\stock\StockSession::class, 'session_id');
    }

    /**
     * Get the housekeeping assignment that owns the material.
     */
    public function assignment(): BelongsTo
    {
        return $this->belongsTo(HouseKeeping::class, 'assignment_id');
    }

    /**
     * Get the product that owns the material.
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Product::class, 'product_id');
    }

    /**
     * Get the user who created this material record.
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(\App\Models\User::class, 'created_by');
    }

    /**
     * Get the user who last updated this material record.
     */
    public function updater(): BelongsTo
    {
        return $this->belongsTo(\App\Models\User::class, 'updated_by');
    }
} 