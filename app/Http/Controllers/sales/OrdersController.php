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
     * Store a newly created resource in storage.
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function store(Request $request): JsonResponse
    {
        //Create order and order details

//        begin a transaction
        DB::beginTransaction();
        $order = new Orders();

        $orderDetails = $request->orderDetails;
        $orderSummary = $request->orderSummary;
        $customer_id = $orderSummary['customer_id'];
        $store_id = $orderSummary['store_id'];
        $orderNumber = Orders::createOrderNumber($store_id, $customer_id);
        $createdBy = $orderSummary['created_by'];

        $date = Carbon::now();
        $parsedDate = Carbon::parse($date);

//        $orderId = 1 + Orders::createMaximumOrderId();
//        get current stock session id
        $stockSession = DB::table('stock_sessions')->where('store_id', $store_id)->whereNot('status', 'VERIFIED')->first();


//        prepare order summary into a variable
        $orderSummaryDetails = ['customer_id' => $orderSummary['customer_id'],
            'store_id' => $orderSummary['store_id'],
            'order_date' => $orderSummary['order_date'],
            'total_amount' => $orderSummary['total_amount'],
            'created_by' => $orderSummary['created_by'],
            'order_number' => $orderNumber,
            'status' => $orderSummary['status'],
            'stock_session_id' => $stockSession->id,
        ];

        $order->fill($orderSummaryDetails);
        if ($order->save($orderSummaryDetails)) {
            $order_id = $order->id;

            if (isset($orderSummary['tableName']) && !$orderSummary['tableName'] == '') {
                $tableModel = new TableBilling();
                $tableDetails = [
                    'order_id' => $order_id,
                    'name' => $orderSummary['tableName'],
                    'description' => $orderSummary['tableDescription'] ?? $orderSummary['tableName'],
                    'bill_amount' => $orderSummary['total_amount'],
                    'status' => $orderSummary['status'] == 'COMPLETED' ? 'OPEN' : $orderSummary['status'],
                    'stock_session_id' => $stockSession->id,
                    'created_by' => $createdBy,
                    'updated_by' => $createdBy,
                ];
                if (!$tableModel->fill($tableDetails)->save()) {
                    DB::rollBack();
                    $result = ['status' => 'error', 'message' => 'Table billing not saved'];
                    return $this->sendResponse($result, 'Table billing not saved', 103);
                }
            }

            foreach ($orderDetails as $orderDetail) {
                $details = new OrderDetails();

//                prepare order details into a variable
                $items = [
                    'order_id' => $order_id,
                    'product_id' => $orderDetail['product_id'],
                    'quantity' => $orderDetail['quantity'],
                    'unit_price' => $orderDetail['sell_price'],
                    'subtotal' => $orderDetail['amount'],
                    'created_by' => $createdBy,
                    'discount_rate' => $orderDetail['discount'],
                    'description' => $orderDetail['description'],
                    'status' => isset($orderSummary['tableName']) && !$orderSummary['tableName'] == '' ? 'WAITING': $orderSummary['status'],
                ];

                if ($details->create($items)) {

                } else {
                    DB::rollBack();
                    $result = ['status' => 'error', 'message' => 'Order details not saved'];
                    return $this->sendResponse($result, 'Order details not saved', 103);
                }

            }

            if ($orderSummary['status'] == 'COMPLETED') {

//                        Keep sales record using sales model
                $sales = new Sales();
                $salesSummary = ['order_id' => $order_id, 'store_id' => $orderSummary['store_id'], 'total_amount' => $orderSummary['total_amount'], 'created_by' => $createdBy,];

                $sales->fill($salesSummary);
                if ($sales->save()) {
//                            Save sale details using sales details model

                    foreach ($orderDetails as $orderDetail) {
                        $saleDetails = new SaleDetails();
                        $sales_id = $sales->id;

                        $stockSession = DB::table('stock_sessions')->where('store_id', $order['store_id'])->whereNot('status', 'VERIFIED')->first();
                        $saleDetails = new SaleDetails();
                        $saleDetailsItems = [
                            'sale_id' => $sales_id,
                            'product_id' => $orderDetail['product_id'],
                            'quantity' => $orderDetail['quantity'],
                            'unit_price' => $orderDetail['sell_price'],
                            'subtotal' => $orderDetail['amount'],
                            'description' => $orderDetail['description'],
                            'created_by' => $createdBy,
                            'discount_rate' => $orderDetail['discount'],
                            'store_id' => $orderSummary['store_id'],
                            'stock_session_id' => $stockSession ? $stockSession->id : 0,
                        ];

                        if (!$saleDetails->fill($saleDetailsItems)->save()) {
                            DB::rollBack();
                            $result = ['status' => 103, 'message' => 'Sales details not saved'];
                            return $this->sendResponse($result, 'Sales details not saved', 103);
                        }

                        $stockSession = DB::table('stock_sessions')->where('store_id', $order['store_id'])->whereNot('status', 'VERIFIED')->first();

                        $details = [
                            'product_id' => $orderDetail['product_id'],
                            'from_store_id' => $orderSummary['store_id'],
                            'to_store_id' => 1,
                            'quantity' => $orderDetail['quantity'],
                            'activity' => 'New Sale',
                            'description' => 'Direct Sale',
                            'movement_date' => $parsedDate,
                            'created_by' => $orderSummary['created_by'],
                            'stock_session_id' => $stockSession ? $stockSession->id : 0,
                        ];

                        $clearedStock = StockMovement::saveMovement($details, false, 'New Sale','Addition');
                        if (!$clearedStock) {
                            DB::rollBack();
                            $result = ['status' => 103, 'message' => 'Sales details not saved'];
                            return $this->sendResponse($result, 'Sales details not saved', 103);
                        }

                    }
                } else {
                    DB::rollBack();
                    $result = ['status' => 103, 'message' => 'Sales details not saved'];
                    return $this->sendResponse($result, 'Sales details not saved', 103);
                }


            }
            DB::commit();
            $result = ['status' => 100, 'order_id' => $order_id, 'message' => 'Order saved successfully'];
            return $this->sendResponse($result, 'Order saved successfully', 200);

        } else {
            DB::rollBack();

            $result = ['status' => 103, 'message' => 'Order not saved'];
            return $this->sendResponse($result, 'Order not saved', 103);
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
        $updateStatus = Orders::completeOrder($updates, $id);

        if ($updateStatus['status'] == 100) {
            $result = ['status' => 100, 'message' => 'Order updated successfully'];
            return $this->sendResponse($result, 'Order updated successfully', 200);
        } else {
            return $this->sendResponse($updateStatus, 'Order updated failed', 200);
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
