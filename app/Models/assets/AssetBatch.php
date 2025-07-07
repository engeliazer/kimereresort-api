<?php

namespace App\Models\assets;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class AssetBatch extends Model
{
    use HasFactory;

    protected $primaryKey = 'id';
    protected $fillable = [
        'asset_id',
        'value',
        'purchase_date',
        'quantity',
        'batch_reference',
        'store_id',
        'location',
        'vendor_id',
        'created_by',
        'updated_by',
    ];

    public static function createBatch($attributes)
    {
        $leaveSpace = new AssetBatch();

        $leaveSpace->fill($attributes);
        if ($leaveSpace->save()) {
            return $leaveSpace->id;
        }
        return false;
    }

    public static function assetBatchReference($asset_id, $storeId): string
    {
        $current = DB::table('asset_batches')
            ->where('store_id', '=', $storeId)
            ->count();

        $next = $current + 1;

        return str_pad($next, 5, "0", STR_PAD_LEFT);
    }

    public static function assetPurchaseHistory($id): Collection
    {
        return DB::table('asset_batches')
            ->join('vendors', 'vendors.id', '=', 'asset_batches.vendor_id')
            ->join('users', 'users.id', '=', 'asset_batches.created_by')
            ->select(
                'asset_batches.id as id',
                'asset_batches.value as purchase_value',
                'asset_batches.purchase_date as purchase_date',
                'asset_batches.quantity as purchase_quantity',
                'asset_batches.location as purchase_location',
                'asset_batches.batch_reference as batch_reference',
                'vendors.name as vendor_name',
                'vendors.address as vendor_address',
                'users.first_name as created_by',
                'asset_batches.created_at as created_at',
            )
            ->where('asset_batches.asset_id','=',$id)
            ->get();
    }
}
