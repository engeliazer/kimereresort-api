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

        $purchaseRequest = DB::table('purchase_requests')->where('id', '=', $request->process_id)->first();
        if ($purchaseRequest) {
            $details = [
                'store_id' => $request->store_id,
                'process_name' => 'PURCHASE REQUEST',
                'process_id' => $request->process_id,
                'description' => $request->description,
                'previous_status' => $purchaseRequest->status,
                'status' => $request->status,
                'decision' => $request->decision,
                'created_by' => $request->created_by,
                'updated_by' => $request->updated_by,
            ];
            if (Approval::saveApproval($details,'PURCHASE REQUEST')) {
                if ($request->status == 'EDITED' && $request->action == 'edit') {
                    $purchaseRequestDetail = PurchaseRequestDetail::find($request->id);
                    $updates = [
                        'quantity' => $request->quantity,
                        'amount' => $request->amount,
                        'updated_by' => $request->updated_by,
                    ];
                    $purchaseRequestDetail->update($updates);

//                   update purchase request total amount
                    $totalAmount = DB::table('purchase_request_details')->where('request_id', '=', $request->process_id)->sum('amount');
                    $purchaseRequest = PurchaseRequest::find($request->process_id);
                    $purchaseRequest->total_amount = $totalAmount;
                    $purchaseRequest->update();
                }else if ($request->status == 'EDITED' && $request->action == 'delete') {
                    $purchaseRequestDetail = PurchaseRequestDetail::find($request->id);
                    $purchaseRequestDetail->delete();

//                   update purchase request total amount
                    $totalAmount = DB::table('purchase_request_details')->where('request_id', '=', $request->process_id)->sum('amount');
                    $purchaseRequest = PurchaseRequest::find($request->process_id);
                    $purchaseRequest->total_amount = $totalAmount;
                    $purchaseRequest->update();
                }
                return $this->sendResponse(['status' => 100, 'message' => 'Request approval Successfully'], 'Request approval Successfully', 100);
            }
        }

        return $this->sendResponse([], 'Request approval failed', 100);


    }

    public function additionalPurchaseProductItem(Request $request): JsonResponse
    {

        $purchaseRequest = DB::table('purchase_requests')->where('id', '=', $request->process_id)->first();
        if ($purchaseRequest) {
            $details = [
                'store_id' => $request->store_id,
                'process_name' => 'PURCHASE REQUEST',
                'process_id' => $request->process_id,
                'description' => 'Added '.$request->description,
                'previous_status' => $purchaseRequest->status,
                'status' => $request->status,
                'decision' => $request->decision,
                'created_by' => $request->created_by,
                'updated_by' => $request->updated_by,
            ];
            if (Approval::saveApproval($details,'PURCHASE REQUEST')) {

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
