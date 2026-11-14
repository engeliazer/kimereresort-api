<?php

namespace App\Http\Controllers\sales;

use App\Http\Controllers\common\BaseController;
use App\Models\sales\OrderDetails;
use App\Models\sales\Orders;
use App\Models\sales\SaleDetails;
use App\Models\sales\Sales;
use App\Models\sales\TableBilling;
use App\Models\stock\StockMovement;
use App\Models\stock\StockSession;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;

class OrdersController extends BaseController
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

//    get list of orders per store id
    public function getOrdersPerStore($store_id): JsonResponse
    {
        try {
            // Call the stored procedure
            $result = DB::select('CALL run_sp_complete_order_for_missing_sales()');
        } catch (\Exception $ex) {

        }
        try {
            // Call the stored procedure
            $result = DB::select('CALL sp_stock_verification(?, @finalValue)', [
                $store_id
            ]);
            // Retrieve the OUT parameter
            $finalValueResult = DB::select('SELECT @finalValue AS finalValue');
            $finalValue = $finalValueResult[0]->finalValue;
        }catch (\Exception $ex){

        }
//get current stock session id
        $stockSessionId = StockSession::getActiveStockSession($store_id);

        $orders = Orders::where('orders.store_id', $store_id)
            ->where('orders.stock_session_id', $stockSessionId)
            // Join with customers table
            ->join('customers', 'orders.customer_id', '=', 'customers.id')
            // Join with users table
            ->join('users', 'orders.created_by', '=', 'users.id')
            // Add filter where orders.id is not in table_billing where table_billing.status is 'PENDING' or 'OPEN'
            ->whereNotExists(function($query) {
                $query->select(DB::raw(1))
                    ->from('table_billings')
                    ->whereColumn('table_billings.order_id', 'orders.id')
                    ->whereIn('table_billings.status', ['PENDING', 'OPEN']);
            })
            // Select required columns
            ->select(
                'orders.id',
                'orders.order_number',
                'orders.payment_mode',
                'orders.bill_type',
                'orders.total_amount',
                'orders.customer_id',
                'orders.status',
                'orders.details as description',
                'orders.created_at',
                DB::raw('Date(orders.order_date) as order_date'),
                'customers.name as customer_name',
                DB::raw('CONCAT(users.first_name, " ", users.last_name) as created_by')
            )
            // Order by ID descending
            ->orderBy('id', 'desc')
            ->get();


        $result = ['status' => 100, 'message' => 'Orders summary retrieved successfully', 'orders' => $orders];
        return $this->sendResponse($result, 'Orders summary retrieved successfully', 200);
    }

