<?php

namespace App\Http\Controllers\product;

use App\Http\Controllers\common\BaseController;
use App\Models\logs\ActivityLogs;
use App\Models\products\ProductReturns;
use App\Models\stock\StockTransactions;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class ProductReturnsController extends BaseController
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
     * Store a newly created resource in storage.
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function store(Request $request): JsonResponse
    {
        //Create a new product return
        $productReturn = new ProductReturns();

//        prepare the details into a variable
        $details = ['sale_id' => $request->sale_id, 'product_id' => $request->product_id, 'batch_id' => $request->batch_id, 'quantity' => $request->quantity, 'reason' => $request->reason, 'created_by' => $request->created_by, 'approved_by' => $request->approved_by, 'status' => $request->status, 'updated_by' => $request->updated_by,'store_id'=>$request->store_id];

//        if not saved return error
        if (!$productReturn->create($details)) {
            $result = ['status' => 103, 'message' => 'Error Creating Product Return',];
            return $this->sendResponse($result, 'Error Creating Product Return', 201);
        } else {
//
            $result = ['status' => 100, 'message' => 'Product Return Created Successfully',];
            return $this->sendResponse($result, 'Product Return Created Successfully', 201);
        }
    }

//    Approve Product Return
    public function approveProductReturn(Request $request): JsonResponse
    {
        //Create a new product return
        $productReturn = ProductReturns::find($request->id);

        $productReturn->status = $request->status;
        $productReturn->approved_by = $request->approved_by;

//        if not saved return error
        if (!$productReturn->save()) {
            $result = ['status' => 103, 'message' => 'Error Approving Product Return',];
            return $this->sendResponse($result, 'Error Approving Product Return', 201);
        } else {
//      Log the activity
            $activity = new StockTransactions();
            $activity::logStockTransaction($productReturn->product_id, $productReturn->store_id, 'IN', $productReturn->quantity, 'Product Return', $request->approved_by, true);
            $result = ['status' => 100, 'message' => 'Product Return Approved Successfully',];
            return $this->sendResponse($result, 'Product Return Approved Successfully', 201);
        }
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
}
