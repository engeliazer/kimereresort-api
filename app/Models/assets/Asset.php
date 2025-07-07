<?php

namespace App\Models\assets;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class Asset extends Model
{
    use HasFactory;

    protected $primaryKey = 'id';
    protected $fillable = [
        'name',
        'description',
        'reference',
        'category_id',
        'value',
        'purchase_date',
        'store_id',
        'created_by',
        'updated_by',
    ];

    public static function assetReference($category_id, $storeId): string
    {
        $current = DB::table('assets')
            ->where('store_id', '=', $storeId)
            ->where('category_id', '=', $storeId)
            ->count();

//        $subscriber = ServiceCenter::storeSubscriber($storeId);

        $next = $current + 1;

        return $storeId . '-' . str_pad($next, 4, "0", STR_PAD_LEFT);
    }

    public static function assetSummary($assetId): array
    {
        $date = Carbon::now();
        $parsedDate = Carbon::parse($date);
        $summary = DB::table('assets')
            ->select(
                'assets.id as asset_id',
                'assets.name as asset_name',
                'asset_categories.name as category_name',
                'assets.reference as asset_reference',
                'assets.description as asset_details',
                DB::raw('SUM(asset_batches.quantity) as current_quantity'),
//                DB::raw("get_asset_value_at_date(assets.id, '$parsedDate') as current_value")
            )
            ->join('asset_categories', 'assets.category_id', '=', 'asset_categories.id')
            ->join('asset_batches', 'assets.id', '=', 'asset_batches.asset_id')
            ->where('assets.id', $assetId)
            ->groupBy(
                'assets.id',
                'assets.name',
                'asset_categories.name',
                'assets.description',
                'assets.reference'
            )->first();

        $purchaseHistory = AssetBatch::assetPurchaseHistory($assetId);

//        id
//        asset_batch_id
//        service_center_id
//        quantity
//        movement_date
//        reason
//        reference
//        status
//        assignment_type
//        user_id
//        created_by
//        updated_by
//        created_at
//        updated_at

        $locationHistory = DB::table('asset_locations')
            ->join('asset_batches','asset_batches.id','=','asset_locations.asset_batch_id')
            ->join('service_centers','service_centers.id','=','asset_locations.service_center_id')
            ->join('service_centers as cs','cs.id','=','asset_locations.from_service_center_id')
            ->join('users','users.id','=','asset_locations.user_id','left')
            ->select(
                'asset_locations.movement_date',
                'asset_locations.reason',
                'asset_locations.asset_in',
                'asset_locations.asset_out',
                'asset_locations.assignment_type',
                'asset_locations.created_by',
                'asset_locations.created_at',
                'asset_batches.batch_reference',
                'asset_batches.id as batch_id',
                'service_centers.name as department',
                'cs.name as from_department',
                'users.first_name as assignee',
                DB::raw('SUM(asset_locations.quantity) as quantity'),
            )
            ->where('asset_batches.asset_id','=',$assetId)
            ->groupBy(
                'asset_locations.movement_date',
                'asset_locations.reason',
                'asset_locations.asset_in',
                'asset_locations.asset_out',
                'asset_locations.assignment_type',
                'asset_locations.created_by',
                'asset_locations.created_at',
                'asset_batches.batch_reference',
                'asset_batches.id',
                'service_centers.name',
                'cs.name',
                'users.first_name',
            )
            ->get();

        return [
            'summary' => $summary,
            'purchase_history' => $purchaseHistory,
            'location_history' => $locationHistory,
        ];
    }

    function calculateDepreciatedValue($assetId, $date)
    {
        // Retrieve asset and depreciation rates
        $asset = Asset::find($assetId);
        $depreciationRates = DepreciationRate::where('asset_id', $assetId)
            ->orderBy('effective_date')
            ->get();

        // Initialize values
        $initialValue = $asset->value;
        $purchaseDate = Carbon::parse($asset->purchase_date);
        $endDate = Carbon::parse($date);

        // Calculate depreciation
        $currentValue = $initialValue;
        $previousDate = $purchaseDate;

        foreach ($depreciationRates as $rate) {
            $effectiveDate = Carbon::parse($rate->effective_date);

            if ($effectiveDate->greaterThan($endDate)) {
                break;
            }

            // Calculate the duration for which this rate was effective
            $duration = $previousDate->diffInDays($effectiveDate);

            // Apply depreciation for the period
            $currentValue -= ($currentValue * ($rate->rate / 100) * ($duration / 365));

            // Update the previous date
            $previousDate = $effectiveDate;
        }

        // Apply depreciation up to the end date
        if ($previousDate->lessThan($endDate)) {
            $duration = $previousDate->diffInDays($endDate);
            $currentRate = $depreciationRates->last()->rate;
            $currentValue -= ($currentValue * ($currentRate / 100) * ($duration / 365));
        }

        return $currentValue;
    }



}
