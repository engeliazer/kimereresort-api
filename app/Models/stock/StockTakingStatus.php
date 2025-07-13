<?php

namespace App\Models\stock;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class StockTakingStatus extends Model
{
    use HasFactory;

    protected $table = 'stock_taking_status';
    
    protected $fillable = [
        'stock_taking_session_id',
        'product_id',
        'physical_count',
        'system_count',
        'variance',
        'description',
        'created_by',
        'updated_by'
    ];

    protected $casts = [
        'physical_count' => 'decimal:2',
        'system_count' => 'decimal:2',
        'variance' => 'decimal:2'
    ];

    /**
     * Get the stock taking session that owns the status
     */
    public function stockTakingSession()
    {
        return $this->belongsTo(StockTakingSession::class, 'stock_taking_session_id');
    }

    /**
     * Get the product that owns the status
     */
    public function product()
    {
        return $this->belongsTo(\App\Models\product\Products::class, 'product_id');
    }

    /**
     * Get the user who created the status
     */
    public function creator()
    {
        return $this->belongsTo(\App\Models\User::class, 'created_by');
    }

    /**
     * Get the user who last updated the status
     */
    public function updater()
    {
        return $this->belongsTo(\App\Models\User::class, 'updated_by');
    }

    /**
     * Scope to get statuses by session
     */
    public function scopeBySession($query, $sessionId)
    {
        return $query->where('stock_taking_session_id', $sessionId);
    }

    /**
     * Calculate variance
     */
    public function calculateVariance()
    {
        $this->variance = $this->physical_count - $this->system_count;
        return $this->variance;
    }
} 