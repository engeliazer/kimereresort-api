<?php

namespace App\Models\stock;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class StockRequisition extends Model
{
    use HasFactory;
    protected $primaryKey = 'id';
    protected $fillable = [
        'from_store_id',
        'to_store_id',
        'reference_no',
        'amount',
        'description',
        'status',
        'created_by',
        'updated_by',
        'stock_session_id',
    ];

    public static function getStockRequisitionReference($from_store_id,$to_store_id): string
    {
//        count stock requisitions where from_store_id and to_store_id are equal to the given values
        $stockRequisition = StockRequisition::where('from_store_id', $from_store_id)->where('to_store_id', $to_store_id)->count();

        return $from_store_id.'-'.$to_store_id.'-'.(str_pad($stockRequisition + 1, 4, '0', STR_PAD_LEFT));
    }
}
