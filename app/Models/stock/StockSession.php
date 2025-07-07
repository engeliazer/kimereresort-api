<?php

namespace App\Models\stock;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class StockSession extends Model
{
    use HasFactory;
    protected $primaryKey = 'id';
    protected $fillable = [
        'store_id',
        'stock_date',
        'reference_no',
        'status',
        'opened_by',
        'closed_by',
        'verified_by',
        'verified_at',
        'created_by',
        'updated_by',
        'stock_session_id',
    ];

    public static function getActiveStockSession($store_id): int
    {
        $stockSession = StockSession::where('store_id', $store_id)->whereNot('status', 'VERIFIED')->first();
        if ($stockSession) {
            return $stockSession->id;
        }
        return 0;
    }
}
