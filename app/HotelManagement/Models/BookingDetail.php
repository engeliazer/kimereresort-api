<?php

namespace App\HotelManagement\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BookingDetail extends Model
{
    use SoftDeletes;

    protected $table = 'hm_booking_details';

    protected $fillable = [
        'booking_id',
        'room_id',
        'booking_date',
        'status',
        'rate',
        'base_rate',
        'applied',
        'applied_status',
        'comments',
        'discount_rate',
        'created_by',
        'updated_by'
    ];

    protected $casts = [
        'booking_date' => 'date',
        'rate' => 'decimal:2',
        'base_rate' => 'decimal:2',
        'discount_rate' => 'decimal:2'
    ];

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
} 