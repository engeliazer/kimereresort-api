<?php

namespace App\Http\Controllers\sales;

use App\Http\Controllers\common\BaseController;
use App\Models\common\Approval;
use App\Models\sales\Sales;
use App\Models\stock\StockSession;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;

class SalesController extends BaseController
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

//    get sales summary between two dates for a store
    public function salesSummary($store_id, $from_date, $to_date): JsonResponse
    {
//        get sales summary using vw_sales_summary table

//        $sales = DB::table('vw_sales_summary as vss')
//            ->where('vss.store_id', $store_id)
//            ->whereExists(function ($query) use ($from_date, $to_date) {
//                $query->select(DB::raw(1))
//                    ->from('stock_sessions as ss')
//                    ->whereColumn('ss.id', 'vss.stock_session_id')
//                    ->whereBetween(DB::raw('DATE(ss.stock_date)'), [$from_date, $to_date]);
//            })
//            ->get();

        $sales = DB::table('sale_details as sd')
            ->select(
                'sd.product_id',
                'p.name as product_name',
                'p.category_id',
                'c.name as category_name',
                DB::raw('SUM(sd.quantity) as total_quantity'),
                DB::raw('SUM(sd.subtotal) as total_amount'),
                DB::raw('SUM(sd.quantity * (sd.unit_price - p.current_purchase_price)) as total_profit'),
                's.created_at',
                's.store_id',
                'sc.name as store_name',
                DB::raw("CONCAT(u.first_name, ' ', u.last_name) as sold_by"),
                's.stock_session_id',
                'sc.subscriber_id'
            )
            ->join('sales as s', 'sd.sale_id', '=', 's.id')
            ->join('service_centers as sc', 's.store_id', '=', 'sc.id')
            ->join('products as p', 'sd.product_id', '=', 'p.id')
            ->join('product_categories as c', 'p.category_id', '=', 'c.id')
            ->join('users as u', 'sd.created_by', '=', 'u.id')
            ->where('s.store_id', $store_id)
            ->whereExists(function ($query) use ($from_date, $to_date) {
                $query->select(DB::raw(1))
                    ->from('stock_sessions as ss')
                    ->whereColumn('ss.id', 's.stock_session_id')
                    ->whereBetween(DB::raw('DATE(ss.stock_date)'), [$from_date, $to_date]);
            })
//            ->where('sd.created_at', '>=', $from_date)
//            ->where('sd.created_at', '<=', $to_date)
            ->groupBy(
                'sd.product_id',
                'p.name',
                'p.category_id',
                'c.name',
                's.created_at',
                's.store_id',
                'u.first_name',
                'u.last_name',
                'sc.name',
                's.stock_session_id',
                'sc.subscriber_id'
            )
            ->orderBy('s.created_at')
            ->get();

//        create title as store sales summary between two from_date and to_date
        $title = 'Store Sales Summary Between ' . $from_date . ' and ' . $to_date;
        if ($sales) {
            $result = ['status' => 101, 'message' => 'Sales Retrieved Successfully', 'sales' => $sales, 'title' => $title];
            return $this->sendResponse($result, 'Sales Retrieved Successfully', 201);
        }
        $result = ['status' => 103, 'message' => 'Error Retrieving Sales',];
        return $this->sendResponse($result, 'Error Retrieving Sales', 201);
    }

//    approve sale cancellation
    public function approveSaleCancellation(Request $request): JsonResponse
    {
        $sale_id = $request->sale_id;
        $prevSale = DB::table('deleted_sales')->where('id', $sale_id)->first();
        $saleModel = DB::table('deleted_sales')->where('id', $sale_id);

//        save approval using approval model
        $approval = new Approval();

        $approvalDetails = [
            'store_id' => $prevSale->store_id,
            'process_name' => 'SALE CANCELLATION',
            'process_id' => $sale_id,
            'description' => $request->description,
            'previous_status' => $prevSale->status,
            'status' => $request->status,
            'created_by' => $request->updated_by,
            'updated_by' => $request->updated_by
        ];

        if ($approval->fill($approvalDetails)->save()) {
//            $saleModel->status = $request->status;
//            $saleModel->updated_by = $request->updated_by;

            $updates = [
                'status' => $request->status,
                'updated_by' => $request->updated_by
            ];

            if ($saleModel->update($updates)) {

                if ($request->status == 'APPROVED') {
                    // Get order_id from deleted_sales
                    $order_id = $prevSale->order_id;
                    $reason = $request->description ?? 'Order cancellation approved';
                    $cancelled_by = $request->updated_by;

                    try {
                        // Call the stored procedure sp_cancel_order
                        DB::statement('CALL sp_cancel_order(?, ?, ?, @p_result_status, @p_result_message)', [
                            $order_id,
                            $cancelled_by,
                            $reason
                        ]);
                        
                        // Retrieve the OUT parameters
                        $result = DB::select('SELECT @p_result_status as status, @p_result_message as message');
                        $p_status = $result[0]->status;
                        $p_message = $result[0]->message;

                        if ($p_status == 100) {
                            $result = ['status' => 100, 'message' => $p_message];
                        return $this->sendResponse($result, 'Sale Cancellation Approved Successfully', 201);
                        } else {
                            $result = ['status' => $p_status, 'message' => $p_message];
                            return $this->sendResponse($result, 'Sale Cancellation Failed', 201);
                        }
                    } catch (\Exception $ex) {
                        $result = ['status' => 0, 'message' => 'Error: ' . $ex->getMessage()];
                        return $this->sendResponse($result, 'Error Approving Sale Cancellation', 201);
                    }


                }else if($request->status == 'REJECTED'){
                    $result = ['status' => 100, 'message' => 'Sale Cancellation Rejected',];
                    return $this->sendResponse($result, 'Sale Cancellation Rejected', 201);

                }
            }

        } else {
            $result = ['status' => 102, 'message' => 'Error Approving Sale Cancellation',];
            return $this->sendResponse($result, 'Error Approving Sale Cancellation', 201);
        }

        $result = ['status' => 102, 'message' => 'Error Approving Sale Cancellation',];
        return $this->sendResponse($result, 'Error Approving Sale Cancellation', 100);
    }

