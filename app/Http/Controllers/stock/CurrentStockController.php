<?php

namespace App\Http\Controllers\stock;

use App\Http\Controllers\common\BaseController;
use App\Models\services\ServiceCenter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;

class CurrentStockController extends BaseController
{
    /**
     * Display a listing of the resource.
     *
     * @return Response
     */
    public function index()
    {
        //
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return Response
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param Request $request
     * @return Response
     */
    public function store(Request $request)
    {
        //
    }

    /**
     * Display the specified resource.
     *
     * @param int $id
     * @return Response
     */
    public function show($id)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param int $id
     * @return Response
     */
    public function edit($id)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     *
     * @param Request $request
     * @param int $id
     * @return Response
     */
    public function update(Request $request, $id)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param int $id
     * @return Response
     */
    public function destroy($id)
    {
        //
    }

//    get summary of the current stock by grouping by product id, product name, category id, category name, store id, store name
    public function currentStockSummary($id): JsonResponse
    {
//       Query current stock summary from view current_stock_summary
        $currentStockSummary = DB::table('current_stock_summary')->where('store_id', '=', $id)->get();
        if ($currentStockSummary) {
            $result = ['status' => 100, 'message' => 'Current Stock Summary Retrieved Successfully', 'stock' => $currentStockSummary];
            return $this->sendResponse($result, 'Current Stock Summary Retrieved Successfully', 201);
        }
        $result = ['status' => 103, 'message' => 'Error Retrieving Current Stock Summary',];
        return $this->sendResponse($result, 'Error Retrieving Current Stock Summary', 201);
    }

    public function overallStockStatus($storeId): JsonResponse
    {
        $subscriber = ServiceCenter::storeSubscriber($storeId);
        $subscriberId = $subscriber->id;
        $stock = DB::table('vw_overall_stock_status')->where('subscriber_id', '=', $subscriberId)->get();
        if ($stock) {
            $result = ['status' => 100, 'message' => 'Current Stock Summary Retrieved Successfully', 'stock' => $stock];
            return $this->sendResponse($result, 'Current Stock Summary Retrieved Successfully', 201);
        }
        $result = ['status' => 103, 'message' => 'Error Retrieving Current Stock Summary',];
        return $this->sendResponse($result, 'Error Retrieving Current Stock Summary', 201);
    }
    public function purchaseStockStatus($storeId): JsonResponse
    {
        $stock = DB::table('vw_purchase_stock_status')->where('store_id', '=', $storeId)->get();
        if ($stock) {
            $result = ['status' => 100, 'message' => 'Current Stock Summary Retrieved Successfully', 'stock' => $stock];
            return $this->sendResponse($result, 'Current Stock Summary Retrieved Successfully', 201);
        }
        $result = ['status' => 103, 'message' => 'Error Retrieving Current Stock Summary',];
        return $this->sendResponse($result, 'Error Retrieving Current Stock Summary', 201);
    }
    public function additionalPurchaseStockStatus($storeId,$id): JsonResponse
    {
        $stock = DB::table('vw_purchase_stock_status')
            ->where('store_id', '=', $storeId)
            ->whereNotIn('product_id', function ($query) use ($id) {
                $query->select('product_id')
                    ->from('purchase_request_details')
                    ->where('request_id', '=', $id);
            })
            ->get();

        if ($stock) {
            $result = ['status' => 100, 'message' => 'Current Stock Summary Retrieved Successfully', 'stock' => $stock];
            return $this->sendResponse($result, 'Current Stock Summary Retrieved Successfully', 201);
        }
        $result = ['status' => 103, 'message' => 'Error Retrieving Current Stock Summary',];
        return $this->sendResponse($result, 'Error Retrieving Current Stock Summary', 201);
    }
    public function salesStockSummary($id): JsonResponse
    {
//       Query current stock summary from view current_stock_summary
        $salesStockSummary = DB::table('sales_stock_summary')
            ->where('store_id', '=', $id)
            ->where(function ($query) {
                $query->where('sell_price', '>', 0)
                    ->orWhere('category_id', '=', 23);
            })
            ->get();
        if ($salesStockSummary) {
            $result = ['status' => 100, 'message' => 'Current Stock Summary Retrieved Successfully', 'stock' => $salesStockSummary];
            return $this->sendResponse($result, 'Current Stock Summary Retrieved Successfully', 201);
        }
        $result = ['status' => 103, 'message' => 'Error Retrieving Current Stock Summary',];
        return $this->sendResponse($result, 'Error Retrieving Current Stock Summary', 201);
    }
//    get details of current stock by using product id
    public function currentStockDetails($id): JsonResponse
    {
//       Query current stock summary from view current_stock_summary
        $currentStockDetails = DB::table('current_stocks')
//            join products table
            ->join('products', 'current_stocks.product_id', '=', 'products.id')
//            join categories table
            ->join('product_categories as categories', 'products.category_id', '=', 'categories.id')
//            select columns
            ->select('current_stocks.*', 'products.name as product_name', 'categories.name as category_name')
            ->where('current_stocks.product_id', '=', $id)
            ->where('current_stocks.quantity', '>', 0)
            ->where('current_stocks.status', '=', 'ACTIVE')
            ->get();
        if ($currentStockDetails) {
            $result = ['status' => 100, 'message' => 'Current Stock Details Retrieved Successfully', 'stock' => $currentStockDetails];
            return $this->sendResponse($result, 'Current Stock Details Retrieved Successfully', 201);
        }
        $result = ['status' => 103, 'message' => 'Error Retrieving Current Stock Details',];
        return $this->sendResponse($result, 'Error Retrieving Current Stock Details', 201);
    }

    public function stockRequestItemDetails($storeId, $productId): JsonResponse
    {

        $subscriber = ServiceCenter::storeSubscriber($storeId);
        $subscriberId = $subscriber->id;

        $stockSummary = DB::table('products')
            ->join('product_categories as categories', 'categories.id', '=', 'products.category_id')
            ->join('unit_of_measures as uom','uom.id','=','products.measure_id')
            ->select('products.name','categories.name as category_name','products.description','uom.name as unit_of_measure')
            ->where('products.id', '=', $productId)
            ->first();

        $pending = DB::table('vw_stock_requests')
            ->where('product_id', '=', $productId)
            ->where('from_store_id', '=', $storeId)
            ->where('status', '=', 'PENDING')
            ->get();

        $stockDetails = DB::table('vw_stock_status')
            ->where('product_id', '=', $productId)
            ->where('subscriber_id', '=', $subscriberId)
            ->get();

        $result = ['status' => 100, 'message' => 'Stock Details retrieved successfully', 'details' => [
            'summary' => $stockSummary,
            'details' => $stockDetails,
            'pending' => $pending
        ]];
        return $this->sendResponse($result, 'Stock Details', 201);
    }

//    Get current stock details by product id and store id
    public function currentStockDetailsByProductAndPrice($productId, $price): JsonResponse
    {
//       Query current stock summary from view current_stock_summary
        $currentStockDetails = DB::table('current_stocks')
//            join products table
            ->join('products', 'current_stocks.product_id', '=', 'products.id')
//            join categories table
            ->join('product_categories as categories', 'products.category_id', '=', 'categories.id')
//            select columns
            ->select('current_stocks.*', 'products.name as product_name', 'categories.name as category_name', 'categories.business_type as business_type')
            ->where('current_stocks.product_id', '=', $productId)
//            ->where('current_stocks.sell_price', '=', $price)
            ->where('current_stocks.quantity', '>', 0)
            ->where('current_stocks.status', '=', 'ACTIVE')
            ->get();
        if ($currentStockDetails) {
            $result = ['status' => 100, 'message' => 'Current Stock Details Retrieved Successfully', 'stock' => $currentStockDetails];
            return $this->sendResponse($result, 'Current Stock Details Retrieved Successfully', 201);
        }
        $result = ['status' => 103, 'message' => 'Error Retrieving Current Stock Details',];
        return $this->sendResponse($result, 'Error Retrieving Current Stock Details', 201);
    }



}
