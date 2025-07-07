<?php

namespace App\Models\stock;

use App\Models\product\Product;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class StockTransactions extends Model
{
    use HasFactory;

    public mixed $product_id;
    public mixed $store_id;
    public mixed $transaction_type;
    public mixed $quantity;
    public mixed $created_by;
    public mixed $updated_by;

    protected $fillable = ['product_id', 'store_id', 'transaction_type', 'quantity', 'created_by', 'reason', 'updated_by'];
    protected $primaryKey = 'id';

//    log stock transaction
    public static function logStockTransaction($product_id, $store_id, $transaction_type, $quantity, $reason, $created_by, $updateProduct = false, $purchaseDetails = null): bool
    {
//        try {
//        if quantity is null or 0, return false
        if ($quantity == null || $quantity == 0) {
            return false;
        }
        $stock = new StockTransactions();

//        prepare details into a variable

        $newQuantity = $transaction_type == 'IN' ? $quantity : -$quantity;
        $details = ['product_id' => $product_id, 'store_id' => $store_id, 'transaction_type' => $transaction_type, 'quantity' => $quantity, 'reason' => $reason, 'created_by' => $created_by, 'updated_by' => $created_by];

        if ($stock->create($details)) {
//                if ($updateProduct) {
//                    $updateProductQuantity = self::updateProductQuantity($product_id, $newQuantity, $created_by);
//                }

            return true;
        } else {
            return false;
        }
//        } catch (\Exception $exception) {
//            return false;
//        }

    }

//    Update product quantity
    public static function updateProductQuantity($product_id, $quantity, $created_by): bool
    {
        $product = Product::find($product_id);
        $product->quantity = $product->quantity + $quantity;
        $product->updated_by = $created_by;
        if ($product->save()) {
            return true;
        } else {
            return false;
        }
    }

//    add to the current stock
    public static function addToCurrentStock($details): bool
    {
        $currentStock = new CurrentStock();
        $currentStock->fill($details);
        if ($currentStock->save()) {
            return true;
        } else {
            return false;
        }
    }

    public static function initializeStockStatus($details): bool
    {
//        Check if product already exists in the stock status for the store
//        $stockStatus = StockStatus::where('product_id', $details['product_id'])
//            ->where('store_id', $details['store_id'])
//            ->first();
//        if ($stockStatus) {
//            return false;
//        }

        $model = new StockStatus();
        $modelDetails = [
            'product_id' => $details['product_id'],
            'store_id' => $details['store_id'],
            'quantity' => 0,
            'activity' => 'Initial Stock',
            'created_by' => $details['created_by'],
            'updated_by' => $details['created_by']
        ];

        $model->fill($modelDetails);
        if ($model->save()) {
            return true;
        } else {
            return false;
        }

    }

    public static function addToCurrentMovement($details): bool
    {
        $currentStock = new StockMovement();
        if ($details['quantity']) {

        }
        $currentStock->fill($details);
        if ($currentStock->save()) {
            return true;
        } else {
            return false;
        }
    }

}
