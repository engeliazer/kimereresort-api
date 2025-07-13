<?php

namespace App\Models\stock;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class StockTakingSession extends Model
{
    use HasFactory;

    protected $table = 'stock_taking_sessions';
    
    protected $fillable = [
        'store_id',
        'reference_no',
        'stock_date',
        'status',
        'description',
        'start_date',
        'end_date',
        'created_by',
        'closed_by',
        'verified_by',
        'verified_at',
        'updated_by'
    ];

    protected $casts = [
        'stock_date' => 'date',
        'start_date' => 'date',
        'end_date' => 'date',
        'verified_at' => 'datetime'
    ];

    /**
     * Get the store that owns the stock taking session
     */
    public function store()
    {
        return $this->belongsTo(\App\Models\common\ServiceCenter::class, 'store_id');
    }

    /**
     * Get the user who created the session
     */
    public function creator()
    {
        return $this->belongsTo(\App\Models\User::class, 'created_by');
    }

    /**
     * Get the user who closed the session
     */
    public function closedBy()
    {
        return $this->belongsTo(\App\Models\User::class, 'closed_by');
    }

    /**
     * Get the user who verified the session
     */
    public function verifiedBy()
    {
        return $this->belongsTo(\App\Models\User::class, 'verified_by');
    }

    /**
     * Get the user who last updated the session
     */
    public function updater()
    {
        return $this->belongsTo(\App\Models\User::class, 'updated_by');
    }

    /**
     * Scope to get open sessions
     */
    public function scopeOpen($query)
    {
        return $query->where('status', 'Open');
    }

    /**
     * Scope to get closed sessions
     */
    public function scopeClosed($query)
    {
        return $query->where('status', 'Closed');
    }

    /**
     * Scope to get verified sessions
     */
    public function scopeVerified($query)
    {
        return $query->where('status', 'Verified');
    }

    /**
     * Scope to get sessions by store
     */
    public function scopeByStore($query, $storeId)
    {
        return $query->where('store_id', $storeId);
    }
}
