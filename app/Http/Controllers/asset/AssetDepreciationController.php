<?php

namespace App\Http\Controllers\asset;

use App\Http\Controllers\common\BaseController;
use App\Models\assets\AssetDepreciation;
use App\Models\services\ServiceCenter;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AssetDepreciationController extends BaseController
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        // Define the input variables
        $startMonth = $request->start_month; // starting month (e.g., January)
        $startYear = $request->start_year; // starting year
        $endMonth = $request->end_month; // ending month (e.g., March)
        $endYear = $request->end_year; // ending year

        // Calculate the first day of the month $x and year $y
        $startDate = Carbon::create($startYear, $startMonth, 1)->startOfMonth()->toDateString();

        // Calculate the last day of the month $m and year $n
        $endDate = Carbon::create($endYear, $endMonth, 1)->endOfMonth()->toDateString();

        // Build the query
        $batches = DB::table('asset_batches')
//            ->where('id','=','4')
            ->where('purchase_date','<=', $startDate)
//            ->where('purchase_date', [$startDate, $endDate])
            ->get();

        foreach ($batches as $batch){
            $dep = AssetDepreciation::applyDepreciation($batch->id, $request->start_month, $request->start_year, $request->end_month, $request->end_year,  $request->store_id,$request->created_by);
        }

        $subscriber = ServiceCenter::storeSubscriber($request->store_id);

        $depreciation = DB::table('asset_depreciations')
            ->join('service_centers', 'service_centers.id', '=', 'asset_depreciations.store_id')
            ->join('subscribers', 'subscribers.id', '=', 'service_centers.subscriber_id')
            ->join('asset_batches', 'asset_batches.id', 'asset_depreciations.batch_id')
            ->join('assets', 'assets.id', 'asset_batches.asset_id')
            ->join('asset_categories', 'assets.category_id', 'asset_categories.id')
            ->whereBetween('depreciation_date',[$startDate,$endDate])
            ->where('subscribers.id', '=', $subscriber->id)
            ->select('asset_depreciations.*', 'service_centers.name as center_name', 'subscribers.name as subscriber_name', 'assets.name as asset_name','asset_categories.name as category_name')
            ->orderBy('depreciation_year')
            ->orderBy('depreciation_month')
            ->get();

        $result = ['depreciation' => $depreciation, 'status' => 101, 'message' => 'Depreciation retrieved successfully'];

        return $this->sendResponse($result, 'Depreciation retrieved successfully successfully', 100);

    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        //
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        //
    }
}
