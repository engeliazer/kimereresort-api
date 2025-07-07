<?php

namespace App\Http\Controllers\lease;

use App\Http\Controllers\common\BaseController;
use App\Http\Controllers\Controller;
use App\Models\rooms\ContractualBookingNotice;
use App\Models\rooms\ContractualBookingNoticeDetails;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ContractualBookingNoticeController extends BaseController
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        //
    }

    public function storeIndex($storeId): JsonResponse
    {
        //get subscriber
        $subscriber = DB::table('service_centers')->where('id', '=', $storeId)->first();
        $contractualBookingNotices = DB::table('contractual_booking_notices')
            ->join('contractual_accommodations as contracts', 'contracts.id', '=', 'contractual_booking_notices.contract_id')
            ->join('companies', 'companies.id', '=', 'contracts.company_id')
            ->join('service_centers', 'service_centers.id', '=', 'contracts.store_id')
            ->where('service_centers.subscriber_id', '=', $subscriber->subscriber_id)
            ->select('contractual_booking_notices.*', 'companies.name as company')
            ->get();

        $result = ['notices' => $contractualBookingNotices, 'message' => 'Contractual Booking Notices retrieved successfully', 'statusCode' => 100];
        return $this->sendResponse($result, 'Contractual Booking Notices retrieved successfully', 100);
    }

    public function noticeDetails($id): JsonResponse
    {
        //get subscriber
        $contractualBookingNotices = DB::table('contractual_booking_notices')
            ->join('contractual_accommodations as contracts', 'contracts.id', '=', 'contractual_booking_notices.contract_id')
            ->join('companies', 'companies.id', '=', 'contracts.company_id')
            ->join('service_centers', 'service_centers.id', '=', 'contracts.store_id')
            ->join('users', 'users.id', '=', 'contractual_booking_notices.created_by')
            ->where('contractual_booking_notices.id', '=', $id)
            ->select('contractual_booking_notices.*', 'companies.name as company',DB::raw('CONCAT(users.first_name," ",users.last_name) as requested_by'))
            ->first();

//        get notice details
        $noticeDetails = DB::table('contractual_booking_notice_details')
            ->join('customers', 'customers.id', '=', 'contractual_booking_notice_details.customer_id')
            ->where('contractual_booking_notice_details.notice_id', '=', $id)
            ->select('contractual_booking_notice_details.*', 'customers.name as customer_name')
            ->get();

        $result = ['notices' => $contractualBookingNotices,'details' => $noticeDetails, 'message' => 'Contractual Booking Notices retrieved successfully', 'statusCode' => 100];
        return $this->sendResponse($result, 'Contractual Booking Notices retrieved successfully', 100);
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
        //Create Contractual Booking Notice using contractual booking notice model

        DB::beginTransaction();
        $model = new ContractualBookingNotice();

        $reference = ContractualBookingNotice::createReferenceNo($request->contract_id);

        $details = [
            'contract_id' => $request->contract_id,
            'reference_no' => $reference,
            'description' => $request->description,
            'notice_date' => $request->notice_date,
            'max_days' => $request->max_days,
            'start_date' => $request->notice_start_date,
            'end_date' => $request->notice_end_date,
            'status' => 'PENDING',
            'created_by' => $request->created_by,
            'updated_by' => $request->updated_by
        ];
        $customers = $request->customers;


        $model->fill($details);
        if ($model->save()) {

            foreach ($request->customers as $customer) {
                $customerDetails = [
                    'notice_id' => $model->id, //This is the id of the created 'ContractualBookingNotice' model
                    'customer_id' => $customer['id'],
                    'start_date' => $customer['startDate'],
                    'end_date' => $customer['endDate'],
                    'days' => $customer['days'],
                    'rate' => $customer['rate'],
                    'amount' => $customer['amount'],
                    'status' => 'ACTIVE',
                    'created_by' => $request->created_by,
                    'updated_by' => $request->updated_by
                ];
                $modelDetails = new ContractualBookingNoticeDetails();
                $modelDetails->fill($customerDetails);
                if (!$modelDetails->save()) {
                    DB::rollBack();
                    return $this->sendResponse($model, 'Contractual Booking Notice creation failed', 400);
                }
            }

            DB::commit();
            $result = ['contractualBookingNotice' => $model, 'contractualBookingNoticeDetails' => $modelDetails, 'status' => 101, 'message' => 'Contractual Booking Notice created successfully'];
            return $this->sendResponse($result, 'Contractual Booking Notice created successfully', 201);

        } else {
            DB::rollBack();
            return $this->sendResponse($model, 'Contractual Booking Notice creation failed', 400);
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
        //Update Contractual Booking Notice using contractual booking notice model
        $model = ContractualBookingNotice::find($id);

        $details = $request->all();
//        unset created by, and id
        unset($details['created_by']);
        unset($details['id']);

        $model->fill($details);
        if ($model->save()) {
            $result = ['contractualBookingNotice' => $model, 'status' => 101, 'message' => 'Contractual Booking Notice updated successfully'];
            return $this->sendResponse($result, 'Contractual Booking Notice updated successfully', 201);
        } else {
            return $this->sendResponse($model, 'Contractual Booking Notice update failed', 400);
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        //
    }
}
