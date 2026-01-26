<?php

namespace App\Http\Controllers\payment;

use App\Http\Controllers\common\BaseController;
use App\Models\payment\Receipt;
use App\Models\payment\ReceiptDetail;
use App\Models\sales\Sales;
use App\Models\stock\StockSession;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class ReceiptController extends BaseController
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        //
    }

    public function unpaidSales($storeId,$mode): JsonResponse
    {
        //Get payment mode name using mode
        $modeName = DB::table('payment_modes')->where('id', '=', $mode)->value('name');
        $center = DB::table('service_centers')->where('id', '=', $storeId)->first();
        $subscriber_id = $center->subscriber_id;
        $unpaid = DB::table('vw_unpaid_sales')
            ->where('subscriber_id', '=', $subscriber_id)
            ->where('payment_mode', '=', $modeName)
            ->get();

        return $this->sendResponse(['status' => 100, 'unpaid' => $unpaid, 'message' => 'Movement created Successfully'], 'Movement created Successfully', 100);

    }
    public function unpaidSalesParams($storeId,$param,$value): JsonResponse
    {
        //Get payment mode name using mode
//        $modeName = DB::table('payment_modes')->where('id', '=', $mode)->value('name');
        $center = DB::table('service_centers')->where('id', '=', $storeId)->first();
        $subscriber_id = $center->subscriber_id;

        if ($param !== 'all') {
            $filter = $param . ' = ' . $value;
            $unpaid = DB::table('vw_unpaid_sales')
                ->where('subscriber_id', '=', $subscriber_id)
                ->whereRaw($filter)
                ->get();

//        get sum of unpaid sales
            $total = DB::table('vw_unpaid_sales')
                ->where('subscriber_id', '=', $subscriber_id)
                ->whereRaw($filter)
                ->sum('total_amount');
        }else{
            $unpaid = DB::table('vw_unpaid_sales')
                ->where('store_id', '=', $storeId)
                ->get();

//        get sum of unpaid sales
            $total = DB::table('vw_unpaid_sales')
                ->where('store_id', '=', $storeId)
                ->sum('total_amount');
        }

        return $this->sendResponse(['status' => 100, 'unpaid' => $unpaid, 'message' => 'Movement created Successfully','total_amount' => $total], 'Movement created Successfully', 100);

    }
    public function myUnpaidSales($storeId): JsonResponse
    {
        //
        $unpaid = DB::table('vw_unpaid_sales')
            ->where('store_id', '=', $storeId)
//            ->whereNotNull('order_description')
            ->get();

        return $this->sendResponse(['status' => 100, 'unpaid' => $unpaid, 'message' => 'Movement created Successfully'], 'Movement created Successfully', 100);

    }

    public function receiptDetails($receiptId): JsonResponse
    {
        //
        $receipt = DB::table('vw_receipts')->where('id', '=', $receiptId)->first();

        $details = DB::table('vw_receipt_details')
            ->where('receipt_id', '=', $receiptId)
            ->get();

        $result = [
            'status' => 100, 'receipts' => [
                'receipt' => $receipt,
                'details' => $details,
            ], 'message' => 'Movement created Successfully'
        ];

        return $this->sendResponse($result, 'Receipts retrieved Successfully', 100);

    }
    public function receipts(Request $request): JsonResponse
    {
        // 2) UPDATE receipts ... (correlated subquery for each row)
        DB::table('receipts as r')
            ->where('r.stock_session_id','=',0)
            ->update([
                'stock_session_id' => DB::raw(
                    "(SELECT MAX(ss.id)
               FROM stock_sessions ss
              WHERE DATE(ss.stock_date) = DATE(r.created_at)
                AND ss.store_id = r.store_id)"
                )
            ]);

        //get store id
        $store = DB::table('service_centers')->where('id', '=', $request->store_id)->first();
        
        // Get current stock session for store ID 16
        $currentStockSession = DB::table('stock_sessions')
            ->where('store_id', 16)
            ->where('status', '!=', 'VERIFIED')
            ->orderBy('stock_date', 'desc')
            ->first();
        
        $currentStockDate = $currentStockSession ? $currentStockSession->stock_date : now()->toDateString();
        
        $receipts = DB::table('vw_receipts')
            ->where('subscriber_id', '=', $store->subscriber_id)
            ->where('receipt_date', '>=', $request->fromDate)
            ->where('receipt_date', '<=', $request->toDate)
            ->get();
            
        // Add editable flag to each receipt
        $receiptsWithEditableFlag = $receipts->map(function ($receipt) use ($currentStockDate) {
            $receipt->editable = $receipt->stock_date >= $currentStockDate;
            return $receipt;
        });

        $title = 'Received Payments between '.$request->fromDate .' and '.$request->toDate;

        $result = [
            'status' => 100, 
            'receipts' => $receiptsWithEditableFlag, 
            'title' => $title,
            'message' => 'Movement created Successfully',
            'current_stock_date' => $currentStockDate
        ];

        return $this->sendResponse($result, 'Receipts retrieved Successfully', 100);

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
        $receiptDetails = $request->sales;

        $allDetails = '';

        foreach ($receiptDetails as $sale) {
            $allDetails .= $sale['order_description'] . '; ';
        }

        $stockSessionId = StockSession::getActiveStockSession(16);


        $receipt = [
            'receipt_number' => $request->receipt_number,
            'amount' => str_replace(',', '', $request->receipt_amount),
            'reference' => $request->reference,
            'payment_source' => $request->payment_source,
            'store_id' => $request->store_id,
            'description' => $allDetails,
            'customer_id' => $request->customer_id,
            'created_by' => $request->created_by,
            'updated_by' => $request->created_by,
            'stock_session_id' => $stockSessionId,
        ];

        DB::beginTransaction();

        $receiptModel = new Receipt();
        if ($receiptModel->fill($receipt)->save()) {
            $receipt_id = $receiptModel->id;
            foreach ($receiptDetails as $detail) {
                $receiptDetailsModel = new ReceiptDetail();

                $details = [
                    'receipt_id' => $receipt_id,
                    'sale_id' => $detail['saleId'],
                    'amount' => $detail['amount'],
                    'description' => $detail['order_description'],
                    'created_by' => $request->created_by,
                    'updated_by' => $request->created_by,
                ];

                if ($detail['amount'] <= 0){
                    DB::rollBack();
                    return $this->sendResponse(['status' => 105,'message' => 'Receipt Failed! Please try again!'], 'Sales Update failed', 104);
                }

                if ($receiptDetailsModel->fill($details)->save()) {
                    $sale = DB::table('sales')->where('id', '=', $detail['saleId'])->first();
                    if ($sale) {
                        $saleModal = Sales::find($detail['saleId']);

//                        get total amount paid from receipt details using sale id
                        $totalPaid = DB::table('vw_receipt_details')
                            ->where('sale_id', '=', $detail['saleId'])
                            ->sum('amount');


                        $saleModal->payment_status = (float)$totalPaid >= (float)$sale->total_amount  ? 'FULL' : 'PARTIAL';
                        $saleModal->updated_by = $request->created_by;

                        if ($saleModal->save()) {
                            DB::commit();
                        } else {
                            DB::rollBack();
                            return $this->sendResponse([], 'Sales Update failed', 104);
                        }
                    }
                } else {
                    DB::rollBack();
                    return $this->sendResponse([], 'Receipt Details failed', 104);
                }

            }
            return $this->sendResponse(['status' => 100, 'receiptId' => $receipt_id, 'message' => 'Receipt created Successfully'], 'Movement created Successfully', 100);

        } else {
            DB::rollBack();
            return $this->sendResponse([], 'Receipt failed', 104);
        }

    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id): JsonResponse
    {
        try {
            // Validate request 
            $request->validate([
                'store_id' => 'required|integer|exists:service_centers,id'
            ]);

            // Get the receipt
            $receipt = DB::table('receipts')->where('id', $id)->first();
            
            if (!$receipt) {
                return $this->sendResponse([
                    'status' => 404,
                    'message' => 'Receipt not found'
                ], 'Receipt not found', 404);
            }

            // Check if receipt is cancelled
            if ($receipt->status === 'CANCELLED') {
                return $this->sendResponse([
                    'status' => 105,
                    'message' => 'Cannot update a cancelled receipt'
                ], 'Cannot update cancelled receipt', 105);
            }

            // Get user from access token
            $updatedBy = Auth::id();

            // Update receipt
            $updated = DB::table('receipts')
                ->where('id', $id)
                ->update([
                    'store_id' => $request->store_id,
                    'updated_by' => $updatedBy,
                    'updated_at' => now()
                ]);

            if ($updated) {
                return $this->sendResponse([
                    'status' => 100,
                    'message' => 'Receipt updated successfully',
                    'receipt_id' => $id,
                    'updated_fields' => ['store_id']
                ], 'Receipt updated successfully', 100);
            } else {
                return $this->sendResponse([
                    'status' => 500,
                    'message' => 'Failed to update receipt'
                ], 'Failed to update receipt', 500);
            }

        } catch (\Illuminate\Validation\ValidationException $e) {
            return $this->sendResponse([
                'status' => 400,
                'message' => 'Validation failed',
                'errors' => $e->errors()
            ], 'Validation failed', 400);

        } catch (\Exception $e) {
            return $this->sendResponse([
                'status' => 500,
                'message' => 'Error updating receipt',
                'error' => $e->getMessage()
            ], 'Error updating receipt', 500);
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
     * Cancel a receipt and update affected records
     */
    public function cancel(Request $request, $receiptId): JsonResponse
    {

        try {
            // Validate request
            $request->validate([
                'cancelled_by' => 'required|integer|exists:users,id',
                'cancellation_reason' => 'nullable|string|max:255'
            ]);

            // Get the receipt with details
            $receipt = DB::table('receipts')->where('id', $receiptId)->first();
            
            if (!$receipt) {
                return $this->sendResponse([
                    'status' => 404,
                    'message' => 'Receipt not found'
                ], 'Receipt not found', 404);
            }

            // Check if receipt is already cancelled
            if ($receipt->status === 'CANCELLED') {
                return $this->sendResponse([
                    'status' => 400,
                    'message' => 'Receipt is already cancelled'
                ], 'Receipt already cancelled', 400);
            }

            // Get receipt details
            $receiptDetails = DB::table('receipt_details')
                ->where('receipt_id', $receiptId)
                ->get();

            if ($receiptDetails->isEmpty()) {
                return $this->sendResponse([
                    'status' => 404,
                    'message' => 'Receipt details not found'
                ], 'Receipt details not found', 404);
            }

            DB::beginTransaction();

            try {
                // Update receipt status to CANCELLED
                DB::table('receipts')
                    ->where('id', $receiptId)
                    ->update([
                        'status' => 'CANCELLED',
                        'updated_by' => $request->cancelled_by,
                        'updated_at' => now(),
                        'cancellation_reason' => $request->cancellation_reason ?? null
                    ]);

                // Update each sale's payment status
                foreach ($receiptDetails as $detail) {
                    $sale = DB::table('sales')->where('id', $detail->sale_id)->first();
                    
                    if ($sale) {
                        // Recalculate total paid for this sale (excluding this receipt)
                        $totalPaid = DB::table('receipt_details as rd')
                            ->join('receipts as r', 'rd.receipt_id', '=', 'r.id')
                            ->where('rd.sale_id', $detail->sale_id)
                            ->where('r.status', '!=', 'CANCELLED')
                            ->sum('rd.amount');

                        // Update sale payment status
                        $paymentStatus = (float)$totalPaid >= (float)$sale->total_amount ? 'FULL' : 'PARTIAL';
                        
                        DB::table('sales')
                            ->where('id', $detail->sale_id)
                            ->update([
                                'payment_status' => $paymentStatus,
                                'updated_by' => $request->cancelled_by,
                                'updated_at' => now()
                            ]);
                    }
                }

                DB::commit();

                return $this->sendResponse([
                    'status' => 100,
                    'message' => 'Receipt cancelled successfully',
                    'receipt_id' => $receiptId,
                    'cancelled_sales_count' => $receiptDetails->count(),
                    'cancelled_amount' => $receipt->amount
                ], 'Receipt cancelled successfully', 100);

            } catch (\Exception $e) {
                DB::rollBack();
                throw $e;
            }

        } catch (\Illuminate\Validation\ValidationException $e) {
            return $this->sendResponse([
                'status' => 400,
                'message' => 'Validation failed',
                'errors' => $e->errors()
            ], 'Validation failed', 400);

        } catch (\Exception $e) {
            return $this->sendResponse([
                'status' => 500,
                'message' => 'Error cancelling receipt',
                'error' => $e->getMessage()
            ], 'Error cancelling receipt', 500);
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
