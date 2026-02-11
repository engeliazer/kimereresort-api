<?php

namespace App\Http\Controllers\purchase;

use App\Http\Controllers\common\BaseController;
use App\Models\common\Approval;
use App\Models\purchase\ProductPurchase;
use App\Models\purchase\ProductPurchaseDetail;
use App\Models\purchase\PurchaseRequest;
use App\Models\sales\OrderDetails;
use App\Models\sales\Orders;
use App\Models\stock\StockMovement;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ProductPurchaseController extends BaseController
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        //
    }

    public function storeProductPurchases(string $id): JsonResponse
    {
        $productPurchases = DB::table('vw_product_purchases')
            ->where('store_id', $id)
            ->whereNot('status', 'APPROVED')
            ->orderBy('id', 'desc')->get();

        if ($productPurchases->count() > 0) {
            return $this->sendResponse(['purchases' => $productPurchases, 'status' => 100], 200);
        } else {
            return $this->sendError('No Product Purchases found', 404);
        }
    }

    public function initiatedProductPurchases(string $id): JsonResponse
    {
        $productPurchases = ProductPurchase::where('store_id', $id)->where('status', 'INITIATED')->orderBy('id', 'desc')->get();

        if ($productPurchases->count() > 0) {
            return $this->sendResponse(['purchases' => $productPurchases, 'status' => 100], 200);
        } else {
            return $this->sendError('No Product Purchases found', 404);
        }
    }

    public function verifiedProductPurchases(string $id): JsonResponse
    {
        $productPurchases = ProductPurchase::join('users', 'product_purchases.created_by', '=', 'users.id')->select('product_purchases.*', DB::raw('CONCAT(users.first_name," ", users.last_name) as created_by'))->
        where('product_purchases.store_id', $id)->where('product_purchases.status', 'VERIFIED')->orderBy('product_purchases.id', 'desc')->get();

        if ($productPurchases->count() > 0) {
            return $this->sendResponse(['purchases' => $productPurchases, 'status' => 100], 200);
        } else {
            return $this->sendError('No Product Purchases found', 404);
        }
    }

    public function completedProductPurchases(string $id): JsonResponse
    {
        $productPurchases = ProductPurchase::join('users', 'product_purchases.created_by', '=', 'users.id')
            ->select('product_purchases.*', DB::raw('CONCAT(users.first_name," ", users.last_name) as created_by'))
            ->where('product_purchases.store_id', $id)
            ->where('product_purchases.status', 'COMPLETED')
            ->orderBy('product_purchases.id', 'desc')->get();

        if ($productPurchases->count() > 0) {
            return $this->sendResponse(['purchases' => $productPurchases, 'status' => 100], 200);
        } else {
            return $this->sendError('No Product Purchases found', 404);
        }
    }

    public function productPurchaseDetails(string $id): JsonResponse
    {
        $productPurchaseDetails = DB::table('vw_product_purchase_details')->where('product_purchase_id', '=', $id)->get();
        $productPurchaseSummary = DB::table('vw_product_purchases')->where('id', '=', $id)->first();
        $approvals = DB::table('vw_approvals')->where('process_id', '=', $id)
            ->where('process_name', 'PRODUCT PURCHASE')
            ->get();

        if ($productPurchaseSummary) {
            // Get purchase request total amount
            $purchaseRequest = DB::table('purchase_requests')
                ->where('id', '=', $productPurchaseSummary->purchase_request_id)
                ->first();
            
            $totalPurchaseRequestAmount = $purchaseRequest ? (float)$purchaseRequest->total_amount : 0.0;
            
            // Get total purchase amount (sum of all product purchases for this purchase request, excluding REJECTED and CANCELLED)
            $totalPurchaseAmount = (float)DB::table('product_purchases')
                ->where('purchase_request_id', '=', $productPurchaseSummary->purchase_request_id)
                ->whereNotIn('status', ['REJECTED', 'CANCELLED'])
                ->sum('amount');
            
            // Calculate unspent amount (difference between request total and purchases total)
            $unspentAmount = $totalPurchaseRequestAmount - $totalPurchaseAmount;
            
            // Add the additional fields to the summary object
            $productPurchaseSummary->total_purchase_request_amount = $totalPurchaseRequestAmount;
            $productPurchaseSummary->total_purchase_amount = $totalPurchaseAmount;
            $productPurchaseSummary->unspent_amount = $unspentAmount;
        }

        if ($productPurchaseDetails->count() > 0) {
            return $this->sendResponse(['details' => $productPurchaseDetails, 'summary' => $productPurchaseSummary, 'approvals' => $approvals, 'status' => 100], 200);
        } else {
            return $this->sendResponse(['status' => 103, 'message' => 'No details found'], 200);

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
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        // Create product purchase using stored procedure which handles all validations atomically
        // Validations include:
        // 1. Purchase request exists
        // 2. Store exists
        // 3. Total purchase amount doesn't exceed purchase request amount
        // 4. Purchase amount matches sum of product details (with ±1 tolerance)
        // 5. Data integrity verification after save

        try {
            // Convert products array to JSON for stored procedure
            $productsJson = json_encode($request->products);

            // Call stored procedure
            DB::select('CALL sp_create_product_purchase(?, ?, ?, ?, ?, ?, ?, ?, @p_result_status, @p_result_message, @p_product_purchase_id)', [
                $request->store_id,
                $request->purchase_request_id,
                $request->amount,
                $request->description,
                $request->purchase_date,
                $request->created_by,
                $request->updated_by ?? $request->created_by,
                $productsJson
            ]);

            // Get result from OUT parameters
            $result = DB::select('SELECT @p_result_status as status, @p_result_message as message, @p_product_purchase_id as product_purchase_id')[0];

            if ($result->status == 101) {
                return $this->sendResponse([
                    'status' => 101,
                    'message' => $result->message,
                    'id' => $result->product_purchase_id
                ], 'Product Purchase created successfully', 200);
            } else {
                return $this->sendResponse([
                    'status' => $result->status,
                    'message' => $result->message
                ], $result->message, $result->status);
            }

        } catch (\Exception $e) {
            return $this->sendResponse([
                'status' => 103,
                'message' => 'Error creating product purchase: ' . $e->getMessage()
            ], 'Product purchase creation failed', 103);
        }

    }

    /**
     * Display the specified resource.
     */
    public
    function show(string $id)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public
    function edit(string $id)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public
    function update(Request $request, string $id)
    {
        //
        DB::beginTransaction();
        $productPurchase = ProductPurchase::find($id);
        $prevPurchase = ProductPurchase::find($id);

        if (!$productPurchase) {
            DB::rollBack();
            return $this->sendResponse(['status' => 103, 'message' => 'Product purchase not found'], 'Product purchase not found', 100);
        }

        // Determine approval step metadata (level_id, is_final, next_level_id)
        // The frontend sends: level_id and approval_process_id
        $request->validate([
            'level_id'            => 'required|integer|min:1',
            'approval_process_id' => 'required|integer|exists:approval_processes,id',
        ]);

        $currentStep = DB::table('approval_steps')
            ->where('process_id', $request->approval_process_id)
            ->where('level_id', $request->level_id)
            ->where('is_active', true)
            ->first();

        if (!$currentStep) {
            DB::rollBack();
            return $this->sendResponse(
                [
                    'status'  => 103,
                    'message' => 'Approval step not found for given process and level',
                ],
                'Approval step not found for given process and level',
                400
            );
        }

        $isReturned     = strtoupper((string) $request->status) === 'RETURNED';
        $isEditedAction = strtoupper((string) $request->status) === 'EDITED';

        // Compute next_level_id:
        // - when RETURNED, next step is the *previous* level
        // - when EDITED (modification), stay at the same level
        // - otherwise, move to the next level (or null if final)
        $nextLevelId = null;
        if ($isReturned) {
            $previousStep = DB::table('approval_steps')
                ->where('process_id', $request->approval_process_id)
                ->where('is_active', true)
                ->where('level_id', '<', $currentStep->level_id)
                ->orderByDesc('level_id')
                ->first();
            $nextLevelId = $previousStep ? $previousStep->level_id : null;
        } elseif ($isEditedAction) {
            $nextLevelId = $currentStep->level_id;
        } else {
            if (!$currentStep->is_final) {
                $nextStep = DB::table('approval_steps')
                    ->where('process_id', $request->approval_process_id)
                    ->where('is_active', true)
                    ->where('level_id', '>', $currentStep->level_id)
                    ->orderBy('level_id')
                    ->first();
                $nextLevelId = $nextStep ? $nextStep->level_id : null;
            }
        }

        $updates = [
            'status' => $request->status == 'APPROVED' ? 'COMPLETED' : $request->status,
            'updated_by' => $request->updated_by
        ];

        $approvalDetails = [
            'store_id' => $prevPurchase->store_id,
            'process_name' => 'PRODUCT PURCHASE',
            'process_id' => $id,
            'description' => $request->description,
            'previous_status' => $productPurchase->status,
            'status' => $request->status == 'APPROVED' ? 'COMPLETED' : $request->status,
            'created_by' => $request->updated_by,
            'updated_by' => $request->updated_by,
            // Approval workflow tracking
            'level_id'      => $currentStep->level_id,
            'is_final'      => ($isReturned || $isEditedAction) ? false : (bool) $currentStep->is_final,
            'next_level_id' => $nextLevelId,
        ];

        $stockSessionId = DB::table('stock_sessions')
            ->whereNot('status', '=', 'VERIFIED')
            ->where('store_id', '=', $prevPurchase->store_id)
            ->first()
            ->id;


        if ($productPurchase->update($updates)) {

//            Save approval details using approval model
            $approval = new Approval();
            if ($approval->fill($approvalDetails)) {

                if ($approval->save()) {


                    if ($request->status == 'APPROVED') {
                        $completePurchaseRequest = $this->markPurchaseRequestCompleted($prevPurchase->purchase_request_id);

                        $totalAmount = ProductPurchaseDetail::where('product_purchase_id', $id)->where('product_id', 536)->sum('amount');

                        if ($totalAmount > 0) {
//                        Update stock movement
                            $date = Carbon::now();
                            $parsedDate = Carbon::parse($date);
//                        get stock session id


                            $orderNumber = Orders::createOrderNumber($prevPurchase->store_id, 1);
                            $orderSummaryDetails = [
                                'customer_id' => 1,
                                'store_id' => $prevPurchase->store_id,
                                'order_date' => $parsedDate,
                                'total_amount' => $totalAmount,
                                'created_by' => $request->updated_by,
                                'order_number' => $orderNumber,
                                'status' => 'COMPLETED',
                                'stock_session_id' => $stockSessionId,
                            ];

                            $order = new Orders();

                            if ($order->fill($orderSummaryDetails)->save()) {

                                $items = [
                                    'order_id' => $order->id,
                                    'product_id' => 536,
                                    'quantity' => 1,
                                    'unit_price' => $totalAmount,
                                    'subtotal' => $totalAmount,
                                    'created_by' => $request->updated_by,
                                    'description' => 'Refund of unspent amount IRO: ' . $prevPurchase->reference_no,
                                    'discount_rate' => 0,
                                ];
                                $orderDetails = new OrderDetails();

                                if ($orderDetails->fill($items)->save()) {

                                    $updates = ['status' => 'COMPLETED', 'updated_by' => $request->updated_by];

                                    $updateStatus = Orders::completeOrder($updates, $order->id);


                                    $stockSession = DB::table('stock_sessions')->where('store_id', $prevPurchase->store_id)->whereNot('status', 'VERIFIED')->first();

                                    $productPurchaseDetails = ProductPurchaseDetail::where('product_purchase_id', $id)->get();
                                    $date = Carbon::now();
                                    $parsedDate = Carbon::parse($date);

                                    foreach ($productPurchaseDetails as $productPurchaseDetail) {
                                        $details = [
                                            'product_id' => $productPurchaseDetail->product_id,
                                            'from_store_id' => 1,
                                            'to_store_id' => $prevPurchase->store_id,
                                            'quantity' => $productPurchaseDetail->quantity,
                                            'activity' => 'Product Purchase',
                                            'description' => 'Product Purchase',
                                            'movement_date' => $parsedDate,
                                            'created_by' => $request->updated_by,
                                            'stock_session_id' => $stockSession ? $stockSession->id : 0,
                                        ];

                                        $clearedStock = StockMovement::saveMovement($details, false, 'Purchase Completed', 'Addition');
                                        if (!$clearedStock) {
                                            DB::rollBack();
                                            return ['status' => 103, 'message' => 'Sales details not saved'];
                                        }
                                    }


                                    DB::commit();
                                    if ($updateStatus['status'] == 100) {
                                        $result = ['status' => 100, 'message' => 'Approval submitted successfully'];
                                        return $this->sendResponse($result, 'Approval submitted successfully', 100);
                                    } else {
                                        return $this->sendResponse($updateStatus, 'Order updated failed', 200);
                                    }

                                } else {
                                    DB::rollBack();
                                }
                            } else {
                                DB::rollBack();
                                return $this->sendResponse([], 'Lease committed successfully', 100);
                            }
                        } else {

                            $stockSession = DB::table('stock_sessions')->where('store_id', $prevPurchase->store_id)->whereNot('status', 'VERIFIED')->first();

                            $productPurchaseDetails = ProductPurchaseDetail::where('product_purchase_id', $id)->get();
                            $date = Carbon::now();
                            $parsedDate = Carbon::parse($date);

                            foreach ($productPurchaseDetails as $productPurchaseDetail) {
                                $details = [
                                    'product_id' => $productPurchaseDetail->product_id,
                                    'from_store_id' => 1,
                                    'to_store_id' => $prevPurchase->store_id,
                                    'quantity' => $productPurchaseDetail->quantity,
                                    'activity' => 'Product Purchase',
                                    'description' => 'Product Purchase',
                                    'movement_date' => $parsedDate,
                                    'created_by' => $request->updated_by,
                                    'stock_session_id' => $stockSession ? $stockSession->id : 0,
                                ];

                                $clearedStock = StockMovement::saveMovement($details, false, 'Purchase Completed', 'Addition');
                                if (!$clearedStock) {
                                    DB::rollBack();
                                    return ['status' => 103, 'message' => 'Sales details not saved'];
                                }
                            }
                        }

                        DB::commit();
                        return $this->sendResponse(['status' => 101, 'message' => 'Stock requisition updated successfully'], 'Stock requisition updated successfully', 101);

                    } else {
                        if ($request->status == 'REJECTED') {
//                            Delete from product_purchase_details where product_purchase_details = $id
//                            return $this->sendResponse(['status' => 101, 'message' => $id], 'Stock requisition updated successfully', 101);

                            ProductPurchaseDetail::where('product_purchase_id', $id)->delete();
                        }
                        DB::commit();
                        return $this->sendResponse(['status' => 101, 'message' => 'Stock requisition updated successfully'], 'Stock requisition updated successfully', 101);
                    }
                } else {
                    DB::rollBack();
                    return $this->sendResponse(['status' => 103, 'message' => 'Stock requisition approvals details failed'], 'Stock requisition update failed', 103);
                }
            }
            DB::rollBack();
            return $this->sendResponse(['status' => 103, 'updates' => $updates, 'message' => 'Stock requisition approval details update failed'], 'Stock requisition update failed', 103);

        } else {
            DB::rollBack();
            return $this->sendResponse(['status' => 103, 'updates' => $updates, 'message' => 'Stock requisition approval update failed'], 'Stock requisition update failed', 103);
        }
    }

    protected function markPurchaseRequestCompleted($id): bool
    {
        $purchaseRequest = PurchaseRequest::find($id);
        $updates = [
            'status' => 'COMPLETED',
            'updated_by' => auth()->user()->id
        ];

        if ($purchaseRequest->update($updates)) {
            return true;
        } else {
            return false;
        }

    }

    /**
     * Remove the specified resource from storage.
     */
    public
    function destroy(string $id)
    {
        //
    }
}
