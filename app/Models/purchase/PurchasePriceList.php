<?php

namespace App\Models\purchase;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class PurchasePriceList extends Model
{
    use HasFactory;

    protected $primaryKey = 'id';
    protected $fillable = [
        'store_id',
        'product_id',
        'last_purchase_price',
        'last_purchase_date',
        'created_by',
        'updated_by',
    ];

    public static function updatePurchasePrice($details): bool
    {
        $exists = DB::table('purchase_price_lists')
            ->where('product_id', '=', $details['product_id'])
            ->first();

        if ($exists) {
            $updates = [
                'store_id' => $details['store_id'],
                'product_id' => $details['product_id'],
                'last_purchase_price' => $details['last_purchase_price'],
                'last_purchase_date' => $details['last_purchase_date'],
                'updated_by' => $details['updated_by'],
            ];
            $model = PurchasePriceList::find($exists->id);
            if ($model->fill($details)->save()) {
                return true;
            }
        } else {
            $updates = [
                'store_id' => $details['store_id'],
                'product_id' => $details['product_id'],
                'last_purchase_price' => $details['last_purchase_price'],
                'last_purchase_date' => $details['last_purchase_date'],
                'created_by' => $details['created_by'],
                'updated_by' => $details['updated_by'],
            ];
            $model = new PurchasePriceList();
            if ($model->fill($details)->save()) {
                return true;
            }
        }
        return false;
    }
}
