<?php

namespace App\Http\Controllers\lease;

use App\Http\Controllers\common\BaseController;
use App\Models\auth\User;
use App\Models\DataValidation;
use App\Models\lease\Lease;
use App\Models\lease\LeaseServiceType;
use App\Models\lease\LeaseSpace;
use App\Models\sales\OrderDetails;
use App\Models\sales\Orders;
use App\Models\stock\StockSession;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class LeasingController extends BaseController
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        //
    }

    public function storeLeasedSpaces($storeId, $category): JsonResponse
    {
        //get all lease types

        $leaseTypes = DB::table('vw_leases')
            ->where('vw_leases.store_id', '=', $storeId)
            ->where('vw_leases.category', '=', $category)
            ->orderBy('vw_leases.id', 'desc')
            ->get();

        return $this->sendResponse($leaseTypes, 'Leases retrieved successfully', 100);

    }

    public function storeCancellableLease($storeId, $category): JsonResponse
    {
        //get all lease types

        $leaseTypes = DB::table('vw_cancellable_leases')
            ->where('vw_cancellable_leases.store_id', '=', $storeId)
            ->where('vw_cancellable_leases.category', '=', $category)
            ->orderBy('vw_cancellable_leases.id', 'desc')
            ->get();

        return $this->sendResponse($leaseTypes, 'Leases retrieved successfully', 100);

    }

    public function unSettledCheckIns($storeId, $category): JsonResponse
    {
        //get all lease types
        $store = DB::table('service_centers')->where('id', '=', $storeId)->first();
//        $category = 'Lease';
        $leaseTypes = DB::table('vw_un_settled_check_in')
            ->where('vw_un_settled_check_in.subscriber_id', '=', $store->subscriber_id)
            ->where('vw_un_settled_check_in.category', '=', $category)
            ->orderBy('vw_un_settled_check_in.id', 'desc')
            ->get();

        return $this->sendResponse($leaseTypes, 'Leases retrieved successfully', 100);

    }

    public function searchSettledCheckIns($storeId, $category, $searchItem): JsonResponse
    {
        // Get all lease types
        $store = DB::table('service_centers')->where('id', '=', $storeId)->first();

        $leaseTypes = DB::table('vw_un_settled_check_in')
            ->where('vw_un_settled_check_in.subscriber_id', '=', $store->subscriber_id)
            ->where('vw_un_settled_check_in.category', '=', $category)
            ->where(function ($query) use ($searchItem) {
                $query->where('vw_un_settled_check_in.reference', 'like', '%' . $searchItem . '%')
                    ->orWhere('vw_un_settled_check_in.customer_name', 'like', '%' . $searchItem . '%')
                    ->orWhere('vw_un_settled_check_in.customer_phone', 'like', '%' . $searchItem . '%')
                    ->orWhere('vw_un_settled_check_in.space_name', 'like', '%' . $searchItem . '%');
            })
            ->orderBy('vw_un_settled_check_in.id', 'desc')
            ->get();

        return $this->sendResponse($leaseTypes, 'Leases retrieved successfully', 100);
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
        //Create function to store Lease type

        //Validate inputs using DataValidation model
        $validation = DataValidation::validate($request->all(),
            [
                'lease_space_id' => 'required|integer',
                'customer_id' => 'required|integer',
                'store_id' => 'required|integer',
                'start_date' => 'required',
                'end_date' => 'required',
                'rate' => 'required|numeric',
                'quantity' => 'required|numeric',
                'total_amount_due' => 'required|numeric',
                'notes' => 'required|string',
                'created_by' => 'required|integer',
                'updated_by' => 'nullable|integer',
            ]);
//        if not valid, return error messages
        if (!$validation['status']) {
            return $this->sendResponse($validation, 'Validation Error', 400);
        } else {

//            current stock session
            $stockSession = DB::table('stock_sessions')
                ->where('store_id', $request->store_id)
                ->whereNot('status', 'VERIFIED')->first();
            DB::beginTransaction();
            $lease = Lease::createLease($request);

            if ($lease['status'] == 100) {
//               try {

                $date = Carbon::now();
                $parsedDate = Carbon::parse($date);
                $orderNumber = Orders::createOrderNumber($request->store_id, $request->customer_id);

                $orderSummaryDetails = [
                    'customer_id' => $request->customer_id,
                    'store_id' => $request->store_id,
                    'order_date' => $parsedDate,
                    'total_amount' => $request->total_amount_due,
                    'created_by' => $request->created_by,
                    'order_number' => $orderNumber,
                    'status' => 'PENDING',
                    'lease_id' => $request->booking_id,
                    'stock_session_id' => $stockSession->id,
                ];

                $order = new Orders();

                if ($order->fill($orderSummaryDetails)->save()) {
                    $space = LeaseSpace::find($request->lease_space_id);
                    $spaceCategory = LeaseServiceType::find($space->lease_service_type_id);
                    $items = [
                        'order_id' => $order->id,
                        'product_id' => $spaceCategory->category == 'Lease' ? 4 : 3,
                        'quantity' => $request->quantity,
                        'unit_price' => $request->rate,
                        'subtotal' => $request->total_amount_due,
                        'created_by' => $request->created_by,
                        'description' => $spaceCategory->category . ' ' . $space->name . ' x ' . $request->quantity . ' @' . $request->rate . ' = ' . $request->total_amount_due,
                        'discount_rate' => 0,
                    ];
                    $orderDetails = new OrderDetails();

                    if ($orderDetails->fill($items)->save()) {

                        $updates = ['status' => 'COMPLETED', 'updated_by' => $request->created_by];

                        $updateStatus = Orders::completeOrder($updates, $order->id);
                        $status = LeaseSpace::updateStatus($request->lease_space_id, 'CHECKED IN', $request->start_date, $request->end_date, $request->created_by, '5', $request->booking_id,$stockSession->id);
                        DB::commit();
                        if ($updateStatus['status'] == 100) {
                            $result = ['status' => 100, 'message' => 'Lease commited successfully'];
                            return $this->sendResponse($lease, 'Lease committed successfully', 100);
                        } else {
                            return $this->sendResponse($updateStatus, 'Order updated failed', 200);
                        }

                    } else {
                        DB::rollBack();
                    }
                } else {
                    DB::rollBack();
                    return $this->sendResponse($lease, 'Lease committed successfully', 100);
                }


//                } catch (Exception $e) {
//                    return $this->sendResponse($e->getMessage(), 'Lease booking creation failed', 400);
//                }
            } else {
                DB::rollBack();
                return $this->sendResponse($lease, 'Lease booking creation failed', 400);
            }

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
        //Update lease booking
        $booking = Lease::find($id);

        if ($booking->update($request->except(['created_by', 'created_at']))) {
            $result = ['lease' => $booking, 'status' => 101, 'message' => 'Lease updated successfully'];
            return $this::sendResponse($result, 'Lease updated successfully', 100);
        } else {
            $result = ['lease' => $booking, 'status' => 101, 'message' => 'Lease booking update failed'];
            return $this::sendResponse($result, 'Lease update failed', 100);
        }
    }

    public function orderDetails($id): JsonResponse
    {
        //
        // Get all lease types
        $order = DB::table('orders')
            ->where('orders.lease_id', '=', $id)
            ->first();

        $sale = DB::table('vw_sale_details')
            ->where('order_id', '=', $order->id)
            ->first();

        $otherSalesSummary = DB::table('vw_other_bill_details')
            ->select(
                DB::raw('SUM(sales_amount) as total_amount'),
                'subscriber_id',
                'customer_name',
                'customer_phone',
                'customer_email',
                'company',
                'reference as invoice_number',
                'space_name',
                'category_name',
                'reference',
                'status',
                'booking_id',
                DB::raw('SUM(total_amount) as total_amount'),
                DB::raw('max(sale_date) as sale_date')
            )
            ->where('booking_id', '=', $id)
            ->groupBy(
                'subscriber_id',
                'customer_name',
                'customer_phone',
                'customer_email',
                'company',
                'space_name',
                'category_name',
                'reference',
                'status',
                'booking_id'
            )
            ->first();

        $details = DB::table('vw_sale_item_details')
            ->where('lease_id', '=', $id)
            ->where('product_id', '=', 3)
            ->orderBy('id', 'desc') // Order by id in descending order
            ->get(); // Get the first record, which will have the maximum id

        $otherBills = DB::table('vw_sale_item_details')
            ->where('lease_id', '=', $id)
            ->whereNot('product_id', '=', 3)
            ->orderBy('id', 'desc') // Order by id in descending order
            ->get(); // Get the first record, which will have the maximum id

        $receipts = DB::table('vw_receipt_details')
            ->where('lease_id', '=', $id)
            ->orderBy('id', 'desc') // Order by id in descending order
            ->get(); // Get the first record, which will have the maximum id

        $result = [
            'status' => 100, 'requests' => [
                'sale' => $sale,
                'sale_details' => $details,
                'payments' => $receipts,
                'other_bills' => $otherBills,
                'other_sales_summary' => $otherSalesSummary
            ], 'message' => 'Order retrieved Successfully'
        ];

        return $this->sendResponse($result, 'Request retrieved Successfully', 100);

    }


    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        //
    }

    public function getNextAvailableCheckInDates($bookingId): JsonResponse
    {
        // Query the leases table to get the latest start_date and end_date for the given booking_id
        $latestCheckIn = DB::table('leases')
            ->where('booking_id', $bookingId)
            ->orderBy('start_date', 'desc')  // Order by start_date descending to get the most recent record
            ->first(['id', 'start_date', 'end_date','rate']);  // Select latest start_date and end_date

        // If a record is found, calculate the next available start_date and end_date
        if ($latestCheckIn) {
            // Calculate the next available start_date and end_date
            $nextStartDate = Carbon::parse($latestCheckIn->end_date)->format('Y-m-d');
            $nextEndDate = Carbon::parse($nextStartDate)->addDay()->format('Y-m-d'); // Next start + 1 day = end_date
            $rate = $latestCheckIn->rate;
            // Return the next available check-in dates
            $result = [
                'booking_id' => $bookingId,
                'next_start_date' => $nextStartDate,
                'next_end_date' => $nextEndDate,
                'rate' => $rate
            ];

            return $this->sendResponse($result, 'Next available check-in dates retrieved successfully', 100);
        }

        // If no records found for the given booking_id, return a message
        $result = [
            'message' => 'No check-in records found for the given booking ID.'
        ];
        return $this->sendResponse($result, 'No check-ins found', 100);
    }

    public function extendCheckIn(Request $request): JsonResponse
    {
       $stockSessionId = StockSession::getActiveStockSession($request->storeId);
        $details = [
            'bookingId'  => $request->booking_id,
            'storeId' => $request->storeId,
            'fromDate' => $request->fromDate,
            'toDate' => $request->toDate,
            'userId' => $request->created_by,
            'description' => $request->description,
            'spaceCategory' => $request->spaceCategory,
            'stockSessionId' => $stockSessionId
        ];

        $extend = Lease::extendCheckIn($details);

        return $this->sendResponse($extend, 'No check-ins found', 100);


    }



}
