<?php

namespace App\Http\Controllers\utilities;

use App\Http\Controllers\common\BaseController;
use App\Models\cashflow\CashFlow;
use App\Models\common\Approval;
use App\Models\stock\StockSession;
use App\Models\utilities\Utilities;
use App\Models\utilities\UtilityDetails;
use App\Models\utilities\UtilityTypes;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class UtilitiesController extends BaseController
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

    public function indexPerStore($id): JsonResponse
    {
//        Get subscriber id
        $subscriber_id = DB::table('service_centers')->where('id', '=', $id)->value('subscriber_id');

        $utilities = Utilities::join('utility_types', 'utilities.utility_id', '=', 'utility_types.id')
            ->join('service_centers as stores', 'utility_types.store_id', '=', 'stores.id')
            ->join('vendors', 'utilities.vendor_id', '=', 'vendors.id', 'left')
            ->where('stores.subscriber_id', '=', $subscriber_id)
            ->where(function ($query) {
                $query->where('utilities.status', '=', 'APPROVED')
                    ->orWhereNull('utilities.status');
            })
            ->select('utilities.*', 'utility_types.name as utility_type_name','vendors.name as vendor_name')
            ->get();

        return $this->sendResponse($utilities, 'Utilities retrieved successfully.', 100);
    }

    public function pendingPerStore($id, $status): JsonResponse
    {
//        Get subscriber id
        $subscriber_id = DB::table('service_centers')->where('id', '=', $id)->value('subscriber_id');
        $utilities = [];
        if ($status == 'ALL') {

            $utilities = Utilities::join('utility_types', 'utilities.utility_id', '=', 'utility_types.id')
                ->join('service_centers as stores', 'utility_types.store_id', '=', 'stores.id')
                ->join('vendors', 'utilities.vendor_id', '=', 'vendors.id', 'left')
                ->where('stores.subscriber_id', '=', $subscriber_id)
                ->whereIn('utilities.status', ['PENDING', 'VERIFIED'])
                ->select('utilities.*', 'utility_types.name as utility_type_name','vendors.name as vendor_name')
                ->get();
        } else if ($status == 'PENDING') {
            $utilities = Utilities::join('utility_types', 'utilities.utility_id', '=', 'utility_types.id')
                ->join('service_centers as stores', 'utility_types.store_id', '=', 'stores.id')
                ->join('vendors', 'utilities.vendor_id', '=', 'vendors.id', 'left')
                ->where('stores.subscriber_id', '=', $subscriber_id)
                ->whereIn('utilities.status', ['PENDING'])
                ->select('utilities.*', 'utility_types.name as utility_type_name','vendors.name as vendor_name')
                ->get();
        } else if ($status == 'VERIFIED') {
            $utilities = Utilities::join('utility_types', 'utilities.utility_id', '=', 'utility_types.id')
                ->join('service_centers as stores', 'utility_types.store_id', '=', 'stores.id')
                ->join('vendors', 'utilities.vendor_id', '=', 'vendors.id', 'left')
                ->where('stores.subscriber_id', '=', $subscriber_id)
                ->where('utilities.status', '=', 'VERIFIED')
                ->select('utilities.*', 'utility_types.name as utility_type_name','vendors.name as vendor_name')
                ->get();
        }

        return $this->sendResponse($utilities, 'Utilities retrieved successfully.', 100);
    }

