<?php

namespace App\Models\purchase;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Purchases extends Model
{
    use HasFactory;

    public mixed $product_id;
    public mixed $batch_id;
    public mixed $vendor_id;
    public mixed $purchase_reference;
    public mixed $receipt_number;
    public mixed $purchase_price;
    public mixed $quantity;
    public mixed $purchase_date;
    public mixed $store_id;

    protected $fillable = [
        'product_id',
        'batch_id',
        'vendor_id',
        'purchase_reference',
        'receipt_number',
        'purchase_price',
        'quantity',
        'purchase_date',
        'store_id',
        'created_by',
        'updated_by'
    ];

    public static function generateBatchId($productId): ?string
    {
//        if product id is not provided, return null
        if (!$productId) {
            return null;
        }
        $purchaseDate = Carbon::now();
        $purchaseDateFormatted = $purchaseDate->format('Ymd');
        $batchId = $productId . '-' . $purchaseDateFormatted;
        $serialNumber = 1;

//        count the number of batches with the same batch id
        $count = Purchases::where('product_id', $productId)->count();
        if ($count > 0) {
            $serialNumber = $count + 1;
        }

//        pad the serial number with zeros
        $serialNumber = str_pad($serialNumber, 4, '0', STR_PAD_LEFT);
        return $productId . '-' . $purchaseDate->format('dmY') . '-' . $serialNumber;
    }

}
