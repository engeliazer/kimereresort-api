<?php

namespace App\Http\Controllers\purchase;

use App\Http\Controllers\common\BaseController;
use App\Models\common\Approval;
use App\Models\purchase\PurchaseRequest;
use App\Models\purchase\PurchaseRequestDetail;
use App\Models\services\ServiceCenter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PurchaseRequestController extends BaseController
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        //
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
        $purchaseDetails = $request->products;

        $purchaseRequest = [
            'store_id' => $request->store_id,
            'additional_amount' => $request->additionalAmount,
            'total_amount' => $request->totalAmount,
            'description' => $request->description,
            'status' => $request->status,
            'created_by' => $request->created_by,
            'updated_by' => $request->created_by,
        ];

        DB::beginTransaction();

        $requestModel = new PurchaseRequest();
        if ($requestModel->fill($purchaseRequest)->save()) {
            $request_id = $requestModel->id;
            foreach ($purchaseDetails as $detail) {
                $detailsModel = new PurchaseRequestDetail();

                $details = [
                    'request_id' => $request_id,
                    'product_id' => $detail['productId'],
                    'quantity' => $detail['quantity'],
                    'initial_quantity' => $detail['quantity'],
                    'rate' => $detail['rate'],
                    'amount' => $detail['amount'],
                    'initial_amount' => $detail['amount'],
                    'description' => $detail['label'],
                    'created_by' => $request->created_by,
                    'updated_by' => $request->created_by,
                ];

                if ($detailsModel->fill($details)->save()) {
                    DB::commit();
                } else {
                    DB::rollBack();
                    return $this->sendResponse([], 'Purchase Details failed', 104);
                }

            }
            return $this->sendResponse(['status' => 100, 'requestId' => $request_id, 'message' => 'Receipt created Successfully'], 'Movement created Successfully', 100);

        } else {
            DB::rollBack();
            return $this->sendResponse([], 'Purchase request failed', 104);
        }

    }

    public function purchaseRequestDetails($requestId): JsonResponse
    {
        //
        $request = DB::table('vw_purchase_requests')->where('id', '=', $requestId)->first();

        $details = DB::table('vw_purchase_requests_details')
            ->where('request_id', '=',$requestId)
            ->get();
        $purchase_details = DB::table('vw_purchase_requests_details')
            ->whereIn('request_id', [$requestId,0])
            ->get();

        $undistributed = DB::table('vw_undistributed_purchase_amounts')
            ->where('id', '=', $requestId)
            ->first();

        $approvals = DB::table('vw_approvals')
            ->where('process_id', '=', $requestId)
            ->where('process_name', '=', 'PURCHASE REQUEST')
            ->orderBy('id', 'desc')
            ->get();

        $result = [
            'status' => 100, 'requests' => [
                'request' => $request,
                'request_details' => $details,
                'approvals' => $approvals,
                'undistributed' => $undistributed,
                'purchase_details' => $purchase_details
            ], 'message' => 'Request retrieved Successfully'
        ];

        return $this->sendResponse($result, 'Request retrieved Successfully', 100);

    }
    public function pendingPurchaseRequests($id): JsonResponse
    {
        $store = DB::table('service_centers')->where('id','=',$id)->first();
        $request = DB::table('vw_purchase_requests')
            ->where('subscriber_id', '=', $store->subscriber_id)
            ->whereNotIn('status', ['CANCELLED','APPROVED','REJECTED'])
            ->orderBy('id', 'desc')
            ->limit(100)
            ->get();

        $result = [
            'status' => 100, 'requests' => $request, 'message' => 'Request retrieved Successfully'
        ];

        return $this->sendResponse($result, 'Request retrieved Successfully', 100);

    }
    public function approvedPurchaseRequests($id): JsonResponse
    {
        $store = DB::table('service_centers')->where('id','=',$id)->first();
        $request = DB::table('vw_purchase_requests')
            ->where('subscriber_id', '=', $store->subscriber_id)
            ->where('status','APPROVED')
            ->orderBy('id','desc')
            ->limit(10)
            ->get();

        $result = [
            'status' => 100, 'requests' => $request, 'message' => 'Request retrieved Successfully'
        ];

        return $this->sendResponse($result, 'Request retrieved Successfully', 100);

    }

    public function approveRequest(Request $request): JsonResponse
    {
        $request->validate([
            'level_id'             => 'required|integer|min:1',
            'approval_process_id'  => 'required|integer|exists:approval_processes,id',
        ]);

        $purchaseRequest = DB::table('purchase_requests')->where('id', '=', $request->process_id)->first();
        if (!$purchaseRequest) {
            return $this->sendResponse(['status' => 103, 'message' => 'Purchase request not found'], 'Purchase request not found', 400);
        }

        $currentStep = DB::table('approval_steps')
            ->where('process_id', $request->approval_process_id)
            ->where('level_id', $request->level_id)
            ->where('is_active', true)
            ->first();

        if (!$currentStep) {
            return $this->sendResponse(
                ['status' => 103, 'message' => 'Approval step not found for given process and level'],
                'Approval step not found for given process and level',
                400
            );
        }

        $isReturned = strtoupper((string) $request->status) === 'RETURNED';
        $isEditedAction = strtoupper((string) $request->status) === 'EDITED';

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
            // Edit/delete/add: stay at same level for re-review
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

        $details = [
            'store_id'       => $request->store_id,
            'process_name'   => 'PURCHASE REQUEST',
            'process_id'     => $request->process_id,
            'description'    => $request->description,
            'previous_status'=> $purchaseRequest->status,
            'status'         => $request->status,
            'decision'       => $request->decision,
            'created_by'     => $request->created_by,
            'updated_by'     => $request->updated_by,
            'level_id'       => $currentStep->level_id,
            'is_final'       => ($isReturned || $isEditedAction) ? false : (bool) $currentStep->is_final,
            'next_level_id'  => $nextLevelId,
        ];

        if (!Approval::saveApproval($details, 'PURCHASE REQUEST')) {
            return $this->sendResponse([], 'Request approval failed', 400);
        }

        if ($request->status == 'EDITED' && $request->action == 'edit') {
            $purchaseRequestDetail = PurchaseRequestDetail::find($request->id);
            if ($purchaseRequestDetail) {
                $purchaseRequestDetail->update([
                    'quantity'   => $request->quantity,
                    'amount'     => $request->amount,
                    'updated_by' => $request->updated_by,
                ]);
                $totalAmount = DB::table('purchase_request_details')->where('request_id', '=', $request->process_id)->sum('amount');
                PurchaseRequest::find($request->process_id)?->update(['total_amount' => $totalAmount]);
            }
        } elseif ($request->status == 'EDITED' && $request->action == 'delete') {
            $purchaseRequestDetail = PurchaseRequestDetail::find($request->id);
            if ($purchaseRequestDetail) {
                $purchaseRequestDetail->delete();
                $totalAmount = DB::table('purchase_request_details')->where('request_id', '=', $request->process_id)->sum('amount');
                PurchaseRequest::find($request->process_id)?->update(['total_amount' => $totalAmount]);
            }
        }

        return $this->sendResponse(['status' => 100, 'message' => 'Request approval Successfully'], 'Request approval Successfully', 100);
    }

    public function incompleteProductPurchases($id): JsonResponse
    {
        $store = DB::table('service_centers')->where('id','=',$id)->first();
        $request = DB::table('vw_incomplete_purchases')
            ->where('subscriber_id', '=', $store->subscriber_id)
            ->orderBy('id','desc')
            ->limit(10)
            ->get();

        $result = [
            'status' => 100, 'requests' => $request, 'message' => 'Request retrieved Successfully'
        ];

        return $this->sendResponse($result, 'Request retrieved Successfully', 100);

    }
    public function unPurchasedProducts($requestId): JsonResponse
    {
        // Get undistributed amounts
        $undistributed = DB::table('vw_undistributed_purchase_amounts')
            ->where('id', '=', $requestId)
            ->first();

        // Get all request details for this request
        $allRequestDetails = DB::table('vw_purchase_requests_details')
            ->where('request_id', '=', $requestId)
            ->get();

        // Filter to get only unpurchased or partially purchased items
        $unpurchasedDetails = collect($allRequestDetails)->filter(function ($detail) use ($requestId) {
            // Skip the "Unspent Amount" row (id = 0)
            if ($detail->id == 0) {
                return false;
            }

            // Calculate total purchased quantity for this product in this request
            $purchasedQuantity = DB::table('product_purchase_details as ppd')
                ->join('product_purchases as pp', 'pp.id', '=', 'ppd.product_purchase_id')
                ->where('pp.purchase_request_id', '=', $requestId)
                ->where('ppd.product_id', '=', $detail->product_id)
                ->sum('ppd.quantity');

            // Include if not purchased at all (null) or purchased quantity is less than requested
            $purchasedQuantity = $purchasedQuantity ?? 0;
            return $purchasedQuantity < $detail->quantity;
        })->map(function ($detail) use ($requestId) {
            // Calculate purchased quantity for this product
            $purchasedQuantity = DB::table('product_purchase_details as ppd')
                ->join('product_purchases as pp', 'pp.id', '=', 'ppd.product_purchase_id')
                ->where('pp.purchase_request_id', '=', $requestId)
                ->where('ppd.product_id', '=', $detail->product_id)
                ->sum('ppd.quantity');

            $purchasedQuantity = $purchasedQuantity ?? 0;
            $remainingQuantity = $detail->quantity - $purchasedQuantity;

            // Add calculated fields to the detail
            $detail->purchased_quantity = $purchasedQuantity;
            $detail->remaining_quantity = $remainingQuantity;
            
            return $detail;
        })->values();

        $result = [
            'status' => 100,
            'unpurchased' => [
                'undistributed' => $undistributed,
                'request_details' => $unpurchasedDetails
            ],
            'message' => 'Unpurchased products retrieved successfully'
        ];

        return $this->sendResponse($result, 'Unpurchased products retrieved successfully', 100);
    }
    public function unspentAmount($requestId): JsonResponse
    {
        // Get purchase request
        $purchaseRequest = DB::table('purchase_requests')
            ->where('id', '=', $requestId)
            ->first();

        if (!$purchaseRequest) {
            return $this->sendResponse(['status' => 103, 'message' => 'Purchase request not found'], 'Purchase request not found', 103);
        }

        $totalPurchaseRequestAmount = (float)$purchaseRequest->total_amount;

        // Get total purchase amount (sum of all product purchases for this purchase request, excluding REJECTED and CANCELLED)
        $totalPurchaseAmount = (float)DB::table('product_purchases')
            ->where('purchase_request_id', '=', $requestId)
            ->whereNotIn('status', ['REJECTED', 'CANCELLED'])
            ->sum('amount');

        // Calculate unspent amount
        $unspentAmount = $totalPurchaseRequestAmount - $totalPurchaseAmount;

        return $this->sendResponse([
            'status' => 100,
            'purchase_request_id' => $requestId,
            'total_purchase_request_amount' => $totalPurchaseRequestAmount,
            'total_purchase_amount' => $totalPurchaseAmount,
            'unspent_amount' => $unspentAmount
        ], 'Unspent amount retrieved successfully', 100);
    }

    public function additionalPurchaseProductItem(Request $request): JsonResponse
    {
        $request->validate([
            'level_id'             => 'required|integer|min:1',
            'approval_process_id'  => 'required|integer|exists:approval_processes,id',
        ]);

        $purchaseRequest = DB::table('purchase_requests')->where('id', '=', $request->process_id)->first();
        if (!$purchaseRequest) {
            return $this->sendResponse(['status' => 103, 'message' => 'Purchase request not found'], 'Purchase request not found', 400);
        }

        $currentStep = DB::table('approval_steps')
            ->where('process_id', $request->approval_process_id)
            ->where('level_id', $request->level_id)
            ->where('is_active', true)
            ->first();

        if (!$currentStep) {
            return $this->sendResponse(
                ['status' => 103, 'message' => 'Approval step not found for given process and level'],
                'Approval step not found for given process and level',
                400
            );
        }

        // Add item: stay at same level for re-review (same as EDITED)
        $approvalDetails = [
            'store_id'       => $request->store_id,
            'process_name'   => 'PURCHASE REQUEST',
            'process_id'     => $request->process_id,
            'description'    => 'Added ' . $request->description,
            'previous_status'=> $purchaseRequest->status,
            'status'         => $request->status,
            'decision'       => $request->decision,
            'created_by'     => $request->created_by,
            'updated_by'     => $request->updated_by,
            'level_id'       => $currentStep->level_id,
            'is_final'       => false,
            'next_level_id'  => $currentStep->level_id,
        ];

        if (Approval::saveApproval($approvalDetails, 'PURCHASE REQUEST')) {

                $model = new PurchaseRequestDetail();

                $details = [
                    'request_id' => $request->process_id,
                    'product_id' => $request->product_id,
                    'quantity' => $request->quantity,
                    'initial_quantity' => $request->quantity,
                    'rate' => $request->rate,
                    'amount' => $request->amount,
                    'initial_amount' => $request->amount,
                    'description' => $request->description,
                    'created_by' => $request->created_by,
                    'updated_by' => $request->created_by,
                ];

                if ($model->fill($details)->save()) {

//                    update purchase request total amount
                    $totalAmount = DB::table('purchase_request_details')->where('request_id', '=', $request->process_id)->sum('amount');
                    $purchaseRequest = PurchaseRequest::find($request->process_id);
                    $purchaseRequest->total_amount = $totalAmount;
                    $purchaseRequest->update();

                    DB::commit();
                } else {
                    DB::rollBack();
                    return $this->sendResponse([], 'Purchase Details failed', 104);
                }

                return $this->sendResponse(['status' => 100, 'message' => 'Request approval Successfully'], 'Request approval Successfully', 100);
        }

        return $this->sendResponse([], 'Request approval failed', 100);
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
