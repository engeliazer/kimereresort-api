<?php

namespace App\Http\Controllers\sales;

use App\Http\Controllers\common\BaseController;
use App\Models\pos\Order;
use App\Models\sales\OrderDetails;
use App\Models\sales\Orders;
use App\Models\sales\TableBilling;
use App\Models\stock\StockSession;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class TableBillingController extends BaseController
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        //
    }

    public function sessionIndex($storeId): JsonResponse
    {
        //if role is admin, get all table billings which are either PENDING or OPEN

//        get session Id using storeId
        $id = StockSession::getActiveStockSession($storeId);

            $table_billings = DB::table('vw_pending_table_billings')
                ->where('stock_session_id','=', $id)
                ->get();

        $result = ['status' => 100, 'message' => 'Table billings retrieved successfully.', 'billings' => $table_billings];
        return $this->sendResponse($result, 'Table billings retrieved successfully.', 100);
    }
    public function closedSessions($id, $roleId): JsonResponse
    {
        //if role is admin, get all table billings which are either PENDING or OPEN
        if ($roleId == 1) {
            $table_billings = TableBilling::where('stock_session_id', $id)->whereIn('status', '=', ['CANCELLED','CLOSED'])->get();
        } else {
            $table_billings = TableBilling::where('stock_session_id', $id)
                ->where('created_by', auth()->user()->id)
                ->get();
        }

        $result = ['status' => 100, 'message' => 'Table billings retrieved successfully.', 'billings' => $table_billings];
        return $this->sendResponse($result, 'Table billings retrieved successfully.', 100);
    }
    public function sessionUserIndex($storeId,$userId): JsonResponse
    {
        //if role is admin, get all table billings which are either PENDING or OPEN
        $id = StockSession::getActiveStockSession($storeId);

            $table_billings = TableBilling::where('stock_session_id', $id)
//                ->whereIn('status', ['PENDING', 'OPEN'])
                ->where('created_by', $userId)
                ->orderBy('created_at', 'desc')
                ->get();

        $result = ['status' => 100, 'message' => 'Table billings retrieved successfully.', 'billings' => $table_billings];
        return $this->sendResponse($result, 'Table billings retrieved successfully.', 100);
    }
    public function sessionUsers($storeId, $roleId): JsonResponse
    {
        //get users who have table billings in the session, join with users table to get first name and last name and total number of billings
        $id = StockSession::getActiveStockSession($storeId);

        if ($roleId == 2) {$table_billings = DB::table('vw_table_billing_user_summary')
            ->where('stock_session_id', $id)
            ->get();

        }else{
            $table_billings = DB::table('vw_table_billing_user_summary')
                ->where('stock_session_id', $id)
                ->where('created_by', auth()->user()->id)
                ->get();
        }

        $result = ['status' => 100, 'message' => 'Table billings retrieved successfully.', 'users' => $table_billings];
        return $this->sendResponse($result, 'Table billings retrieved successfully.', 100);
    }

//    Cancel order detail item
    public function cancelOrderDetailItem(Request $request): JsonResponse
    {
        $id = $request->id;

        $orders = DB::table('order_details')->where('id','=',$id)->first();
        $orderId = $orders->order_id;

        $orderDetail = OrderDetails::find($id);

        if ($orderDetail->delete()) {

//            count order items with status in (COMPLETED,PENDING,WAITING)
            $orderItemsCount = DB::table('order_details')->where('order_id','=',$orderId)->whereIn('status',['COMPLETED','PENDING','WAITING'])->count();
//            sum of total amount for order items with status in (COMPLETED,PENDING,WAITING)
            $totalAmount = DB::table('order_details')->where('order_id','=',$orderId)->whereIn('status',['COMPLETED','PENDING','WAITING'])->sum('subtotal');

//            Update total amount in table billing and orders
            $tableBilling = TableBilling::where('order_id', $orderId)->first();


            $tableBilling->bill_amount = $totalAmount;

            if ($orderItemsCount == 0){
                $tableBilling->status = 'CLOSED';
            }

            if ($tableBilling->save()){
                $order = Orders::find($orderId);

                $updates = [];
                if ($orderItemsCount == 0){
                    $order->delete();
                }else{
                    $updates = [
                        'total_amount' => $totalAmount,
                    ];
                    $order->update($updates);
                }

            }

            $result = ['status' => 100, 'message' => 'Order detail item cancelled successfully.'];
            return $this->sendResponse($result, 'Order detail item cancelled successfully.', 100);
        }

        $result = ['status' => 100, 'message' => 'Order detail item cancelled successfully.'];
        return $this->sendResponse($result, 'Order detail item cancelled successfully.', 100);
    }

//    Close table billing

    public function closeTableBilling(Request $request): JsonResponse
    {
        $id = $request->id;

        // Find the table billing instance
        $tableBilling = TableBilling::find($id);

        if (!$tableBilling) {
            $result = ['status' => 404, 'message' => 'Table billing not found.'];
            return $this->sendResponse($result, 'Table billing not found.', 404);
        }

        $tableBilling->status = 'CLOSED';

        if ($tableBilling->save()) {
            // Update order details status to completed using order_id
            $orderId = $tableBilling->order_id;

            // Retrieve all order details for the order_id
            $orderDetails = OrderDetails::where('order_id', $orderId)->get();

            // Update the status for each order detail
            foreach ($orderDetails as $detail) {
                $detail->status = 'PENDING';
                $detail->save();
            }

            $result = ['status' => 100, 'message' => 'Table billing closed successfully.'];
            return $this->sendResponse($result, 'Table billing closed successfully.', 100);
        }

        $result = ['status' => 500, 'message' => 'Failed to close table billing.'];
        return $this->sendResponse($result, 'Failed to close table billing.', 500);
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
