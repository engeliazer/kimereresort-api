<?php

namespace App\HotelManagement\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class HouseKeeping extends Model
{
    use SoftDeletes;

    protected $table = 'hm_house_keeping';

    // Define all possible housekeeping statuses
    const STATUS_IN_PROGRESS = 'in progress';
    const STATUS_DO_NOT_DISTURB = 'do not disturb';
    const STATUS_COMPLETED = 'completed';

    // Array of all possible statuses
    const HOUSEKEEPING_STATUSES = [
        self::STATUS_IN_PROGRESS,
        self::STATUS_DO_NOT_DISTURB,
        self::STATUS_COMPLETED
    ];

    // Define all possible materials statuses
    const MATERIALS_STATUS_PENDING = 'pending';
    const MATERIALS_STATUS_CONFIRMED = 'confirmed';
    const MATERIALS_STATUS_USED = 'used';
    const MATERIALS_STATUS_RETURNED = 'returned';

    // Array of all possible materials statuses
    const MATERIALS_STATUSES = [
        self::MATERIALS_STATUS_PENDING,
        self::MATERIALS_STATUS_CONFIRMED,
        self::MATERIALS_STATUS_USED,
        self::MATERIALS_STATUS_RETURNED
    ];

    protected $fillable = [
        'room_id',
        'session_id',
        'assignee',
        'status',
        'materials_status',
        'materials',
        'created_by',
        'updated_by'
    ];

    protected $casts = [
        'materials' => 'array'
    ];

    /**
     * Get the room that owns the housekeeping assignment.
     */
    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }

    /**
     * Get the stock session that owns the housekeeping assignment.
     */
    public function session(): BelongsTo
    {
        return $this->belongsTo(\App\Models\stock\StockSession::class, 'session_id');
    }

    /**
     * Get the user assigned to this housekeeping task.
     */
    public function assigneeUser(): BelongsTo
    {
        return $this->belongsTo(\App\Models\User::class, 'assignee');
    }

    /**
     * Get the user who created this housekeeping assignment.
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(\App\Models\User::class, 'created_by');
    }

    /**
     * Get the user who last updated this housekeeping assignment.
     */
    public function updater(): BelongsTo
    {
        return $this->belongsTo(\App\Models\User::class, 'updated_by');
    }

    /**
     * Get the materials for this housekeeping assignment.
     */
    public function materials(): HasMany
    {
        return $this->hasMany(HousekeepingMaterial::class, 'assignment_id');
    }
} 