<?php

namespace App\Http\Controllers\purchase;

use App\Http\Controllers\common\BaseController;
use App\Models\purchase\PurchasePriceList;
use App\Models\purchase\Purchases;
use App\Models\stock\StockMovement;
use App\Models\stock\StockTransactions;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;

class PurchasesController extends BaseController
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
     * @return JsonResponse
     */
    public function store(Request $request): JsonResponse
    {
//        get purchase batch id
        $purchaseBatchId = Purchases::generateBatchId($request->product_id);
        //register purchase
        $purchase = new Purchases();

//        prepare details into a variable
        $details = ['product_id' => $request->product_id, 'batch_id' => $purchaseBatchId, 'vendor_id' => $request->vendor_id, 'purchase_reference' => $request->purchase_reference, 'receipt_number' => $request->receipt_number, 'purchase_price' => $request->purchase_price, 'quantity' => $request->quantity, 'purchase_date' => $request->purchase_date, 'store_id' => $request->store_id, 'created_by' => $request->created_by];

        DB::beginTransaction();

        if ($purchase->fill($details)->save()) {

            $details = ['product_id' => $request->product_id, 'store_id' => $request->store_id, 'quantity' => $request->quantity, 'purchase_price' => $request->purchase_price, 'max_discount' => 0, 'taxable' => 0, 'tax_rate' => 0, 'created_by' => $request->created_by, 'batch_id' => $purchaseBatchId];
//            if (!StockTransactions::logStockTransaction($request->product_id, $request->store_id, 'IN', $request->quantity, 'Purchase', $request->created_by, true, $details)) {
//                $result = ['status' => 104, 'message' => 'Transaction log failed', 'data' => $purchase];
//                DB::rollBack();
//                return $this->sendResponse($result, 'Purchase registered successfully');
//
//            }

            $date = Carbon::now();
            $parsedDate = Carbon::parse($date);

            $stockSession = DB::table('stock_sessions')->where('store_id', $request->store_id)->whereNot('status', 'VERIFIED')->first();

            $movementDetails = [
                'product_id' => $request->product_id,
                'from_store_id' => 1,
                'to_store_id' => $request->store_id,
                'quantity' => $request->quantity,
                'activity' => 'New Purchase',
                'movement_date' => $parsedDate,
                'created_by' => $request->created_by,
                'updated_by' => $request->created_by,
                'description' => 'New Purchase',
                'stock_session_id' => $stockSession ? $stockSession->id : 0,
            ];

            if (StockMovement::saveMovement($movementDetails,true,'New purchase','Addition')) {
                $purchaseDetails = [
                    'store_id' => $request->store_id,
                    'product_id' => $request->product_id,
                    'last_purchase_price' => $request->purchase_price,
                    'last_purchase_date' => $request->purchase_date,
                    'created_by' => $request->created_by,
                    'updated_by' => $request->updated_by,
                ];
                if(PurchasePriceList::updatePurchasePrice($purchaseDetails)){
                    DB::commit();
                }

            } else {
                $result = ['status' => 104, 'message' => 'Purchase failed', 'data' => $purchase];
                DB::rollBack();
                return $this->sendResponse($result, 'Purchase registered successfully');

            }

            $result = ['status' => 100, 'message' => 'Purchase registered successfully', 'data' => $purchase];

        } else {
            DB::rollBack();
            $result = ['status' => 103, 'message' => 'Purchase registration failed', 'data' => null];
        }
        return $this->sendResponse($result, 'Purchase registered successfully');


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
     * @return JsonResponse
     */
    public function update(Request $request, $id): JsonResponse
    {
        //        get purchase batch id
        $purchaseBatchId = Purchases::generateBatchId($request->product_id);
        //register purchase
        $purchase = Purchases::find($id);

//        prepare details into a variable
        $details = $request->all();

        $purchase->fill($details);
        if ($purchase->save()) {
//            update current stock using stock transaction model
//            prepare details for current stock into a variable
            $result = ['status' => 100, 'message' => 'Purchase registered successfully', 'data' => $purchase];
        } else {
            $result = ['status' => 103, 'message' => 'Purchase registration failed', 'data' => null];
        }
        return $this->sendResponse($result, 'Purchase registered successfully');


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

//    get product purchases per store id
    public function storePurchases($id): JsonResponse
    {
//        $purchases = Purchases::where('store_id', $id)->get();

        $purchases = DB::table('purchases')->join('products', 'purchases.product_id', '=', 'products.id')
//            join categories table
            ->join('product_categories as categories', 'products.category_id', '=', 'categories.id')
            ->join('vendors', 'purchases.vendor_id', '=', 'vendors.id')
            ->join('service_centers as stores', 'purchases.store_id', '=', 'stores.id')->join('users', 'purchases.created_by', '=', 'users.id')->select('purchases.*', 'categories.name as category_name', 'products.name as product_name', 'vendors.name as vendor_name', 'stores.name as store_name', DB::raw('CONCAT(users.first_name," ",users.last_name) as created_by'))->where('purchases.store_id', $id)->get();
        if ($purchases) {
            $result = ['status' => 100, 'message' => 'Purchases retrieved successfully', 'purchases' => $purchases];
        } else {
            $result = ['status' => 103, 'message' => 'Purchases retrieval failed', 'data' => null];
        }
        return $this->sendResponse($result, 'Purchases retrieved successfully');
    }
}
