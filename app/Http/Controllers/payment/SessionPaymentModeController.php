<?php

namespace App\Http\Controllers\payment;

use App\Http\Controllers\common\BaseController;
use App\Models\payment\SessionPaymentMode;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SessionPaymentModeController extends BaseController
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        //
    }

    public function storeIndex($id): JsonResponse
    {

//        get current stock session id
        $stockSessionId = DB::table('stock_sessions')
            ->where('status', '=', 'UNVERIFIED')
            ->where('store_id', '=', $id)
            ->first()->id;

//        Update cash
        $cash = $this->updateCash($stockSessionId);

        // get total sales
        $totalSales = $this->getSessionSalesAmount($stockSessionId);
        // get all payment modes for a store
        $paymentModes = DB::table('session_payment_modes')
            ->join('payment_modes', 'session_payment_modes.mode_id', '=', 'payment_modes.id')
            ->where('session_id', '=', $stockSessionId)
            ->select('session_payment_modes.*', 'payment_modes.name as mode_name')
            ->get();

//        get payment mode options from table payment_modes
        $paymentModeOptions = DB::table('payment_modes')
//            ->whereNot('id', '=', 0)
            ->whereNot('id', '=', 1)
            ->get();

        $result = ['status' => 100, 'message' => 'Payment modes retrieved successfully', 'modes' => $paymentModes,'sales' => $totalSales,'mode_options' => $paymentModeOptions];
        return $this->sendResponse($result, 'Payment modes retrieved successfully', 100);
    }

    protected function getSessionSalesAmount($id)
    {
        // get sum of sale total_amounts from details for a stock session id
        return DB::table('sale_details')
            ->where('stock_session_id', '=', $id)
            ->sum('subtotal');
    }

    protected function updateCash($sessionId): bool|int
    {
        $totalSales = $this->getSessionSalesAmount($sessionId);
//        get sum of all session payment modes where mode_id is not equal to 1
        $totalPayments = DB::table('session_payment_modes')
            ->where('session_id', '=', $sessionId)
            ->where('mode_id', '!=', 1)
            ->sum('amount');

        $cash = $totalSales - $totalPayments;

//        check if there is already a cash payment mode
        $cashMode = DB::table('session_payment_modes')
            ->where('session_id', '=', $sessionId)
            ->where('mode_id', '=', 1)
            ->first();

        if($cashMode){
            return DB::table('session_payment_modes')
                ->where('session_id', '=', $sessionId)
                ->where('mode_id', '=', 1)
                ->update(['amount' => $cash]);
        }else{
            $details = [
                'session_id' => $sessionId,
                'mode_id' => 1,
                'reference_no' => 'CASH',
                'amount' => $cash,
                'created_by' => auth()->user()->id,
                'updated_by' => auth()->user()->id,
            ];
            $model = new SessionPaymentMode();
            $model->fill($details);
            return $model->save();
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
    public function store(Request $request): JsonResponse
    {
        // create a new session payment mode using session payment mode model

        $model = new SessionPaymentMode();

        $stockSessionId = DB::table('stock_sessions')
            ->where('status', '=', 'UNVERIFIED')
            ->where('store_id', '=', $request->storeId)
            ->first()->id;

//        Check if there is already a payment mode with the same mode_id and reference_no
//        $exists = DB::table('session_payment_modes')
//            ->where('mode_id', '=', $request->mode_id)
//            ->where('reference_no', '=', $request->reference_no)
//            ->exists();

//        if ($exists) {
//            $result = ['status' => 103, 'message' => 'Payment mode already exists', 'data' => $model];
//            return $this->sendResponse($result, 'Payment mode already exists', 100);
//        } 


        $details = [
            'session_id' => $stockSessionId,
            'mode_id' => $request->mode_id,
            'reference_no' => $request->reference_no,
            'amount' => $request->amount,
            'created_by' => $request->created_by,
            'updated_by' => $request->updated_by,
        ];

        $model->fill($details);
        if ($model->save()) {
            $result = ['status' => 100, 'message' => 'Payment mode added successfully', 'data' => $model];
            return $this->sendResponse($result, 'Payment mode added successfully', 100);
        } else {

            $result = ['status' => 100, 'message' => 'Payment mode not added successfully', 'data' => $model];
            return $this->sendResponse($result, 'Payment mode not added successfully', 100);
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
    public function update(Request $request, string $id): JsonResponse
    {
        // update the session payment mode using session payment mode model
        $model = SessionPaymentMode::find($id);

        $stockSessionId = DB::table('stock_sessions')
            ->where('status', '=', 'UNVERIFIED')
            ->where('store_id', '=', $request->storeId)
            ->first()->id;

//        Check if there is already a payment mode with the same mode_id and reference_no for another record
        $exists = DB::table('session_payment_modes')
            ->where('mode_id', '=', $request->mode_id)
            ->where('reference_no', '=', $request->reference_no)
            ->whereNot('id', '=', $id)
            ->exists();

        if ($exists) {
            $result = ['status' => 103, 'message' => 'Payment mode already exists', 'data' => $model];
            return $this->sendResponse($result, 'Payment mode already exists', 100);
        }

        $details = $request->all();
        $details['session_id'] = $stockSessionId;

        if ($model->update($details)) {
            $result = ['status' => 100, 'message' => 'Payment mode updated successfully', 'data' => $model];
            return $this->sendResponse($result, 'Payment mode updated successfully', 100);
        } else {

            $result = ['status' => 100, 'message' => 'Payment mode not updated successfully', 'data' => $model];
            return $this->sendResponse($result, 'Payment mode not updated successfully', 100);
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
