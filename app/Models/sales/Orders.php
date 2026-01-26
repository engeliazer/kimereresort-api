<?php

namespace App\Models\sales;

use App\Models\stock\StockMovement;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class Orders extends Model
{
    use HasFactory;

    public mixed $customer_id;
    public mixed $store_id;
    public mixed $order_date;
    public mixed $total_amount;
    public mixed $created_by;
    public mixed $updated_by;
    public mixed $order_number;

    protected $fillable = [
        'customer_id',
        'store_id',
        'order_date',
        'total_amount',
        'created_by',
        'order_number',
        'updated_by',
        'payment_mode',
        'status',
        'lease_id',
        'bill_type',
        'stock_session_id',
        'related_order_id',
    ];
    protected $primaryKey = 'id';

//    create order number using store id, customer id and date
    public static function createOrderNumber($store_id, $customer_id): string
    {
//        get number of orders for the day
        $orders = Orders::where('store_id', $store_id)->whereDate('order_date', date('Y-m-d'))->count();
        $orders = $orders + 1;
        $orders = str_pad($orders, 4, '0', STR_PAD_LEFT);
        return $store_id . '-' . $customer_id . '-' . $orders;
    }

//    get maximum order id from orders

    public static function createMaximumOrderId(): int
    {
//        get number of orders for the day
        return DB::table('orders')
            ->select(DB::raw('count(id)'))
            ->value(DB::raw('count(id)'));
    }

    public static function completeOrder($updates, $id): array
    {
        //get oder using order id
        $order = Orders::find($id);
        $date = Carbon::now();
        $parsedDate = Carbon::parse($date);

//        prepare order summary into a variable
        $orderSummaryDetails = $updates;

        $excludeFields = ['id', 'created_by', 'created_at', 'order_number'];

        DB::beginTransaction();
        if ($order->update($updates)) {

            $order = Orders::find($id)->toArray();
            if ($orderSummaryDetails['status'] == 'COMPLETED') {

//                Keep sales record using sales model
                $sales = new Sales();
                $salesSummary = ['order_id' => $id, 'store_id' => $order['store_id'], 'total_amount' => $order['total_amount'], 'created_by' => $orderSummaryDetails['updated_by'],];

                $sales->fill($salesSummary);
                if ($sales->save()) {
//                            Save sale details using sales details model
                    $orderDetails = OrderDetails::where('order_id', $id)->get();
                    foreach ($orderDetails as $orderDetail) {
                        $sales_id = $sales->id;

                        $stockSession = DB::table('stock_sessions')->where('store_id', $order['store_id'])->whereNot('status', 'VERIFIED')->first();
                        $saleDetails = new SaleDetails();
                        $saleDetailsItems = [
                            'sale_id' => $sales_id,
                            'product_id' => $orderDetail['product_id'],
                            'quantity' => $orderDetail['quantity'],
                            'unit_price' => $orderDetail['unit_price'],
                            'subtotal' => $orderDetail['subtotal'],
                            'created_by' => $orderSummaryDetails['updated_by'],
                            'discount_rate' => $orderDetail['discount'],
                            'purchase_price' => $orderDetail['purchase_price'],
                            'store_id' => $order['store_id'],
                            'stock_session_id' => $stockSession ? $stockSession->id : 0,
                            'description' =>  $orderDetail['description'],
                        ];

                        if (!$saleDetails->create($saleDetailsItems)) {
                            DB::rollBack();
                            return ['status' => 103, 'message' => 'Sales details not saved'];
                        }

//                        get stock session id
                        $stockSession = DB::table('stock_sessions')->where('store_id', $order['store_id'])->whereNot('status', 'VERIFIED')->first();

                        $details = [
                            'product_id' => $saleDetailsItems['product_id'],
                            'from_store_id' => $order['store_id'],
                            'to_store_id' => 1,
                            'quantity' => $orderDetail['quantity'],
                            'activity' => 'Order Conformation',
                            'description' => 'Existing Order Conformation',
                            'movement_date' => $parsedDate,
                            'created_by' => $updates['updated_by'],
                            'stock_session_id' => $stockSession ? $stockSession->id : 0,
                        ];

                        $clearedStock = StockMovement::saveMovement($details, false, 'Order confirmation','Addition');
                        if (!$clearedStock) {
                            DB::rollBack();
                            return ['status' => 103, 'message' => 'Sales details not saved'];
                        }

                    }
                } else {
                    DB::rollBack();
                    return ['status' => 103, 'message' => 'Sales details not saved'];
                }
            }
            try {
                // Call the stored procedure
                $result = DB::select('CALL sp_stock_verification(?, @finalValue)', [
                    $order['store_id']
                ]);
                // Retrieve the OUT parameter
                $finalValueResult = DB::select('SELECT @finalValue AS finalValue');
                $finalValue = $finalValueResult[0]->finalValue;
            }catch (\Exception $ex){

            }
            DB::commit();
            return ['status' => 100, 'message' => 'Order updated successfully'];
        } else {
            DB::rollBack();
            return ['status' => 103, 'message' => 'Order not updated'];
        }
    }
}