//    get store utilities between dates
    public function storeUtilitiesBetweenDates($id, $from_date, $to_date): JsonResponse
    {
        // Get utilities joined with utility types where type store_id = $id
        $utilities = Utilities::join('utility_types', 'utilities.utility_id', '=', 'utility_types.id')
            ->join('vendors', 'utilities.vendor_id', '=', 'vendors.id', 'left')
             ->where('utilities.status', '=', 'APPROVED')
            ->whereBetween(DB::raw('COALESCE(utilities.from_date, DATE(utilities.created_at))'), [$from_date, $to_date])
            ->select('utilities.*', 'utility_types.name as utility_type_name', 'vendors.name as vendor_name')
            ->get();

        return $this->sendResponse($utilities, 'Utilities retrieved successfully.', 100);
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
        //Store utilities using the utility type
        $utility = new Utilities();

//        fill model with request data
        $data = $request->all();

//        get stock session id

        $sessionId = StockSession::getActiveStockSession($request->store_id);



        try {
            // Get the Base64 string from the request
            $base64File = $request->input('file');

            // Check if the string has the 'data:application/pdf;base64,' prefix and remove it
            if (preg_match('/^data:application\/pdf;base64,/', $base64File)) {
                $base64File = substr($base64File, strpos($base64File, ',') + 1);
            }

            // Decode the Base64 string into binary data
            $fileData = base64_decode($base64File);

            // Generate a unique file name with .pdf extension
            $fileName = uniqid() . '.pdf';

            // Define the path where the file should be saved in the public directory
            $filePath = 'uploads/expenses/' . $fileName;

            // Save the file using Laravel's Storage facade
            Storage::disk('public')->put($filePath, $fileData);

            // Optionally, you can save $filePath to the database or return it in the response

        } catch (Exception $ex) {
            $result = ['status' => 101, 'message' => $ex->getMessage()];
            return $this->sendResponse($result, 'Utility created successfully.', 100);

        }

        $data['stock_session_id'] = $sessionId;
        $data['attachment'] = $filePath;
        $utility->fill($data);

//        save model to database
        if ($utility->save()) {


//            if utility is recurring, get number of days between from_date and to_date
            $days = 1;
            $daily_amount = $request->amount / $days;

//            get utility type
            $utility_type = UtilityTypes::find($request->utility_id);

            if ($utility_type->recurring == 1) {
                $from_date = strtotime($utility->from_date);
                $to_date = strtotime($utility->to_date);
                $diff = $to_date - $from_date;
                $days = floor($diff / (60 * 60 * 24));
                $days = $days + 1;

                $daily_amount = $request->amount / $days;
            }

//            loop through the number of days and create a utility details for each day

            for ($i = 0; $i < $days; $i++) {
                $utility_details = new UtilityDetails();
                $utility_details->utility_id = $utility->id;
                $utility_details->expense_date = date('Y-m-d', strtotime($utility->from_date . ' + ' . $i . ' days'));
                $utility_details->amount = $daily_amount;
                $utility_details->created_by = $utility->created_by;
                $utility_details->save();
            }

//            try {

//            store cash flow record
//                current date in yyyy-mm-dd format for cash flow date
//                $cashFlowDate = date('Y-m-d');
//                $cashFlow = new CashFlow();
//                $details = ['category_id' => 3, 'description' => 'Utility payment of ' . $request->amount . ' for ' . $request->utility_name . ' at ' . $request->store_name, 'date' => $cashFlowDate, 'source' => 'Utility', 'reference' => $utility->id, 'status' => 'ACTIVE', 'amount' => $request->amount, 'created_by' => $request->created_by, 'store_id' => $utility_type->store_id];
//                $cashFlow->fill($details)->save();
//            } catch (Exception $ex) {
////                return $this->sendError($ex->getMessage(), 'Utility creation failed.', 103);
//                $result = ['status' => 101, 'message' => $ex->getMessage()];
//                return $this->sendResponse($result, 'Utility created successfully.', 100);
//            }


            return $this->sendResponse($utility, 'Utility created successfully.', 100);
        }

        return $this->sendError($utility->errors(), 'Utility creation failed.', 103);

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
        //Update utilities using the utility type
        $utility = Utilities::find($id);

//        fill model with request data except store_id, created_by, updated_by
        $utility->fill($request->except(['store_id', 'created_by', 'updated_by']));

//        save model to database
        if ($utility->save()) {
            return $this->sendResponse($utility, 'Utility updated successfully.', 100);
        }

        return $this->sendError($utility->errors(), 'Utility update failed.', 103);

    }

    public function approveUtility(Request $request): JsonResponse
    {
        $id = $request->id;
        //Update utilities using the utility type
        $prev = Utilities::find($id);
        $utility = Utilities::find($id);

        $updates = [
            'status' => $request->status,
            'updated_by' => $request->updated_by
        ];

//        fill model with request data except store_id, created_by, updated_by
        $utility->fill($updates);

        DB::beginTransaction();
//        save model to database
        if ($utility->save()) {

            $approvalDetails = [
                'store_id' => $prev->store_id,
                'process_name' => 'OFFICE EXPENSES',
                'process_id' => $id,
                'description' => $request->description,
                'previous_status' => $prev->status,
                'status' => $request->status,
                'created_by' => $request->updated_by,
                'updated_by' => $request->updated_by
            ];

            $approval = new Approval();
            if ($approval->fill($approvalDetails)->save()) {
                DB::commit();
                $result = ['status' => 100, 'message' => 'Utility updated successfully.', 'data' => $utility];
                return $this->sendResponse($result, 'Utility updated successfully.', 100);
            } else {
                DB::rollBack();
                $result = ['status' => 103, 'message' => 'Approval record creation failed.', 'data' => $utility];
                return $this->sendResponse($result, 'Approval record creation failed.', 101);
            }
        }

        DB::rollBack();
        $result = ['status' => 103, 'message' => 'Utility update failed.', 'data' => $utility];
        return $this->sendError($result, 'Utility update failed.', 103);

    }

    /**
     * Remove the specified resource from storage.
     *
     * @param int $id
     * @return JsonResponse
     */
    public function destroy($id): JsonResponse
    {
//        Delete utilities using the utility type
        $utility = Utilities::find($id);

        if ($utility->delete()) {
            return $this->sendResponse($utility, 'Utility deleted successfully.', 100);
        }

        return $this->sendError($utility->errors(), 'Utility deletion failed.', 103);
    }
}
