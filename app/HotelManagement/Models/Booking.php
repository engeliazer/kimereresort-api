<?php

namespace App\HotelManagement\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Booking extends Model
{
    use SoftDeletes;

    protected $table = 'hm_bookings';

    protected $fillable = [
        'room_id',
        'guest_name',
        'phone',
        'check_in',
        'check_out',
        'rate',
        'total_amount',
        'status',
        'check_in_time',
        'check_out_time',
        'cancelled_at',
        'cancel_reason',
        'refund_amount',
        'notes'
    ];

    protected $casts = [
        'check_in' => 'date',
        'check_out' => 'date',
        'rate' => 'decimal:2',
        'total_amount' => 'decimal:2',
        'refund_amount' => 'decimal:2',
        'check_in_time' => 'datetime',
        'check_out_time' => 'datetime',
        'cancelled_at' => 'datetime'
    ];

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

    public function details(): HasMany
    {
        return $this->hasMany(BookingDetail::class);
    }

    /**
     * Get all deposits for this booking.
     */
    public function deposits(): HasMany
    {
        return $this->hasMany(BookingDeposit::class, 'booking_id');
    }

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($booking) {
            $booking->total_amount = $booking->calculateTotalAmount();
        });

        static::updating(function ($booking) {
            if ($booking->isDirty(['rate', 'check_in', 'check_out'])) {
                $booking->total_amount = $booking->calculateTotalAmount();
            }
        });
    }

    public function calculateTotalAmount(): float
    {
        $days = $this->check_in->diffInDays($this->check_out);
        return $days * $this->rate;
    }
} 