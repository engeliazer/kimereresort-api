<?php

namespace App\Http\Controllers\stock;

use App\Http\Controllers\common\BaseController;
use App\Models\services\ServiceCenter;
use App\Models\stock\StockRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class RequestStockController extends BaseController
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        //
    }

    public function stockRequisitionProducts(Request $request,$storeId,$targetStore): JsonResponse
    {
//        get subscriber using store id
        $category = $request->query('category');

        $subscriber = DB::table('service_centers')->where('id', '=',$storeId)->first();
//        get all products for subscriber id where business type is Products
        $stockRequest = DB::table('vw_stock_status')
            ->where('center_id', '=', $targetStore)
            ->whereIn('business_type', ['Products','Material']);

        // Apply status filter if provided
        if ($category !== null && $category !== '' && $category !== 'null') {
            $stockRequest->where('vw_stock_status.category_id', '=', $category);
        }
        $stocks = $stockRequest->get();
        return $this->sendResponse(['products' => $stocks], 'Stock requests retrieved successfully', 100);

    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request): JsonResponse
    {
        $stock = new StockRequest();

        $details = [
            'from_store_id' => $request->from_store_id,
            'product_id' => $request->product_id,
            'to_store_id' => $request->to_store_id,
            'quantity' => $request->quantity,
            'description' => $request->description,
            'created_by' => $request->created_by,
            'updated_by' => $request->updated_by,
        ];

        if ($request->from_store_id == $request->to_store_id) {
            return $this->sendResponse(['status' => 103, 'message' => 'You can not request from your own store'], 'You can not request from your own store', 103);
        }

        if ($stock->create($details)) {
            $result = ['status' => 101, 'message' => 'Stock request created successfully'];
            return $this->sendResponse($result, 'Stock request created successfully', 100);
        } else {
            $result = ['status' => 103, 'message' => 'Stock request creation failed'];
            return $this->sendResponse($result, 'Stock request creation failed', 201);
        }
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
