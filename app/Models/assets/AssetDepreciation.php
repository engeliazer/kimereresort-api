<?php

namespace App\Models\assets;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class AssetDepreciation extends Model
{
    use HasFactory;
    protected $primaryKey = 'id';
    protected $fillable = [
        'batch_id',
        'depreciation_month',
        'depreciation_year',
        'previous_value',
        'previous_total_value',
        'current_value',
        'current_total_value',
        'quantity',
        'applied_rate',
        'created_by',
        'updated_by',
    ];

//    public static function applyDepreciation($assetBatchId, $month, $year, $userId): float|int
//    {
//        // Retrieve the asset instance and category
//        $batch = AssetBatch::find($assetBatchId);
//        $asset = Asset::find($batch->asset_id);
//        $category = AssetCategory::find($asset->category_id);
//
//        // Calculate the previous value
//        $previousValue = $batch->current_value;
//
//        // Convert annual depreciation rate to monthly rate
//        $monthlyRate = $category->depreciation_rate / 100 / 12;
//
//        // Calculate the depreciation
//        $currentValue = $previousValue * (1 - $monthlyRate);
//        if ($currentValue < 0){
//            $currentValue = 0;
//        }
//
//        // Create the depreciation record
//        AssetDepreciation::create([
//            'batch_id' => $assetBatchId,
//            'depreciation_month' => $month,
//            'depreciation_year' => $year,
//            'previous_value' => $previousValue,
//            'quantity' => $batch->quantity,
//            'previous_total_value' => $previousValue * $batch->quantity,
//            'current_value' => $currentValue,
//            'current_total_value' => $currentValue * $batch->quantity,
//            'applied_rate' => $category->depreciation_rate,
//            'created_by' => $userId,
//        ]);
//
////        Update batch with the current values
//        $batch->current_value = $currentValue;
//        $batch->save();
//        return $currentValue;
//    }
    public static function applyDepreciation($assetBatchId, $startMonth, $startYear,$endMonth,$endYear,$storeId,$userId): float|int|null
    {
        // Define the OUT parameter
        $finalValue = 0;

        try {
            // Call the stored procedure
            $result = DB::select('CALL applyDepreciation(?, ?, ?, ?, ?, ?, ?, @finalValue)', [
                $assetBatchId, $startMonth, $startYear, $endMonth, $endYear, $userId, $storeId
            ]);

            // Retrieve the OUT parameter
            $finalValueResult = DB::select('SELECT @finalValue AS finalValue');
            $finalValue = $finalValueResult[0]->finalValue;
        }catch (\Exception $ex){

        }
        // Return or use the final value as needed
        return $finalValue;
    }

}
