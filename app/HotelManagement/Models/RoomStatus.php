<?php

namespace App\HotelManagement\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RoomStatus extends Model
{
    protected $table = 'hm_room_status';

    // Define all possible room statuses
    const STATUS_AVAILABLE = 'available';
    const STATUS_OCCUPIED = 'occupied';
    const STATUS_BOOKED = 'booked';
    const STATUS_MAINTENANCE = 'maintenance';
    const STATUS_CLEANING = 'cleaning';

    // Array of all possible statuses
    const ROOM_STATUSES = [
        self::STATUS_AVAILABLE,
        self::STATUS_OCCUPIED,
        self::STATUS_BOOKED,
        self::STATUS_MAINTENANCE,
        self::STATUS_CLEANING
    ];

    protected $fillable = [
        'room_id',
        'session_date',
        'status',
        'stock_session_id',
        'last_updated_at',
        'updated_by',
        'comments'
    ];

    protected $casts = [
        'session_date' => 'date',
        'last_updated_at' => 'datetime'
    ];

    /**
     * Get the room that owns the status.
     */
    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }

    /**
     * Get the stock session that owns the status.
     */
    public function stockSession(): BelongsTo
    {
        return $this->belongsTo(\App\Models\stock\StockSession::class);
    }

    /**
     * Get the user who last updated the status.
     */
    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(\App\Models\User::class, 'updated_by');
    }
} 