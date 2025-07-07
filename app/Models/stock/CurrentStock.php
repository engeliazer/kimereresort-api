<?php

namespace App\Models\stock;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CurrentStock extends Model
{
    use HasFactory;

    protected $fillable = ['product_id', 'batch_id', 'quantity', 'purchase_price', 'sell_price', 'max_discount', 'taxable', 'tax_rate', 'status', 'store_id', 'created_by', 'updated_by',];
    protected $primaryKey = 'id';

    public static function clearStock($productId, $sellingPrice, $deductedQuantity, $store_id,$created_by,$specifiedBatches = []): array
    {
        $remainingQuantity = $deductedQuantity;
        $clearedStock = [];

        if (!empty($specifiedBatches)) {
            // Clear stock based on specified batches
            foreach ($specifiedBatches as $specifiedBatch) {
                $batchId = $specifiedBatch['batch_id'];
                $quantityToDeduct = min($specifiedBatch['quantity'], $remainingQuantity);

                $stock = CurrentStock::where('product_id', $productId)
                    ->where('batch_id', $batchId)
                    ->first();

                if ($stock && $quantityToDeduct > 0) {
                    // Update the current stock quantity
                    $stock->quantity -= $quantityToDeduct;
                    $stock->save();

                    // Record the cleared stock details
                    $clearedStock[] = [
                        'batch_id' => $batchId,
                        'deducted_quantity' => $quantityToDeduct,
                    ];

                    $remainingQuantity -= $quantityToDeduct;
                }

                if ($remainingQuantity <= 0) {
//                    update current stock status to INACTIVE if quantity is 0
                    $currentStock = CurrentStock::where('product_id', $productId)
                        ->where('batch_id', $batchId)
                        ->where('quantity', 0)
                        ->update(['status' => 'INACTIVE']);

                    break; // All required quantity has been deducted
                }
            }
        } else {
            // Clear stock based on FIFO principle
            $currentStocks = CurrentStock::where('product_id', $productId)
                ->where('sell_price', $sellingPrice)
                ->orderBy('batch_id')
                ->get();

            foreach ($currentStocks as $stock) {
                $quantityToDeduct = min($stock->quantity, $remainingQuantity);

                if ($quantityToDeduct > 0) {
                    // Update the current stock quantity
                    $stock->quantity -= $quantityToDeduct;
                    $stock->save();

                    // Record the cleared stock details
                    $clearedStock[] = [
                        'batch_id' => $stock->batch_id,
                        'deducted_quantity' => $quantityToDeduct,
                    ];

                    $remainingQuantity -= $quantityToDeduct;
                }

                if ($remainingQuantity <= 0) {
//                    update current stock status to INACTIVE if quantity is 0
                    $currentStock = CurrentStock::where('product_id', $productId)
                        ->where('sell_price', $sellingPrice)
                        ->where('quantity', 0)
                        ->update(['status' => 'INACTIVE']);
                    break; // All required quantity has been deducted
                }
            }
        }

//        log stock transaction using stock transaction model
        $stock = StockTransactions::logStockTransaction($productId, $store_id, 'OUT', $deductedQuantity, 'Sale', $created_by, true);

        return $clearedStock;
    }
}
