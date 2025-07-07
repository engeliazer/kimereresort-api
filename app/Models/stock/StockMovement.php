<?php

namespace App\Models\stock;

use App\Models\product\ProductPriceList;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class StockMovement extends Model
{
    use HasFactory;

    protected $primaryKey = 'id';
    protected $fillable = [
        'product_id',
        'from_store_id',
        'to_store_id',
        'quantity',
        'activity',
        'description',
        'movement_date',
        'created_by',
        'updated_by',
        'stock_session_id',
        'to_stock_session_id',
        'to_previous_quantity',
        'to_new_quantity',
        'from_previous_quantity',
        'from_new_quantity',
    ];

    public static function saveMovement($details, $isInitial, $description, $category = 'Addition'): bool
    {
//        get product category using product id
        $product = DB::table('product_categories')
            ->join('products', 'product_categories.id', '=', 'products.category_id')
            ->where('products.id', '=', $details['product_id'])
            ->select('product_categories.*')
            ->first();

        if ($product->business_type == 'Products' || $product->business_type == 'Material') {
            $fromPreviousQuantity = $details['from_store_id'] == 1 ? 0 :  DB::table('stock_statuses')
                ->where('product_id', '=', $details['product_id'])
                ->where('store_id', '=', $details['from_store_id'])
                ->first()->quantity;
            $toPreviousQuantity = $details['to_store_id'] == 1 ? 0 : optional(DB::table('stock_statuses')
                ->where('product_id', '=', $details['product_id'])
                ->where('store_id', '=', $details['to_store_id'])
                ->first())->quantity ?? 0;
            if ($category == 'Addition') {
                $fromNewQuantity = $details['from_store_id'] == 1 ? 0 : $fromPreviousQuantity - $details['quantity'];
                $toNewQuantity = $details['to_store_id'] == 1 ? 0 : $toPreviousQuantity + $details['quantity'];
            } else {
                $fromNewQuantity = $details['from_store_id'] == 1 ? 0 : $fromPreviousQuantity + $details['quantity'];
                $toNewQuantity = $details['from_store_id'] == 1 ? 0 : $toPreviousQuantity - $details['quantity'];
            }

            $details['from_previous_quantity'] = $fromPreviousQuantity;
            $details['to_previous_quantity'] = $toPreviousQuantity;
            $details['from_new_quantity'] = $fromNewQuantity;
            $details['to_new_quantity'] = $toNewQuantity;
        }

        $model = new StockMovement();


        if ($model->fill($details)->save()) {
            $updateQuantity = self::updateStockStatus($details, $isInitial, $description);
            if (isset($details['request_id'])) {
                $update = self::updateStockRequest($details);
            }
            return true;
        }
        return false;
    }

    public static function updateStockStatus($details, $isInitial, $description): bool
    {
        $productId = $details['product_id'];
        $fromStoreId = $details['from_store_id'];
        $storeId = $details['to_store_id'];
        $quantity = $details['quantity'];

        $status = true;


        $exists = DB::table('product_price_lists')
            ->where('product_id', '=', $productId)
            ->where('service_center_id', '=', $storeId)
            ->first();

        if ($exists) {
            $model = ProductPriceList::find($exists->id);
            $newQuantity = $exists->current_quantity + $quantity;
            $model->current_quantity = $newQuantity < 0 ? 0 : $newQuantity;

            if (!$model->save()) {
                $status = false;
            }
        }

        $allocated = DB::table('stock_statuses')
            ->where('product_id', '=', $productId)
            ->where('store_id', '=', $storeId)
            ->first();

        if ($allocated) {

//            get product category
            $product = DB::table('product_categories')
                ->join('products', 'product_categories.id', '=', 'products.category_id')
                ->where('products.id', '=', $productId)
                ->select('product_categories.*')
                ->first();

            if ($product->business_type == 'Products' || $product->business_type == 'Material') {
                $model = StockStatus::find($allocated->id);
                $newQuantity = $allocated->quantity + $quantity;
                $model->quantity = $newQuantity < 0 ? 0 : $newQuantity;

                if (!$model->save()) {
                    $status = false;
                }
            } else {
                return false;
            }


        } else {
            $model = new StockStatus();
            $details = [
                'product_id' => $productId,
                'store_id' => $storeId,
                'quantity' => $quantity,
                'activity' => $description,
                'created_by' => $details['created_by'],
                'updated_by' => $details['created_by'],
            ];

            if (!$model->fill($details)->save()) {
                $status = false;
            }
        }
        if (!$isInitial) {
            $exists = DB::table('product_price_lists')
                ->where('product_id', '=', $productId)
                ->where('service_center_id', '=', $fromStoreId)
                ->first();

            if ($exists) {
                $model = ProductPriceList::find($exists->id);
                $newQuantity = $exists->current_quantity - $quantity;
                $model->current_quantity = $newQuantity < 0 ? 0 : $newQuantity;

                if (!$model->save()) {
                    $status = false;
                }
            }

            $allocated = DB::table('stock_statuses')
                ->where('product_id', '=', $productId)
                ->where('store_id', '=', $fromStoreId)
                ->first();

            if ($allocated) {
                $product = DB::table('product_categories')
                    ->join('products', 'product_categories.id', '=', 'products.category_id')
                    ->where('products.id', '=', $productId)
                    ->select('product_categories.*')
                    ->first();
                if ($product->business_type == 'Products' || $product->business_type == 'Material') {

                    $model = StockStatus::find($allocated->id);
                    $newQuantity = $allocated->quantity - $quantity;
                    $model->quantity = $newQuantity < 0 ? 0 : $newQuantity;

                    if (!$model->save()) {
                        $status = false;
                    }
                }
            }
        }

        return $status;
    }

    public static function updateStockRequest($details): bool
    {
        $model = StockRequest::find($details['request_id']);

        $updates = [
            'processed_by' => $details['created_by'],
            'process_comments' => $details['description'],
            'status' => $details['status'],
        ];

        if ($model->update($updates)) {
            return true;
        }

        return false;
    }

    public static function approveStockMovement($details, $isInitial, $description): bool
    {
        $model = new StockMovement();

        if (isset($details['request_id'])) {
            $update = self::updateStockRequest($details);
            return true;
        }

        return false;
    }
}
