<?php

namespace App\Http\Controllers\stock;

use App\Http\Controllers\common\BaseController;
use App\Models\stock\StockMovement;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class StockMovementController extends BaseController
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        //
    }

    public function getMovements($storeId): JsonResponse
    {

//        get service center details
        $store = DB::table('service_centers')->where('id', '=', $storeId)->first();

        $movements = DB::table('vw_stock_movement')
            ->where('vw_stock_movement.from_store_id', '=', $storeId)
            ->orWhere('vw_stock_movement.to_store_id', '=', $storeId)
            ->orderBy('id', 'desc')
            ->get();

        $stock = DB::table('sales_stock_summary')
            ->where('store_id', '=', $storeId)
            ->orWhere('store_id', '=', 0)
            ->whereIn('business_type',  ['Products','Material'])
            ->get();

        $overallStock = DB::table('vw_overall_stock_status')
            ->where('subscriber_id', '=', $store->subscriber_id)
//            ->where('business_type', '=', 'Products')
            ->whereIn('business_type',  ['Products','Material'])
            ->get();

        $stockRequests = DB::table('vw_stock_requests')
            ->where('to_store_id', '=', $storeId)
            ->where('status', '=', 'PENDING')
            ->get();

        $approvedStockRequests = DB::table('vw_stock_requests')
            ->where('to_store_id', '=', $storeId)
            ->where('status', '=', 'APPROVED')
            ->get();

        $result = ['status' => 100, 'message' => 'Pending Prices Retrieved Successfully',
            'movements' => [
                'history' => $movements,
                'stock' => $stock,
                'overall_stock' => $overallStock,
                'requests' => $stockRequests,
                'approved_requests' => $approvedStockRequests,
            ],
        ];

        return $this->sendResponse($result, 'Current Stock Details Retrieved Successfully', 201);


    }
    public function getStockStatus($storeId): JsonResponse
    {

//        get service center details
        $store = DB::table('service_centers')->where('id', '=', $storeId)->first();

//        $movements = DB::table('vw_stock_movement')
//            ->where('vw_stock_movement.from_store_id', '=', $storeId)
//            ->orWhere('vw_stock_movement.to_store_id', '=', $storeId)
//            ->orderBy('id', 'desc')
//            ->get();

        $stock = DB::table('sales_stock_summary as sss')
            ->join('products as p', 'sss.product_id', '=', 'p.id')
            ->select('sss.*', 'p.current_purchase_price as purchase_price')
            ->where('sss.store_id', '=', $storeId)
//            ->where('sss.product_id', '=', 27)
//            ->orWhere('store_id', '=', 0)
            ->whereIn('sss.business_type',  ['Products','Material'])
            ->get();


//        $overallStock = DB::table('vw_overall_stock_status')
//            ->where('subscriber_id', '=', $store->subscriber_id)
////            ->where('business_type', '=', 'Products')
//            ->whereIn('business_type',  ['Products','Material'])
//            ->get();

//        $stockRequests = DB::table('vw_stock_requests')
//            ->where('to_store_id', '=', $storeId)
//            ->where('status', '=', 'PENDING')
//            ->get();

//        $approvedStockRequests = DB::table('vw_stock_requests')
//            ->where('to_store_id', '=', $storeId)
//            ->where('status', '=', 'APPROVED')
//            ->get();

        $result = ['status' => 100, 'message' => 'Pending Prices Retrieved Successfully',
            'movements' => [
//                'history' => $movements,
                'stock' => $stock,
//                'overall_stock' => $overallStock,
//                'requests' => $stockRequests,
//                'approved_requests' => $approvedStockRequests,
            ],
        ];

        return $this->sendResponse($result, 'Current Stock Details Retrieved Successfully', 201);


    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        //Save the stock movement
        $date = Carbon::now();
        $parsedDate = Carbon::parse($date);

        $stockSession = DB::table('stock_sessions')->where('store_id', $request->from_store_id)->whereNot('status', 'VERIFIED')->first();
        $toStockSession = DB::table('stock_sessions')->where('store_id', $request->to_store_id)->whereNot('status', 'VERIFIED')->first();
        $movementDetails = [
            'product_id' => $request->product_id,
            'from_store_id' => $request->from_store_id,
            'to_store_id' => $request->to_store_id,
            'quantity' => $request->quantity,
            'activity' => 'Stock Movement',
            'movement_date' => $parsedDate,
            'created_by' => $request->created_by,
            'updated_by' => $request->created_by,
            'description' => $request->description,
            'request_id' => $request->request_id,
            'status' => $request->status,
            'stock_session_id' => $stockSession ? $stockSession->id : 0,
            'to_stock_session_id' => $toStockSession ? $toStockSession->id : 0,
        ];

//        return $this->sendResponse(['status' => 100, 'message' => 'DD created Successfully','dd' => $movementDetails], 'DD created Successfully', 100);

        if ($request->status !== 'PROCESSED'){
            if (StockMovement::approveStockMovement($movementDetails, false, 'Stock Movement')) {
                return $this->sendResponse(['status' => 100, 'message' => 'Movement approved Successfully'], 'Movement created Successfully', 100);
            }else{
                return $this->sendResponse([], 'Movement failed approve', 104);
            }
        }else{
            if (StockMovement::saveMovement($movementDetails, false, 'Stock Movement','Addition')) {
                return $this->sendResponse(['status' => 100, 'message' => 'Movement created Successfully'], 'Movement created Successfully', 100);
            }else{
                return $this->sendResponse([], 'Movement failed save', 104);
            }
        }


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
