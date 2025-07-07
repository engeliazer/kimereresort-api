<?php

namespace App\Models\stock;

use App\Models\products\Products;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Stock extends Model
{
    use HasFactory;
    public mixed $product_id;
    public mixed $store_id;
    public mixed $transaction_type;
    public mixed $quantity;
    public mixed $created_by;
    public mixed $updated_by;

    protected $fillable = [
        'product_id',
        'store_id',
        'transaction_type',
        'quantity',
        'created_by',
        'reason',
        'updated_by'
    ];
    protected $primaryKey = 'id';

//    log stock transaction
    public static function logStockTransaction($product_id, $store_id, $transaction_type, $quantity, $reason,$created_by)
    {
        $stock = new Stock();

//        prepare details into a variable

        $newQuantity = $transaction_type == 'IN' ? $quantity : -$quantity;
        $details = [
            'product_id' => $product_id,
            'store_id' => $store_id,
            'transaction_type' => $transaction_type,
            'quantity' => $quantity,
            'reason' => $reason,
            'created_by' => $created_by,
            'updated_by' => $created_by
        ];

        if ($stock->create($details)){
            $updateProductQuantity = self::updateProductQuantity($product_id, $newQuantity,$created_by);
            return true;
        }else{
            return false;
        }

    }

//    Update product quantity
    public static function updateProductQuantity($product_id, $quantity,$created_by)
    {
        $product = Products::find($product_id);
        $product->quantity = $product->quantity + $quantity;
        $product->updated_by = $created_by;
        if ($product->save()){
            return true;
        }else{
            return false;
        }
    }

}
