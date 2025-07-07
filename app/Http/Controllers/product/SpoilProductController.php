<?php

namespace App\Http\Controllers\product;

use App\Http\Controllers\common\BaseController;
use App\Models\product\SpoilProduct;
use App\Models\stock\StockMovement;
use App\Models\stock\StockSession;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SpoilProductController extends BaseController
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        //
    }

    public function storeIndex($store_id): JsonResponse
    {
        $spoilProducts = SpoilProduct::where('spoil_products.store_id', $store_id)
            ->join('products', 'products.id', '=', 'spoil_products.product_id')
            ->join('users', 'users.id', '=', 'spoil_products.created_by')
            ->join('product_categories', 'product_categories.id', '=', 'products.category_id')
            ->join('service_centers', 'service_centers.id', '=', 'spoil_products.store_id')
            ->select('spoil_products.*', 'products.name as product_name', DB::raw("concat(users.first_name,' ',users.last_name) as created_by"), 'product_categories.name as category_name','service_centers.name as store_name')
            ->get();
        return $this->sendResponse(['products' => $spoilProducts], 'Spoil Products retrieved successfully', 100);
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
    public function store(Request $request): JsonResponse
    {
//        get stock session id
        $stockSessionId = StockSession::getActiveStockSession($request->store_id);


        //Create a new spoil product
        $spoilProduct = new SpoilProduct();
        $spoilProduct->product_id = $request->product_id;
        $spoilProduct->store_id = $request->store_id;
        $spoilProduct->quantity = $request->quantity;
        $spoilProduct->rate = $request->rate;
        $spoilProduct->value = $request->amount;
        $spoilProduct->description = $request->description;
        $spoilProduct->category = $request->category;
        $spoilProduct->status = 'INITIATED';
        $spoilProduct->created_by = $request->created_by;
        $spoilProduct->updated_by = $request->updated_by;
        $spoilProduct->stock_session_id = $stockSessionId;

        if ($spoilProduct->save()) {
            return $this->sendResponse(['status' => 100, 'message' => 'Spoil Product created Successfully'], 'Spoil Product created Successfully', 100);
        }
        return $this->sendResponse([], 'Spoil Product failed to create', 104);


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
        //Update spoil product for id = $id
        $spoilProduct = SpoilProduct::find($id);
        $spoilProduct->status = $request->status;
        $spoilProduct->verified_by = $request->verified_by;
        $spoilProduct->verified_at = now();
        $spoilProduct->updated_by = $request->updated_by;

        if ($spoilProduct->save()) {

//            if status is approved, update stock status
            if ($request->status == 'APPROVED') {
                $details = [
                    'product_id' => $spoilProduct->product_id,
                    'from_store_id' => $spoilProduct->store_id,
                    'to_store_id' => 1,
                    'quantity' => $spoilProduct->quantity,
                    'activity' => $spoilProduct->category,
                    'description' => $spoilProduct->description,
                    'created_by' => $spoilProduct->created_by,
                    'updated_by' => $spoilProduct->updated_by,
                    'stock_session_id' => $spoilProduct->stock_session_id
                ];
                $date = Carbon::now();
                $parsedDate = Carbon::parse($date);
                $details = [
                    'product_id' => $spoilProduct->product_id,
                    'from_store_id' => $spoilProduct->store_id,
                    'to_store_id' => 1,
                    'quantity' => $spoilProduct->quantity,
                    'activity' => $spoilProduct->category,
                    'description' => $spoilProduct->description,
                    'movement_date' => $parsedDate,
                    'created_by' => $spoilProduct->created_by,
                    'stock_session_id' => $spoilProduct->stock_session_id,
                ];
                if (StockMovement::saveMovement($details, false, 'Spoil Product','Addition')) {
                    return $this->sendResponse(['status' => 100, 'message' => 'Spoil Product updated Successfully'], 'Spoil Product updated Successfully', 100);
                }
            }

            return $this->sendResponse(['status' => 100, 'message' => 'Spoil Product updated Successfully'], 'Spoil Product updated Successfully', 100);
        }
        return $this->sendResponse([], 'Spoil Product failed to update', 104);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        //
    }
}
