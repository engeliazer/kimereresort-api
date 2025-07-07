<?php

namespace App\Http\Controllers\lease;

use App\Http\Controllers\common\BaseController;
use App\Models\common\Approval;
use App\Models\lease\Lease;
use App\Models\lease\LeaseStatusChangeRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class LeaseStatusChangeController extends BaseController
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

    public function requestDetails($requestId): JsonResponse
    {
        //
        // Get all lease types
        $lease = DB::table('vw_leases')
            ->where('vw_leases.id', '=', $requestId)
            ->first();

        $details = DB::table('vw_lease_status_change_requests')
            ->where('lease_id', '=', $requestId)
            ->get();

        $latest = DB::table('vw_lease_status_change_requests')
            ->where('lease_id', '=', $requestId)
            ->orderBy('id', 'desc') // Order by id in descending order
            ->first();

        $approvals = DB::table('vw_approvals')
            ->where('process_id', '=', $latest->id)
            ->where('process_name', '=', 'ROOM CHECK-IN CANCELLATION')
            ->get();

        $status = DB::table('vw_approvals')
            ->where('process_id', '=', $latest->id)
            ->where('process_name', '=', 'ROOM CHECK-IN CANCELLATION')
            ->orderBy('id', 'desc') // Order by id in descending order
            ->first(); // Get the first record, which will have the maximum id

        $result = [
            'status' => 100, 'requests' => [
                'request' => $lease,
                'request_details' => $details,
                'approvals' => $approvals,
                'status' => $status,
            ], 'message' => 'Request retrieved Successfully'
        ];

        return $this->sendResponse($result, 'Request retrieved Successfully', 100);

    }
    public function pendingLeaseCancellations($id): JsonResponse
    {
        $store = DB::table('service_centers')->where('id','=',$id)->first();
        $request = DB::table('vw_pending_lease_cancellations')
            ->where('subscriber_id', '=', $store->subscriber_id)
            ->whereNotIn('status', ['CANCELLED','APPROVED'])
            ->get();

        $result = [
            'status' => 100, 'requests' => $request, 'message' => 'Request retrieved Successfully'
        ];

        return $this->sendResponse($result, 'Request retrieved Successfully', 100);

    }
    public function approveRequest(Request $request): JsonResponse
    {

//        $purchaseRequest = DB::table('lease_status_change_requests')->where('lease_id', '=', $request->process_id)->first();
        $currentStatus = DB::table('vw_approvals')
            ->where('process_id', '=', $request->process_id)
            ->where('process_name', '=', 'ROOM CHECK-IN CANCELLATION')
            ->orderBy('id', 'desc')
            ->first();
        if ($currentStatus) {
            $details = [
                'store_id' => $request->store_id,
                'process_name' => 'ROOM CHECK-IN CANCELLATION',
                'process_id' => $request->process_id,
                'description' => $request->description,
                'previous_status' => $currentStatus->status,
                'status' => $request->status,
                'decision' => $request->decision,
                'created_by' => $request->created_by,
                'updated_by' => $request->updated_by,
            ];
            if (Approval::saveApproval($details,'CHECK IN CANCELLATION')) {
                return $this->sendResponse(['status' => 100, 'message' => 'Request approval Successfully'], 'Request approval Successfully', 100);
            }
        }

        return $this->sendResponse([], 'Request approval failed', 100);


    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request): JsonResponse
    {
        $statusRequest = [
            'lease_id' => $request->id,
            'previous_status' => $request->previous_status,
            'new_status' => $request->status,
            'description' => $request->description,
            'created_by' => $request->created_by,
            'updated_by' => $request->updated_by,
        ];

        DB::beginTransaction();

        $requestModel = new LeaseStatusChangeRequest();
        if ($requestModel->fill($statusRequest)->save()) {
            $request_id = $requestModel->id;

            $modelLease = Lease::find($request->id);

            $updates = ['status' => 'PENDING CANCELLATION', 'updated_by' => $request->created_by];

            if ($modelLease->update($updates)) {

                $details = [
                    'store_id' => $request->store_id,
                    'process_name' => 'ROOM CHECK-IN CANCELLATION',
                    'process_id' => $request_id,
                    'description' => $request->description,
                    'previous_status' => $request->previous_status,
                    'status' => 'INITIATED',
                    'decision' => 'INITIATED',
                    'created_by' => $request->created_by,
                    'updated_by' => $request->updated_by,
                ];

                if (Approval::saveApproval($details,'CHECK IN CANCELLATION')) {
                    DB::commit();
                    return $this->sendResponse(['status' => 100, 'message' => 'Request approval Successfully'], 'Request approval Successfully', 100);
                }

            } else {
                DB::rollBack();
                return $this->sendResponse(['status' => 103, 'message' => 'Lease status failed'], 'Request failed', 104);
            }


        } else {
            DB::rollBack();
            return $this->sendResponse([], 'Request failed', 104);
        }
        return $this->sendResponse([], 'Request failed', 104);

    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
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
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        //
    }
}
