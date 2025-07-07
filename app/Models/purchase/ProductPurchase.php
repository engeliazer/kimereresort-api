<?php

namespace App\Models\purchase;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ProductPurchase extends Model
{
    use HasFactory;

    protected $primaryKey = 'id';

    protected $fillable = [
        'store_id',
        'purchase_request_id',
        'reference_no',
        'amount',
        'description',
        'purchase_date',
        'status',
        'created_by',
        'updated_by'
    ];

    public static function createReferenceNo($purchaseRequestId)
    {
        $count = ProductPurchase::where('purchase_request_id', $purchaseRequestId)->count();

        return 'P-' . $purchaseRequestId . '-' . str_pad($count + 1, 4, '0', STR_PAD_LEFT);
    }

}
