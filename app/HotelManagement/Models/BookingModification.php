<?php

namespace App\HotelManagement\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Models\User;

class BookingModification extends Model
{
    protected $table = 'hm_booking_modifications';

    protected $fillable = [
        'booking_id',
        'booking_detail_ids',
        'modification_type',
        'old_room_id',
        'new_room_id',
        'old_rate',
        'new_rate',
        'base_rate',
        'price_difference',
        'rate_difference',
        'discount_rate',
        'requested_by',
        'requested_at',
        'status',
        'comments'
    ];

    protected $casts = [
        'booking_detail_ids' => 'array',
        'old_rate' => 'decimal:2',
        'new_rate' => 'decimal:2',
        'base_rate' => 'decimal:2',
        'price_difference' => 'decimal:2',
        'rate_difference' => 'decimal:2',
        'discount_rate' => 'decimal:2',
        'requested_at' => 'datetime'
    ];

    /**
     * Get the booking that owns the modification.
     */
    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    /**
     * Get the user who requested the modification.
     */
    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    /**
     * Get the old room.
     */
    public function oldRoom(): BelongsTo
    {
        return $this->belongsTo(Room::class, 'old_room_id');
    }

    /**
     * Get the new room.
     */
    public function newRoom(): BelongsTo
    {
        return $this->belongsTo(Room::class, 'new_room_id');
    }
} 