//    get order details per order id
    public function getOrderDetailsPerOrder($order_id): JsonResponse
    {
        $orderDetails = OrderDetails::where('order_id', $order_id)
//            join with products table
            ->join('products', 'order_details.product_id', '=', 'products.id')
//            join with categories table
            ->join('product_categories as categories', 'products.category_id', '=', 'categories.id')
//            select order_details.* and products.name and categories.name
            ->select('order_details.*', 'products.name as product_name', 'categories.name as category_name')->orderBy('id', 'desc')->get();
        $result = ['status' => 100, 'message' => 'Orders details retrieved successfully', 'orderDetails' => $orderDetails];
        return $this->sendResponse($result, 'Orders details retrieved successfully', 200);
    }

    /**
     * Add an additional order item using stored procedure sp_add_order_item.
     */
    public function addOrderItem(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'order_id' => 'required|integer|exists:orders,id',
            'product_id' => 'required|integer|exists:products,id',
            'description' => 'nullable|string',
            'quantity' => 'required|integer|min:1',
            'unit_price' => 'required|numeric|min:0',
            'discount_rate' => 'nullable|numeric|min:0',
            'created_by' => 'required|integer|exists:users,id',
        ]);
        try {
            DB::select('CALL sp_add_order_item(?, ?, ?, ?, ?, ?, ?, @p_message)', [
                $validated['order_id'],
                $validated['product_id'],
                $validated['description'] ?? null,
                $validated['quantity'],
                $validated['unit_price'],
                $validated['discount_rate'] ?? 0,
                $validated['created_by'],
            ]);

            $out = DB::select('SELECT @p_message as message');
            $message = $out[0]->message ?? 'Order item processed successfully';

            $result = [
                'status' => 100,
                'message' => $message,
                'order_id' => $validated['order_id'],
                'product_id' => $validated['product_id'],
            ];

            return $this->sendResponse($result, $message, 200);
        } catch (\Exception $ex) {
            $result = [
                'status' => 500,
                'message' => 'Error adding order item: '.$ex->getMessage(),
            ];

            return $this->sendResponse($result, 'Error adding order item', 500);
        }
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function store(Request $request): JsonResponse
    {
        // Validate request (keep in PHP)
        $orderDetails = $request->orderDetails;
        $orderSummary = $request->orderSummary;

        if (!isset($orderSummary) || !isset($orderDetails)) {
            $result = ['status' => 400, 'message' => 'Order summary and details are required'];
            return $this->sendResponse($result, 'Invalid request', 400);
        }

        try {
            // Prepare order details as JSON for stored procedure
            $orderDetailsJson = json_encode($orderDetails);

            // Call sp_create_order stored procedure
            DB::select('CALL sp_create_order(?, ?, ?, ?, ?, ?, ?, ?, ?, ?, @p_result_status, @p_result_message, @p_order_id)', [
                $orderSummary['customer_id'],
                $orderSummary['store_id'],
                $orderSummary['order_date'],
                $orderSummary['total_amount'],
                $orderSummary['created_by'],
                $orderSummary['status'],
                $orderSummary['tableName'] ?? null,
                $orderSummary['description'] ?? null,
                $orderSummary['tableDescription'] ?? null,
                $orderDetailsJson
            ]);

            // Get OUT parameters
            $result = DB::select('SELECT @p_result_status as status, @p_result_message as message, @p_order_id as order_id');
            $status = $result[0]->status ?? 0;
            $message = $result[0]->message ?? 'Unknown error';
            $order_id = $result[0]->order_id ?? null;

            if ($status == 100 && $order_id) {
                // If order was created with COMPLETED status, call sp_complete_order
            if ($orderSummary['status'] == 'COMPLETED') {
                    DB::select('CALL sp_complete_order(?, ?, @p_result_status, @p_result_message)', [
                        $order_id,
                        $orderSummary['created_by']
                    ]);

                    // Get completion result
                    $completionResult = DB::select('SELECT @p_result_status as status, @p_result_message as message');
                    $completionStatus = $completionResult[0]->status ?? 0;
                    $completionMessage = $completionResult[0]->message ?? 'Unknown error';

                    if ($completionStatus == 100) {
                        $result = ['status' => 100, 'order_id' => $order_id, 'message' => 'Order created and completed successfully'];
                        return $this->sendResponse($result, 'Order created and completed successfully', 200);
                    } else {
                        $result = ['status' => $completionStatus, 'order_id' => $order_id, 'message' => $completionMessage];
                        return $this->sendResponse($result, $completionMessage, 200);
                    }
                } else {
                    $result = ['status' => 100, 'order_id' => $order_id, 'message' => 'Order created successfully'];
                    return $this->sendResponse($result, 'Order created successfully', 200);
                }
            } else {
                $result = ['status' => $status, 'message' => $message];
                return $this->sendResponse($result, $message, 200);
            }
        } catch (\Exception $ex) {
            $result = ['status' => 500, 'message' => 'Error creating order: ' . $ex->getMessage()];
            return $this->sendResponse($result, 'Error creating order', 500);
        }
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

    public function updatePaymentMode(Request $request): JsonResponse
    {
        $updates = [
            'payment_mode' => $request->payment_mode,
            'updated_by' => $request->updated_by
        ];

        $model = Orders::find($request->order_id);

        if ($model->update($updates)) {
            $result = ['status' => 100, 'message' => 'Order updated successfully'];
            return $this->sendResponse($result, 'Order updated successfully', 200);
        } else {
            return $this->sendResponse([], 'Order updated failed', 200);
        }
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
        $updates = $request->all();
        
        // If status is being set to COMPLETED, use stored procedure
        if (isset($updates['status']) && $updates['status'] == 'COMPLETED') {
            try {
                $updated_by = $updates['updated_by'] ?? $request->user()->id ?? 1;
                
                // Call sp_complete_order stored procedure
                DB::select('CALL sp_complete_order(?, ?, @p_result_status, @p_result_message)', [
                    $id,
                    $updated_by
                ]);

                // Get OUT parameters
                $result = DB::select('SELECT @p_result_status as status, @p_result_message as message');
                $status = $result[0]->status ?? 0;
                $message = $result[0]->message ?? 'Unknown error';

                if ($status == 100) {
                    $result = ['status' => 100, 'message' => 'Order completed successfully'];
                    return $this->sendResponse($result, 'Order completed successfully', 200);
                } else {
                    $result = ['status' => $status, 'message' => $message];
                    return $this->sendResponse($result, $message, 200);
                }
            } catch (\Exception $ex) {
                $result = ['status' => 500, 'message' => 'Error completing order: ' . $ex->getMessage()];
                return $this->sendResponse($result, 'Error completing order', 500);
            }
        } else {
            // For other updates, use the existing model update (non-COMPLETED status updates)
            $order = Orders::find($id);
            if (!$order) {
                $result = ['status' => 404, 'message' => 'Order not found'];
                return $this->sendResponse($result, 'Order not found', 404);
            }

            // Exclude fields that shouldn't be updated
            $excludeFields = ['id', 'created_by', 'created_at', 'order_number'];
            foreach ($excludeFields as $field) {
                unset($updates[$field]);
            }

            if ($order->update($updates)) {
            $result = ['status' => 100, 'message' => 'Order updated successfully'];
            return $this->sendResponse($result, 'Order updated successfully', 200);
        } else {
                $result = ['status' => 500, 'message' => 'Order update failed'];
                return $this->sendResponse($result, 'Order update failed', 500);
            }
        }
    }

    public function updateBillType(Request $request): JsonResponse
    {
        $updates = [];
        if ($request->billing_type == 'ROOM') {
            $booking = DB::table('lease_bookings')->where('id', '=', $request->booking_id)->first();
            $updates = [
                'payment_mode' => 'CREDIT',
                'bill_type' => $request->billing_type,
                'lease_id' => $request->booking_id,
                'updated_by' => $request->updated_by,
                'customer_id' => $booking->customer_id,
            ];
        } else {
            $updates = [
                'payment_mode' => 'CASH',
                'bill_type' => $request->billing_type,
                'lease_id' => null,
                'updated_by' => $request->updated_by,
                'customer_id' => 1,
            ];
        }

        $model = Orders::find($request->order_id);

        if ($model->update($updates)) {
            $result = ['status' => 100, 'message' => 'Order updated successfully'];
            return $this->sendResponse($result, 'Order updated successfully', 200);
        } else {
            return $this->sendResponse([], 'Order updated failed', 200);
        }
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

    public function postAdditionalBill(Request $request): JsonResponse
    {
        $sale = DB::table('sales')->where('id', '=', $request->sale_id)->first();

        if ($sale->payment_status != 'FULL') {

            $stockSession = DB::table('stock_sessions')->where('store_id', $request->store_id)->whereNot('status', 'VERIFIED')->first();

//            ........................................................
            $date = Carbon::now();
            $parsedDate = Carbon::parse($date);


//            current stock session
            $stockSession = DB::table('stock_sessions')
                ->where('store_id', $request->store_id)
                ->whereNot('status', 'VERIFIED')->first();

            $previousSale = DB::table('sales')->where('id', '=', $request->sale_id)->first();
            $previousOrder = DB::table('orders')->where('id', '=', $previousSale->order_id)->first();
            $orderNumber = Orders::createOrderNumber($request->store_id, $previousOrder->customer_id);
            DB::beginTransaction();
            $orderSummaryDetails = [
                'customer_id' => $previousOrder->customer_id,
                'store_id' => $request->store_id,
                'order_date' => $parsedDate,
                'total_amount' => $request->amount,
                'created_by' => $request->created_by,
                'order_number' => $orderNumber,
                'status' => 'PENDING',
                'lease_id' => $previousOrder->lease_id,
                'related_order_id' => $previousOrder->id,
                'stock_session_id' => $stockSession->id,
            ];

            $order = new Orders();

            if ($order->fill($orderSummaryDetails)->save()) {


                $items = [
                    'order_id' => $order->id,
                    'product_id' => $request->product_id,
                    'quantity' => $request->quantity,
                    'unit_price' => $request->rate,
                    'subtotal' => $request->amount,
                    'created_by' => $request->created_by,
                    'description' => 'Additional sale on sale ID: ' . $previousSale->id . ' and Order Number: ' . $previousOrder->order_number,
                    'discount_rate' => 0,
                ];
                $orderDetails = new OrderDetails();

                if ($orderDetails->fill($items)->save()) {

                    $updates = ['status' => 'COMPLETED', 'updated_by' => $request->created_by];

                    $updateStatus = Orders::completeOrder($updates, $order->id);
                    DB::commit();
                    if ($updateStatus['status'] == 100) {
                        $result = ['status' => 100, 'message' => 'Additional sale successfully'];
                        return $this->sendResponse([], 'Additional sale successfully', 100);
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
//            ........................................................

        }
        $result = [
            'status' => 103,
            'message' => 'You can not add order to cleared bills. Please initiate new order.'
        ];

        return $this->sendResponse($result, 'Request retrieved Successfully', 100);
    }

    public function postAdditionalTableBill(Request $request): JsonResponse
    {

        $stockSession = DB::table('stock_sessions')->where('store_id', $request->store_id)->whereNot('status', 'VERIFIED')->first();

//            ........................................................
        $date = Carbon::now();
        $parsedDate = Carbon::parse($date);


//            current stock session
        $stockSession = DB::table('stock_sessions')
            ->where('store_id', $request->store_id)
            ->whereNot('status', 'VERIFIED')->first();

//            $previousSale = DB::table('sales')->where('id', '=', $request->sale_id)->first();
        $previousOrder = DB::table('orders')->where('id', '=', $request->order_id)->first();
        $orderNumber = Orders::createOrderNumber($request->store_id, $previousOrder->customer_id);
        DB::beginTransaction();

        $items = [
            'order_id' => $request->order_id,
            'product_id' => $request->product_id,
            'quantity' => $request->quantity,
            'unit_price' => $request->rate,
            'subtotal' => $request->amount,
            'status' => 'WAITING',
            'created_by' => $request->created_by,
            'description' => 'Additional item Order Number: ' . $previousOrder->order_number,
            'discount_rate' => 0,
        ];

        $orderDetails = new OrderDetails();

        if ($orderDetails->fill($items)->save()) {

//            update order to set total amount equal to the sum of the previous total amount and the new amount

//            get sum of subtotal from order details

            $totalAmounts = DB::table('order_details')->where('order_id', '=', $request->order_id)->sum('subtotal');

            $order = Orders::find($request->order_id);

            $updates = [
                'total_amount' => $totalAmounts,
                'updated_by' => $request->created_by
            ];

            if ($order->update($updates)) {
//                update bill_amount for table billing

                $tableBilling = TableBilling::find($request->tableId);

                $updates = [
                    'bill_amount' => $totalAmounts,
                    'updated_by' => $request->created_by
                ];

                if ($tableBilling->update($updates)) {
                    DB::commit();
                    $result = ['status' => 100, 'message' => 'Additional table item successfully'];
                    return $this->sendResponse($result, 'Additional table item successfully', 100);
                } else {
                    DB::rollBack();
                    $result = ['status' => 103, 'message' => 'Additional table order failed'];
                    return $this->sendResponse($result, 'Order updated failed', 200);
                }

            } else {
                DB::rollBack();
                $result = ['status' => 103, 'message' => 'Additional table order failed'];
                return $this->sendResponse($result, 'Order updated failed', 200);
            }

        } else {
            $result = ['status' => 103, 'message' => 'Additional table order failed'];
            return $this->sendResponse($result, 'Order updated failed', 200);
        }
//            ........................................................

    }

    public function postCompleteTableBillItem(Request $request): JsonResponse
    {
//        update status for order details
        $orderDetailModel = OrderDetails::find($request->id);

        DB::beginTransaction();
        $updates = [
            'status' => 'COMPLETED',
            'quantity' => $request->quantity,
            'subtotal' => $request->subtotal,
            'updated_by' => $request->created_by
        ];

        if ($orderDetailModel->update($updates)) {
//            check of there exists a sale with the order id
            $sale = DB::table('sales')
                ->where('order_id', '=', $request->order_id)
                ->first();
            $totalAmounts = DB::table('order_details')
                ->where('order_id', '=', $request->order_id)
                ->where('status', '=', 'COMPLETED')
                ->sum('subtotal');

            $orderDetails = DB::table('order_details')
                ->where('id', '=', $request->id)
                ->first();

            $stock_session_id = StockSession::getActiveStockSession($request->store_id);

            if (!$sale) {
//                create a new sale
//                get sum of the completed order details
                $sales = new Sales();
                $salesSummary = [
                    'order_id' => $request->order_id,
                    'store_id' => $request->store_id,
                    'total_amount' => $totalAmounts,
                    'created_by' => $request->created_by,
                    'stock_session_id' => $stock_session_id
                ];

                $sales->fill($salesSummary);
                $save = $sales->save();
            } else {
//                update the sale
                $sales = Sales::where('order_id', '=', $request->order_id)->first();
                $salesSummary = [
                    'total_amount' => $totalAmounts,
                    'updated_by' => $request->created_by,
                ];

                $save = $sales->update($salesSummary);

                $orders = Orders::where('id', '=', $request->order_id)->first();
                $salesSummary = [
                    'total_amount' => $totalAmounts,
                    'updated_by' => $request->created_by,
                ];

                $save = $orders->update($salesSummary);
            }
            $saleSummary = DB::table('sales')->where('order_id', '=', $request->order_id)->first();

            if ($saleSummary) {
//                                add sale details from for the item
                $saleDetails = new SaleDetails();
                $saleDetailsItems = [
                    'sale_id' => $saleSummary->id,
                    'product_id' => $orderDetails->product_id,
                    'quantity' => $orderDetails->quantity,
                    'unit_price' => $orderDetails->unit_price,
                    'subtotal' => $orderDetails->subtotal,
                    'created_by' => $request->created_by,
                    'discount_rate' => $orderDetails->discount_rate,
                    'store_id' => $request->store_id,
                    'stock_session_id' => $stock_session_id,
                ];

                if ($saleDetails->fill($saleDetailsItems)->save()) {
                    $details = [
                        'product_id' => $orderDetails->product_id,
                        'from_store_id' => $request->store_id,
                        'to_store_id' => 1,
                        'quantity' => $orderDetails->quantity,
                        'activity' => 'New Sale',
                        'description' => 'Direct Sale',
                        'movement_date' => Carbon::now(),
                        'created_by' => $request->created_by,
                        'stock_session_id' => $stock_session_id,
                    ];
                    $clearedStock = StockMovement::saveMovement($details, false, 'New Sale','Addition');
                    if (!$clearedStock) {
                        DB::rollBack();
                        $result = ['status' => 103, 'message' => 'Sales details not saved'];
                        return $this->sendResponse($result, 'Sales details not saved', 103);
                    }else{
                        $pendingOrderDetails = DB::table('order_details')->where('order_id', '=', $request->order_id)->where('status', '=', 'PENDING')->get();
                        if (count($pendingOrderDetails) == 0) {
                            $order = Orders::find($request->order_id);

                            $updates = [
                                'status' => 'COMPLETED',
                                'updated_by' => $request->created_by
                            ];

                            if ($order->update($updates)) {
                                DB::commit();
                                $result = ['status' => 100, 'message' => 'Table item completed successfully'];
                                return $this->sendResponse($result, 'Table item completed successfully', 100);
                            } else {
                                $result = ['status' => 103, 'message' => 'Table item completion failed'];
                                return $this->sendResponse($result, 'Table item completion failed', 200);
                            }
                        }else{
                            DB::commit();
                            $result = ['status' => 100, 'message' => 'Table item completed successfully'];
                            return $this->sendResponse($result, 'Table item completed successfully', 100);

                        }
                    }
                } else {
                    $result = ['status' => 103, 'message' => 'Sales details not saved'];
                    return $this->sendResponse($result, 'Sales details not saved', 103);
                }
            }


            $result = ['status' => 100, 'message' => 'Table item completed successfully'];
            return $this->sendResponse($result, 'Table item completed successfully', 100);
        } else {
            $result = ['status' => 103, 'message' => 'Table item completion failed'];
            return $this->sendResponse($result, 'Table item completion failed', 200);
        }

    }
}