//    get cancellable sales per storeId
    public function cancellableSales($store_id): JsonResponse
    {
        $stockSessionId = StockSession::getActiveStockSession($store_id);
        $sales = DB::table('vw_cancellable_sales as cs')
            ->where('cs.stock_session_id', $stockSessionId)
            ->get();


        if ($sales) {
            $result = ['status' => 101, 'message' => 'Cancellable Sales Retrieved Successfully', 'sales' => $sales];
            return $this->sendResponse($result, 'Cancellable Sales Retrieved Successfully', 201);
        }
        $result = ['status' => 103, 'message' => 'Error Retrieving Cancellable Sales',];
        return $this->sendResponse($result, 'Error Retrieving Cancellable Sales', 201);
    }
    public function pendingCancellations($store_id): JsonResponse
    {
        $stockSessionId = StockSession::getActiveStockSession($store_id);
        $sales = DB::table('vw_pending_sale_cancellations as cs')
            ->where('cs.stock_session_id', $stockSessionId)
            ->get();


        if ($sales) {
            $result = ['status' => 101, 'message' => 'Cancellable Sales Retrieved Successfully', 'sales' => $sales];
            return $this->sendResponse($result, 'Cancellable Sales Retrieved Successfully', 201);
        }
        $result = ['status' => 103, 'message' => 'Error Retrieving Cancellable Sales',];
        return $this->sendResponse($result, 'Error Retrieving Cancellable Sales', 201);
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

//    request sale cancellation
    public function requestSaleCancellation(Request $request): JsonResponse
    {
        $sale_id = $request->sale_id;
        $reason = $request->description;
        $status = 'PENDING';
        $cancelled_by = $request->cancelled_by;

        DB::beginTransaction();

//        check if sale exists
        $sale = DB::table('sales')->where('id', $sale_id)->first();
        if ($sale) {
            $order_id = $sale->order_id;
//            check if sale is already cancelled by checking id in deleted_sales table
            $deleted_sale = DB::table('deleted_sales')->where('id', $sale_id)->first();
            if ($deleted_sale) {
                DB::rollBack();
                $result = ['status' => 102, 'message' => 'Sale Already Cancelled',];
                return $this->sendResponse($result, 'Sale Already Cancelled', 201);
            } else {
//                insert into deleted_sale_details select * from sale_details where sale_id = $sale_id
                DB::table('deleted_sale_details')->insertUsing(
                    ['id', 'sale_id', 'product_id', 'store_id', 'description', 'quantity', 'unit_price', 'subtotal', 'created_by', 'updated_by', 'created_at', 'updated_at', 'stock_session_id','purchase_price'],
                    DB::table('sale_details')->where('sale_id', $sale_id)
                );

//                insert into deleted_sales select * from sales where id = $sale_id
                DB::table('deleted_sales')->insertUsing(
                    ['id', 'order_id', 'store_id', 'total_amount', 'created_by', 'updated_by', 'created_at', 'updated_at', 'payment_status', 'stock_session_id'],
                    DB::table('sales')->where('id', $sale_id)
                );
//                update deleted_sales set reason = $reason, status = $status, cancelled_by = $cancelled_by, cancelled_at = now() where id = $sale_id
                DB::table('deleted_sales')->where('id', $sale_id)->update(['reason' => $reason, 'status' => $status, 'cancelled_by' => $cancelled_by, 'cancelled_at' => now()]);

//                insert into deleted orders select * from orders where order_id = $order_id
                DB::table('deleted_orders')->insertUsing(
                    ['id', 'customer_id', 'store_id', 'order_number', 'status', 'order_date', 'total_amount', 'created_by', 'updated_by', 'created_at', 'updated_at', 'lease_id', 'PAYMENT_MODE', 'related_order_id', 'stock_session_id', 'bill_type'],
                    DB::table('orders')->where('id', $order_id)
                );

//                insert into deleted_order_details select * from order_details where order_id = $order_id
                DB::table('deleted_order_details')->insertUsing(
                    ['id', 'order_id', 'product_id', 'description', 'quantity', 'unit_price', 'subtotal', 'status', 'created_by', 'updated_by', 'created_at', 'updated_at', 'discount_rate','purchase_price'],
                    DB::table('order_details')->where('order_id', $order_id)
                );

                DB::commit();
                $result = ['status' => 100, 'message' => 'Sale Cancellation Requested Successfully',];
                return $this->sendResponse($result, 'Sale Cancellation Requested Successfully', 201);
            }
        } else {
            DB::rollBack();
            $result = ['status' => 102, 'message' => 'Sale Not Found for ID '.$request->sale_id,];
            return $this->sendResponse($result, 'Sale Not Found', 201);
        }
    }

    /**
     * Update the specified resource in storage.
     *
     * @param Request $request
     * @param int $id
     * @return Response
     */
    public function update(Request $request, $id)
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param Request $request
     * @return Response
     */
    public function store(Request $request)
    {
        //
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
     * Remove the specified resource from storage.
     *
     * @param int $id
     * @return Response
     */
    public function destroy($id)
    {
        //
    }
}
