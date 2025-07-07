<?php

namespace App\HotelManagement\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Models\stock\StockSession;
use App\Models\User;

class BookingDeposit extends Model
{
    use SoftDeletes;

    protected $table = 'hm_booking_deposits';

    protected $fillable = [
        'session_id',
        'booking_id',
        'guest_name',
        'amount',
        'total_amount',
        'payment_method',
        'description',
        'status',
        'received_by',
        'received_date',
        'allocated_by',
        'allocation_date',
        'notes',
        'created_by',
        'updated_by'
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'total_amount' => 'decimal:2',
        'received_date' => 'datetime',
        'allocation_date' => 'datetime'
    ];

    /**
     * Get the stock session that owns the deposit.
     */
    public function stockSession(): BelongsTo
    {
        return $this->belongsTo(StockSession::class, 'session_id');
    }

    /**
     * Get the booking that owns the deposit.
     */
    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    /**
     * Get the user who received the deposit.
     */
    public function receiver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'received_by');
    }

    /**
     * Get the user who allocated the deposit.
     */
    public function allocator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'allocated_by');
    }

    /**
     * Get the user who created the deposit.
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Get the user who updated the deposit.
     */
    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    /**
     * Scope to filter by status.
     */
    public function scopeByStatus($query, $status)
    {
        return $query->where('status', $status);
    }

    /**
     * Scope to filter by payment method.
     */
    public function scopeByPaymentMethod($query, $paymentMethod)
    {
        return $query->where('payment_method', $paymentMethod);
    }

    /**
     * Scope to filter by date range.
     */
    public function scopeByDateRange($query, $startDate, $endDate)
    {
        return $query->whereBetween('received_date', [$startDate, $endDate]);
    }

    /**
     * Scope to filter by receiver.
     */
    public function scopeByReceiver($query, $receiverId)
    {
        return $query->where('received_by', $receiverId);
    }

    /**
     * Scope to filter by allocator.
     */
    public function scopeByAllocator($query, $allocatorId)
    {
        return $query->where('allocated_by', $allocatorId);
    }

    /**
     * Scope to search by booking ID, guest name, or description.
     */
    public function scopeSearch($query, $search)
    {
        return $query->where(function ($q) use ($search) {
            $q->where('booking_id', 'like', "%{$search}%")
              ->orWhere('guest_name', 'like', "%{$search}%")
              ->orWhere('description', 'like', "%{$search}%");
        });
    }

    /**
     * Check if deposit can be allocated.
     */
    public function canBeAllocated(): bool
    {
        return $this->status === 'pending';
    }

    /**
     * Allocate the deposit.
     */
    public function allocate($allocatedBy, $notes = null): bool
    {
        if (!$this->canBeAllocated()) {
            return false;
        }

        return $this->update([
            'status' => 'allocated',
            'allocated_by' => $allocatedBy,
            'allocation_date' => now(),
            'notes' => $notes,
            'updated_by' => $allocatedBy
        ]);
    }

    /**
     * Get the current open stock session for store_id 3.
     */
    public static function getCurrentStockSession(): ?StockSession
    {
        return StockSession::where('store_id', 3)
            ->whereNot('status', 'VERIFIED')
            ->first();
    }

    /**
     * Create a new deposit with current stock session.
     */
    public static function createWithCurrentSession(array $data): ?self
    {
        $stockSession = self::getCurrentStockSession();
        
        if (!$stockSession) {
            return null;
        }

        $data['session_id'] = $stockSession->id;
        $data['created_by'] = auth()->id();
        
        return self::create($data);
    }
} 