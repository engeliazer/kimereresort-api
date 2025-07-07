<?php

namespace App\Models\assets;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class AssetLocation extends Model
{
    use HasFactory;
    protected $primaryKey = 'id';
    protected $fillable = [
        'asset_batch_id',
        'service_center_id',
        'store_id',
        'user_id',
        'from_service_center_id',
        'asset_in',
        'asset_out',
        'movement_date',
        'reason',
        'quantity',
        'reference',
        'created_by',
        'updated_by',
    ];

    public static function createLocation($attributes): bool
    {
        $leaveSpace = new AssetLocation();

        $leaveSpace->fill($attributes);
        if ($leaveSpace->save()) {
            return true;
        }
        return false;
    }

    public static function assetBatchLocationReference($batch_id,$storeId): string
    {
        $current = DB::table('asset_locations')
            ->where('service_center_id','=',$storeId)
            ->count();

        $next = $current + 1;

        return str_pad($next, 5, "0", STR_PAD_LEFT);
    }
}
