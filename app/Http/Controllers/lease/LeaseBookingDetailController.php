<?php

namespace App\Http\Controllers\lease;

use App\Http\Controllers\common\BaseController;
use App\Models\lease\BookingStaySms;
use App\Models\lease\LeaseSpace;
use App\Models\sales\OrderDetails;
use App\Models\sales\Orders;
use App\Models\sales\SaleDetails;
use App\Models\sales\Sales;
use App\Models\stock\StockSession;

use Carbon\Carbon;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

class LeaseBookingDetailController extends BaseController
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        //
    }

    public function checkServerTime(): JsonResponse
    {
        $serverTime = Carbon::now()->toIso8601String();

        $result = [
            'status' => 100,
            'serverTime' => $serverTime,
            'message' => 'Details retrieved Successfully'
        ];

        return $this->sendResponse($result, 'Success', 100);
    }

    public function leasedBookingDetails($id): JsonResponse
    {
        $store = DB::table('service_centers')->where('id', '=', $id)->first();

        // Get all lease types
        $details = DB::table('vw_lease_booking_details')
            ->where('status', '=', 'CHECKED IN')
            ->where('subscriber_id', '=', $store->subscriber_id)
            ->get();

        $result = [
            'status' => 100,
            'details' => $details,
            'server_date' => Carbon::now()->toIso8601String(),
            'message' => 'Details retrieved Successfully'
        ];

        return $this->sendResponse($result, 'Success', 100);

    }

    public function activeCheckInsBkp($storeId): JsonResponse
    {
//        Get all active check ins for as of now
        $store = DB::table('service_centers')->where('id', '=', $storeId)->first();

        $details = DB::table('vw_lease_booking_details')
            ->where('status', '=', 'CHECKED IN')
            ->where('lease_status', '=', 'ACTIVE')
            ->where('subscriber_id', '=', $store->subscriber_id)
            ->orderBy('space_name')
            ->get();

        $vacant = DB::table('lease_spaces as ls')
            ->join('lease_service_types as lst', 'ls.lease_service_type_id', '=', 'lst.id')
            ->where('lst.category', 'Accommodation')
            ->whereNotIn('ls.id', function ($query) {
                $query->select('lease_space_id')
                    ->from('vw_lease_booking_details')
                    ->where('status', 'CHECKED IN')
                    ->where('lease_status', 'ACTIVE');
            })
            ->whereNotIn('ls.id', function ($query) {
                $query->select('lease_space_id')
                    ->from('vw_lease_booking_details')
                    ->where('status', 'BOOKED IN')
                    ->where('booking_status', 'active');
            })
            ->select('ls.id', 'ls.name', 'ls.rate', 'lst.name as category_name')
            ->orderBy('ls.name')
            ->get();

        $booked = DB::table('vw_lease_booking_details as ls')
            ->where('ls.category', 'Accommodation')
            ->where('ls.booking_status', 'active')
            ->where('ls.status', 'BOOKED')
            ->orderBy('space_name')
            ->get();

        $overall = DB::table('vw_room_status')
            ->where('category','=','Accommodation')
            ->where('status_date','=',DB::raw('CURDATE()'))
//            ->where('is_current','=','1')
            ->orderBy('lease_space_name')
            ->get();

        $statusCounts = DB::table('vw_room_status as ls')
            ->select('ls.status', DB::raw('COUNT(*) as count'))
            ->where('ls.category', 'Accommodation')
            ->where('status_date','=',DB::raw('CURDATE()'))
            ->groupBy('ls.status')
            ->orderBy('ls.status')
            ->get();


        $result = [
            'status' => 100,
            'details' => $details,
            'vacant' => $vacant,
            'booked' => $booked,
            'overall' =>$overall,
            'summary' => $statusCounts,
            'server_date' => Carbon::now()->toIso8601String(),
            'message' => 'Details retrieved Successfully'
        ];

        return $this->sendResponse($result, 'Success', 100);

    }
    public function activeCheckIns(Request $request, $storeId): JsonResponse
    {
        // Get all active check ins for as of now

        // try {
            // Get PDO instance
            $pdo = DB::connection()->getPdo();

            // Call the procedure, passing MySQL session variable for the OUT parameter
            $stmt = $pdo->prepare('CALL PrepareRoomDataForCurrentSession(@p_message)');
            $stmt->execute();

            // Fetch the OUT parameter value from the session variable
            $result = $pdo->query('SELECT @p_message as message')->fetch(\PDO::FETCH_ASSOC);

            $message = $result['message'] ?? 'No message returned';

            // Return or process the message as needed
        // } catch (\Exception $e) {

        //     // return $this->sendResponse(['errorSSSS' => $e->getMessage()], 'Procedure execution failed.', 500);
        // }


        $store = DB::table('service_centers')->where('id', '=', $storeId)->first();
        // Get current active session id using the store id
        // $stockSessionId = StockSession::getActiveStockSession($storeId);

        $date = $request->date;
        if($date && $date != '' && $date != 'null'){
            $stockSession = DB::table('stock_sessions')->where('store_id', $storeId)->where('stock_date', $date)->first();
            if($stockSession){
                $stockSessionId = $stockSession->id;
            }else{
                $stockSessionId = StockSession::getActiveStockSession($storeId);
            }
        }else{
            $stockSessionId = StockSession::getActiveStockSession(3);
        };



        $details = DB::table('room_status_updates')
            ->join('lease_spaces as ls', 'room_status_updates.lease_space_id', '=', 'ls.id')
            ->join('lease_bookings as lb', 'room_status_updates.lease_booking_id', '=', 'lb.id','left')
            ->join('customers as c', 'lb.customer_id', '=', 'c.id','left')
            ->where('room_status_updates.status_date', '=', $date)
            ->where('room_status_updates.status', '=', 'occupied')
            ->select('room_status_updates.*','ls.name as space_name','lb.customer_id','c.name as customer_name','c.phone as customer_phone','lb.rate as rate','lb.id as booking_id')
            ->orderBy('ls.name')
            ->get();

        $vacant = DB::table('room_status_updates')
            ->join('lease_spaces as ls', 'room_status_updates.lease_space_id', '=', 'ls.id')
            ->join('lease_bookings as lb', 'room_status_updates.lease_booking_id', '=', 'lb.id','left')
            ->join('customers as c', 'lb.customer_id', '=', 'c.id','left')
            ->where('room_status_updates.status_date', '=', $date) 
            ->where('room_status_updates.status', '=', 'available')
            ->select('room_status_updates.*','ls.name as space_name','lb.customer_id','c.name as customer_name','c.phone as customer_phone','lb.rate as rate','lb.id as booking_id')
            ->orderBy('ls.name')
            ->get();

        $booked = DB::table('room_status_updates')
            ->join('lease_spaces as ls', 'room_status_updates.lease_space_id', '=', 'ls.id')
            ->join('lease_bookings as lb', 'room_status_updates.lease_booking_id', '=', 'lb.id','left')
            ->join('customers as c', 'lb.customer_id', '=', 'c.id','left')
            ->where('room_status_updates.status_date', '=', $date)
            ->where('room_status_updates.status', '=', 'reserved')
            ->select('room_status_updates.*','ls.name as space_name','lb.customer_id','c.name as customer_name','c.phone as customer_phone','lb.rate as rate','lb.id as booking_id')
            ->orderBy('ls.name')
            ->get();

        $overall = DB::table('room_status_updates')
            ->join('lease_spaces as ls', 'room_status_updates.lease_space_id', '=', 'ls.id')
            ->join('lease_bookings as lb', 'room_status_updates.lease_booking_id', '=', 'lb.id','left')
            ->join('customers as c', 'lb.customer_id', '=', 'c.id','left')
            ->where('status_date', '=', $date)
            ->select('room_status_updates.*','ls.name as space_name','lb.customer_id','c.name as customer_name','c.phone as customer_phone','lb.rate as rate','lb.id as booking_id')
            ->orderBy('ls.name')
            ->get();

        $statusCounts = DB::table('room_status_updates as ls')
            ->select('ls.status', DB::raw('COUNT(*) as count'))
            ->where('ls.status_date', '=', $date)
            ->groupBy('ls.status')
            ->orderBy('ls.status')
            ->get();


        $result = [
            'status' => 100,
//            'details' => $details,
//            'vacant' => $vacant,
//            'booked' => $booked,
            'overall' =>$overall,
            'summary' => $statusCounts,
            'server_date' => Carbon::now()->toIso8601String(),
            'message' => 'Details retrieved Successfully'
        ];

        return $this->sendResponse($result, 'Success', 100);

    }
    public function checkedInCustomers(Request $request, $storeId): JsonResponse
    {
        //get all lease types

        $leaseTypes = DB::table('vw_active_check_ins')
            ->get();

        return $this->sendResponse($leaseTypes, 'Lease spaces retrieved successfully', 100);

    }

    public function checkOut(Request $request): JsonResponse
    {
        //Save check_out_at in lease_booking_details table
        $checkOut = DB::table('lease_booking_details')
            ->where('booking_id', '=', $request->booking_id);
        DB::beginTransaction();

        if ($checkOut->update(['check_out_date' => Carbon::now(), 'status' => 'CHECKED OUT'])) {

//            if flag == 1, add additional bill
            $order = DB::table('orders')->where('lease_id', '=', $request->booking_id)->first();
            $sale = DB::table('sales')->where('order_id', '=', $order->id)->first();

            if ($sale->payment_status == 'FULL') {
//                Update sales table to set payment status to 'PARTIALLY PAID'
                $sl = Sales::find($sale->id);
                $sl->update(['payment_status' => 'PARTIAL']);
//                $sale->update(['payment_status' => 'PARTIAL']);
            }

//            Prepare and add additional bill
            $booking = DB::table('lease_bookings')->where('id', '=', $request->booking_id)->first();

            // Update lease_bookings status to 'COMPLETED '
            $booking->update(['status' => 'completed']);
                
            $quantity = 0;

            if ($request->flag == 1) {
                $quantity = 0.5;
            } else if ($request->flag == 2) {
                $quantity = 1;
            }

            $stockSession = DB::table('stock_sessions')->where('store_id', $request->store_id)->whereNot('status', 'VERIFIED')->first();
            $saleDetailsItems = [
                'sale_id' => $sale->id,
                'product_id' => 249,
                'quantity' => $quantity,
                'unit_price' => $booking->rate,
                'subtotal' => $booking->rate * $quantity,
                'created_by' => $request->created_by,
                'discount_rate' => 0,
                'store_id' => $request->store_id,
                'description' => 'Additional Bill IRO Late Check Out above 10:30',
                'stock_session_id' => $stockSession ? $stockSession->id : 0,
            ];


            $orderDetailsItems = [
                'order_id' => $sale->order_id,
                'product_id' => 249,
                'quantity' => $quantity,
                'unit_price' => $booking->rate,
                'subtotal' => $booking->rate * $quantity,
                'created_by' => $request->created_by,
                'discount_rate' => 0,
                'description' => 'Additional Bill IRO Late Check Out above 10:30',
            ];

            if ($quantity > 0) {
                $modelSaleDetails = new SaleDetails();
                if ($modelSaleDetails->fill($saleDetailsItems)->save()) {

                    $saleRow = Sales::find($sale->id);
                    $saleRow->total_amount = $sale->total_amount + ($booking->rate * $quantity);

                    $saleUpdates = [
                        'total_amount' => $sale->total_amount + ($booking->rate * $quantity),
                        'updated_by' => $request->created_by
                    ];

                    if ($saleRow->update($saleUpdates)) {
                        $modelOrderDetails = new OrderDetails();
                        if ($modelOrderDetails->fill($orderDetailsItems)->save()) {
                            $orderModel = Orders::find($sale->order_id);
                            $orderModel->total_amount = $sale->total_amount + ($booking->rate * $quantity);

                            $orderUpdates = [
                                'total_amount' => $sale->total_amount + ($booking->rate * $quantity),
                                'updated_by' => $request->created_by
                            ];

                            if ($orderModel->update($orderUpdates)) {
                                $date = Carbon::now();
                                $parsedDate = Carbon::parse($date);

                                try {
                                    $status = LeaseSpace::updateStatus($booking->lease_space_id, 'CLEANING', $parsedDate, $parsedDate, $request->created_by, 2,$request->booking_id,$stockSession ? $stockSession->id : 0);
                                }catch (\Exception $ex){}
                                DB::commit();
                                $result = [
                                    'status' => 100,
                                    'message' => 'Additional Bill Posted Successfully'
                                ];
                                return $this->sendResponse($result, 'Request retrieved Successfully', 100);


                            } else {
                                DB::rollBack();
                                $result = [
                                    'status' => 103,
                                    'message' => 'Could not update order'
                                ];

                                return $this->sendResponse($result, 'Request retrieved Successfully', 100);
                            }
                        } else {
                            DB::rollBack();
                            $result = [
                                'status' => 103,
                                'message' => 'Could not add order details'
                            ];

                            return $this->sendResponse($result, 'Request retrieved Successfully', 100);
                        }
                    } else {
                        DB::rollBack();
                        $result = [
                            'status' => 103,
                            'message' => 'Could not update sale'
                        ];

                        return $this->sendResponse($result, 'Request retrieved Successfully', 100);
                    }

                } else {
                    DB::rollBack();
                    $result = [
                        'status' => 103,
                        'message' => 'Could not add sale details'
                    ];

                    return $this->sendResponse($result, 'Request retrieved Successfully', 100);
                }
            } else {
                DB::commit();
                $result = [
                    'status' => 100,
                    'message' => 'Check out Posted Successfully'
                ];
                return $this->sendResponse($result, 'Request retrieved Successfully', 100);

            }


        } else {
            $result = [
                'status' => 104,
                'message' => 'Check Out Failed'
            ];
            return $this->sendResponse($result, 'Failed', 104);

        }

    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        //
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
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        //
    }

    // public function getBookingDetails($leaseBookingId): JsonResponse
    // {
    //     try {
    //         // Get the booking to find the store_id
    //         $booking = DB::table('lease_bookings')
    //             ->where('id', $leaseBookingId)
    //             ->first();
            
    //         if (!$booking) {
    //             return $this->sendResponse([
    //                 'status' => 404,
    //                 'message' => 'Lease booking not found'
    //             ], 'Lease booking not found', 404);
    //         }
            
    //         // Get current active stock session date for the booking's store
    //         $currentStockSession = DB::table('stock_sessions')
    //             ->where('store_id', $booking->store_id)
    //             ->where('status', 'UNVERIFIED')
    //             ->first();
            
    //         $currentStockDate = $currentStockSession ? $currentStockSession->stock_date : now()->toDateString();

    //         // Get booking details with joined data
    //         $bookingDetails = DB::table('room_booking_details as rbd')
    //             ->join('lease_bookings as lb', 'rbd.lease_booking_id', '=', 'lb.id')
    //             ->join('lease_spaces as ls', 'rbd.lease_space_id', '=', 'ls.id')
    //             ->join('lease_service_types as lst', 'ls.lease_service_type_id', '=', 'lst.id')
    //             ->join('customers as c', 'lb.customer_id', '=', 'c.id')
    //             ->join('companies as cn', 'c.company_id', '=', 'cn.id','left')
    //             ->join('service_centers as sc', 'lb.store_id', '=', 'sc.id')
    //             ->select([
    //                 // Room booking details
    //                 'rbd.id',
    //                 'rbd.lease_booking_id',
    //                 'rbd.lease_space_id',
    //                 'rbd.booking_date',
    //                 'rbd.night_number',
    //                 'rbd.status',
    //                 'rbd.rate',
    //                 DB::raw('lb.reference as notes'),
    //                 'rbd.created_at',
    //                 'rbd.updated_at',
                    
    //                 // Lease booking info
    //                 'lb.reference',
    //                 'lb.start_date',
    //                 'lb.end_date',
    //                 'lb.quantity',
    //                 'lb.total_price',
    //                 'lb.notes as booking_notes',
    //                 'lb.status as booking_status',
                    
    //                 // Lease space info
    //                 'ls.name as space_name',
    //                 'ls.description as space_description',
    //                 'ls.rate as space_rate',
                    
    //                 // Lease service type info
    //                 'lst.name as service_type_name',
    //                 'lst.billing_type',
    //                 'lst.category',
                    
    //                 // Customer info
    //                 'c.name as customer_name',
    //                 'c.phone as customer_phone',
    //                 'c.email as customer_email',
    //                 'cn.name as company',

    //                 // Store info
    //                 'sc.name as store_name'
    //             ])
    //             ->where('rbd.lease_booking_id', $leaseBookingId)
    //             ->orderBy('rbd.booking_date', 'asc')
    //             ->orderBy('rbd.night_number', 'asc')
    //             ->get();

    //         if ($bookingDetails->isEmpty()) {
    //             return $this->sendResponse([
    //                 'status' => 104,
    //                 'message' => 'No booking details found for this lease booking ID',
    //                 'booking_details' => []
    //             ], 'No booking details found', 104);
    //         }

    //         // Add editable flag to each booking detail
    //         $bookingDetails = $bookingDetails->map(function ($detail) use ($currentStockDate) {
    //             $detail->editable = false;
                
    //             // Convert dates to Carbon instances for proper comparison
    //             $bookingDate = \Carbon\Carbon::parse($detail->booking_date)->startOfDay();
    //             $stockDate = \Carbon\Carbon::parse($currentStockDate)->startOfDay();
                
    //             // Check if status is 'booked' or 'checked-in' and booking date >= current stock date
    //             if (in_array($detail->status, ['booked', 'checked-in']) && 
    //                 $bookingDate->gte($stockDate)) {
    //                 $detail->editable = true;
    //             }
                
    //             // Add current stock date for reference
    //             $detail->current_stock_date = $currentStockDate;
                
    //             return $detail;
    //         });

    //         // Get deposits for this booking
    //         $deposits = DB::table('room_booking_deposits as rbd')
    //             ->join('stock_sessions as ss', 'rbd.stock_session_id', '=', 'ss.id')
    //             ->join('payment_modes as pm', 'rbd.payment_mode_id', '=', 'pm.id')
    //             ->join('users as creator', 'rbd.created_by', '=', 'creator.id')
    //             ->leftJoin('users as updater', 'rbd.updated_by', '=', 'updater.id')
    //             ->select([
    //                 'rbd.id',
    //                 'rbd.lease_booking_id',
    //                 'rbd.stock_session_id',
    //                 'rbd.payment_mode_id',
    //                 'rbd.amount',
    //                 'rbd.description',
    //                 'rbd.status',
    //                 'rbd.created_at',
    //                 'rbd.updated_at',
    //                 'creator.first_name as created_by_name',
    //                 'creator.last_name as created_by_last_name',
    //                 'updater.first_name as updated_by_name',
    //                 'updater.last_name as updated_by_last_name',
    //                 'ss.stock_date as session_date',
    //                 'pm.name as payment_mode_name'
    //             ])
    //             ->where('rbd.lease_booking_id', $leaseBookingId)
    //             ->orderBy('rbd.created_at', 'desc')
    //             ->get();

    //         // Calculate deposit totals
    //         $totalDeposits = $deposits->sum('amount');
    //         $pendingDeposits = $deposits->where('status', 'pending')->sum('amount');
    //         $allocatedDeposits = $deposits->where('status', 'allocated')->sum('amount');
    //         $refundedDeposits = $deposits->where('status', 'refunded')->sum('amount');

    //         // Get summary information
    //         $summary = [
    //             'total_nights' => $bookingDetails->count(),
    //             'total_amount' => $bookingDetails->sum('rate'),
    //             'checked_in_nights' => $bookingDetails->where('status', 'checked-in')->count(),
    //             'booked_nights' => $bookingDetails->where('status', 'booked')->count(),
    //             'editable_nights' => $bookingDetails->where('editable', true)->count(),
    //             'non_editable_nights' => $bookingDetails->where('editable', false)->count(),
    //             'current_stock_date' => $currentStockDate,
    //             'booking_period' => [
    //                 'start_date' => $bookingDetails->first()->start_date,
    //                 'end_date' => $bookingDetails->first()->end_date,
    //                 'nights' => $bookingDetails->count()
    //             ],
    //             'customer_info' => [
    //                 'name' => $bookingDetails->first()->customer_name,
    //                 'phone' => $bookingDetails->first()->customer_phone,
    //                 'email' => $bookingDetails->first()->customer_email,
    //                 'company_name' => $bookingDetails->first()->company,
    //             ],
    //             'space_info' => [
    //                 'name' => $bookingDetails->first()->space_name,
    //                 'service_type' => $bookingDetails->first()->service_type_name,
    //                 'billing_type' => $bookingDetails->first()->billing_type,
    //                 'category' => $bookingDetails->first()->category,
    //                 'lease_space_id' => $bookingDetails->first()->lease_space_id,
    //                 'spaceId' => $bookingDetails->first()->lease_space_id,
    //             ],
    //             'deposits_summary' => [
    //                 'total_deposits' => $totalDeposits,
    //                 'pending_deposits' => $pendingDeposits,
    //                 'allocated_deposits' => $allocatedDeposits,
    //                 'refunded_deposits' => $refundedDeposits,
    //                 'total_deposits_count' => $deposits->count(),
    //                 'remaining_balance' => $bookingDetails->sum('rate') - $allocatedDeposits
    //             ]
    //         ];

    //         return $this->sendResponse([
    //             'status' => 100,
    //             'message' => 'Booking details retrieved successfully',
    //             'booking_details' => $bookingDetails,
    //             'deposits' => $deposits,
    //             'summary' => $summary
    //         ], 'Booking details retrieved successfully', 100);

    //     } catch (\Exception $e) {
    //         return $this->sendResponse([
    //             'status' => 500,
    //             'message' => 'Error retrieving booking details',
    //             'error' => $e->getMessage()
    //         ], 'Error retrieving booking details', 500);
    //     }
    // }

    public function getBookingDetails($leaseBookingId): JsonResponse
    {
        try {
            // Get the booking to find the store_id
            $booking = DB::table('lease_bookings')
                ->where('id', $leaseBookingId)
                ->first();

            if (! $booking) {
                return $this->sendResponse([
                    'status' => 404,
                    'message' => 'Lease booking not found',
                ], 'Lease booking not found', 404);
            }

            // Get current active stock session date for the booking's store
            $currentStockSession = DB::table('stock_sessions')
                ->where('store_id', $booking->store_id)
                ->where('status', 'UNVERIFIED')
                ->first();

            $currentStockDate = $currentStockSession ? $currentStockSession->stock_date : now()->toDateString();

            // Get booking details with joined data
            $bookingDetails = DB::table('room_booking_details as rbd')
                ->join('lease_bookings as lb', 'rbd.lease_booking_id', '=', 'lb.id')
                ->join('lease_spaces as ls', 'rbd.lease_space_id', '=', 'ls.id')
                ->join('lease_service_types as lst', 'ls.lease_service_type_id', '=', 'lst.id')
                ->join('customers as c', 'lb.customer_id', '=', 'c.id')
                ->join('companies as cn', 'c.company_id', '=', 'cn.id', 'left')
                ->join('service_centers as sc', 'lb.store_id', '=', 'sc.id')
                ->select([
                    // Room booking details
                    'rbd.id',
                    'rbd.lease_booking_id',
                    'rbd.lease_space_id',
                    'rbd.booking_date',
                    'rbd.night_number',
                    'rbd.status',
                    'rbd.rate',
                    DB::raw('lb.reference as notes'),
                    'rbd.created_at',
                    'rbd.updated_at',

                    // Lease booking info
                    'lb.reference',
                    'lb.start_date',
                    'lb.end_date',
                    'lb.quantity',
                    'lb.total_price',
                    'lb.notes as booking_notes',
                    'lb.status as booking_status',

                    // Lease space info
                    'ls.name as space_name',
                    'ls.description as space_description',
                    'ls.rate as space_rate',

                    // Lease service type info
                    'lst.name as service_type_name',
                    'lst.billing_type',
                    'lst.category',

                    // Customer info
                    'c.name as customer_name',
                    'c.phone as customer_phone',
                    'c.email as customer_email',
                    'cn.name as company',

                    // Store info
                    'sc.name as store_name',
                ])
                ->where('rbd.lease_booking_id', $leaseBookingId)
                ->orderBy('rbd.booking_date', 'asc')
                ->orderBy('rbd.night_number', 'asc')
                ->get();

            if ($bookingDetails->isEmpty()) {
                return $this->sendResponse([
                    'status' => 104,
                    'message' => 'No booking details found for this lease booking ID',
                    'booking_details' => [],
                ], 'No booking details found', 104);
            }

            // Add editable flag to each booking detail
            $bookingDetails = $bookingDetails->map(function ($detail) use ($currentStockDate) {
                $detail->editable = false;

                // Convert dates to Carbon instances for proper comparison
                $bookingDate = \Carbon\Carbon::parse($detail->booking_date)->startOfDay();
                $stockDate = \Carbon\Carbon::parse($currentStockDate)->startOfDay();

                // Check if status is 'booked' or 'checked-in' and booking date >= current stock date
                if (in_array($detail->status, ['booked', 'checked-in']) &&
                    $bookingDate->gte($stockDate)) {
                    $detail->editable = true;
                }

                // Add current stock date for reference
                $detail->current_stock_date = $currentStockDate;

                return $detail;
            });

            // Get deposits for this booking
            $deposits = DB::table('room_booking_deposits as rbd')
                ->join('stock_sessions as ss', 'rbd.stock_session_id', '=', 'ss.id')
                ->join('payment_modes as pm', 'rbd.payment_mode_id', '=', 'pm.id')
                ->join('users as creator', 'rbd.created_by', '=', 'creator.id')
                ->leftJoin('users as updater', 'rbd.updated_by', '=', 'updater.id')
                ->select([
                    'rbd.id',
                    'rbd.lease_booking_id',
                    'rbd.stock_session_id',
                    'rbd.payment_mode_id',
                    'rbd.amount',
                    'rbd.description',
                    'rbd.status',
                    'rbd.created_at',
                    'rbd.updated_at',
                    'creator.first_name as created_by_name',
                    'creator.last_name as created_by_last_name',
                    'updater.first_name as updated_by_name',
                    'updater.last_name as updated_by_last_name',
                    'ss.stock_date as session_date',
                    'pm.name as payment_mode_name',
                ])
                ->where('rbd.lease_booking_id', $leaseBookingId)
                ->orderBy('rbd.created_at', 'desc')
                ->get();

            // Other bills (sale line items on this lease, excluding product_id 3 — e.g. room night product)
            $otherBills = DB::table('vw_sale_item_details')
                ->where('lease_id', '=', $leaseBookingId)
                ->whereNot('product_id', '=', 3)
                ->orderBy('id', 'desc')
                ->get();

            // Calculate deposit totals
            $totalDeposits = $deposits->sum('amount');
            $pendingDeposits = $deposits->where('status', 'pending')->sum('amount');
            $allocatedDeposits = $deposits->where('status', 'allocated')->sum('amount');
            $refundedDeposits = $deposits->where('status', 'refunded')->sum('amount');

            $otherBillsTotal = (float) $otherBills->sum('subtotal');
            $otherBillsPaymentTotals = $otherBills->groupBy('payment_status')->map(function ($items) {
                return [
                    'line_count' => $items->count(),
                    'subtotal' => (float) $items->sum('subtotal'),
                ];
            })->all();

            // Get summary information
            $summary = [
                'total_nights' => $bookingDetails->count(),
                'total_amount' => $bookingDetails->sum('rate'),
                'checked_in_nights' => $bookingDetails->where('status', 'checked-in')->count(),
                'booked_nights' => $bookingDetails->where('status', 'booked')->count(),
                'editable_nights' => $bookingDetails->where('editable', true)->count(),
                'non_editable_nights' => $bookingDetails->where('editable', false)->count(),
                'current_stock_date' => $currentStockDate,
                'booking_period' => [
                    'start_date' => $bookingDetails->first()->start_date,
                    'end_date' => $bookingDetails->first()->end_date,
                    'nights' => $bookingDetails->count(),
                ],
                'customer_info' => [
                    'name' => $bookingDetails->first()->customer_name,
                    'phone' => $bookingDetails->first()->customer_phone,
                    'email' => $bookingDetails->first()->customer_email,
                    'company_name' => $bookingDetails->first()->company,
                ],
                'space_info' => [
                    'name' => $bookingDetails->first()->space_name,
                    'service_type' => $bookingDetails->first()->service_type_name,
                    'billing_type' => $bookingDetails->first()->billing_type,
                    'category' => $bookingDetails->first()->category,
                    'lease_space_id' => $bookingDetails->first()->lease_space_id,
                    'spaceId' => $bookingDetails->first()->lease_space_id,
                ],
                'deposits_summary' => [
                    'total_deposits' => $totalDeposits,
                    'pending_deposits' => $pendingDeposits,
                    'allocated_deposits' => $allocatedDeposits,
                    'refunded_deposits' => $refundedDeposits,
                    'total_deposits_count' => $deposits->count(),
                    'remaining_balance' => $bookingDetails->sum('rate') - $allocatedDeposits,
                ],
                'other_bills_summary' => [
                    'total_amount' => $otherBillsTotal,
                    'line_items_count' => $otherBills->count(),
                    'distinct_orders' => $otherBills->pluck('order_id')->filter()->unique()->count(),
                    'by_payment_status' => $otherBillsPaymentTotals,
                ],
            ];

            return $this->sendResponse([
                'status' => 100,
                'message' => 'Booking details retrieved successfully',
                'booking_details' => $bookingDetails,
                'deposits' => $deposits,
                'other_bills' => $otherBills,
                'summary' => $summary,
            ], 'Booking details retrieved successfully', 100);

        } catch (\Exception $e) {
            return $this->sendResponse([
                'status' => 500,
                'message' => 'Error retrieving booking details',
                'error' => $e->getMessage(),
            ], 'Error retrieving booking details', 500);
        }
    }
    public function dailyBookingCheckin(Request $request): JsonResponse
    {
        try {
            // Validate request
            $request->validate([
                'detail_ids' => 'required|array',
                'detail_ids.*' => 'integer|exists:room_booking_details,id'
            ]);

            $detailIds = $request->detail_ids;
            $updatedBy = auth()->id(); // Get authenticated user ID from token
            $welcomeBookings = [];
            try {
                $welcomeBookings = BookingStaySms::firstCheckInBookings($detailIds);
            } catch (Throwable $exception) {
                Log::warning('Welcome SMS bookings could not be selected', [
                    'error' => $exception->getMessage(),
                ]);
            }

            // Simple update: change status to checked-in for the selected IDs
            $updatedCount = DB::table('room_booking_details')
                ->whereIn('id', $detailIds)
                ->update([
                    'status' => 'checked-in',
                    'notes' => DB::raw("CONCAT(COALESCE(notes, ''), ' | Checked-in via daily check-in process on ', NOW())"),
                    'updated_at' => now()
                ]);

            // Execute stored procedure for each checked-in booking detail
            $procedureResults = [];
            foreach ($detailIds as $detailId) {
                try {
                    // Call the stored procedure
                    $result = DB::select('CALL sp_create_lease_with_order(?, ?, ?, @p_status, @p_message)', [
                        $detailId,
                        $updatedBy,
                        'Daily check-in process'
                    ]);

                    // Get the OUT parameters
                    $statusResult = DB::select('SELECT @p_status as status, @p_message as message');
                    $status = $statusResult[0]->status ?? 500;
                    $message = $statusResult[0]->message ?? 'Unknown error';

                    $procedureResults[] = [
                        'detail_id' => $detailId,
                        'status' => $status,
                        'message' => $message
                    ];

                } catch (\Exception $procException) {
                    $procedureResults[] = [
                        'detail_id' => $detailId,
                        'status' => 500,
                        'message' => 'Procedure execution failed: ' . $procException->getMessage()
                    ];
                }
            }

            // Get updated booking details for response
            $updatedDetails = DB::table('room_booking_details as rbd')
                ->join('lease_bookings as lb', 'rbd.lease_booking_id', '=', 'lb.id')
                ->join('lease_spaces as ls', 'rbd.lease_space_id', '=', 'ls.id')
                ->join('customers as c', 'lb.customer_id', '=', 'c.id')
                ->select([
                    'rbd.id',
                    'rbd.lease_booking_id',
                    'rbd.lease_space_id',
                    'rbd.booking_date',
                    'rbd.night_number',
                    'rbd.status',
                    'rbd.rate',
                    'rbd.notes',
                    'rbd.updated_at',
                    'lb.reference',
                    'ls.name as space_name',
                    'c.name as customer_name'
                ])
                ->whereIn('rbd.id', $detailIds)
                ->get();

            BookingStaySms::sendWelcomes($welcomeBookings, $updatedBy);

            return $this->sendResponse([
                'status' => 100,
                'message' => 'Daily booking check-in completed successfully',
                'updated_count' => $updatedCount,
                'updated_details' => $updatedDetails,
                'processed_ids' => $detailIds,
                'updated_by' => $updatedBy,
                'procedure_results' => $procedureResults
            ], 'Daily booking check-in completed successfully', 100);

        } catch (\Illuminate\Validation\ValidationException $e) {
            return $this->sendResponse([
                'status' => 400,
                'message' => 'Validation failed',
                'errors' => $e->errors()
            ], 'Validation failed', 400);

        } catch (\Exception $e) {
            return $this->sendResponse([
                'status' => 500,
                'message' => 'Error processing daily booking check-in',
                'error' => $e->getMessage()
            ], 'Error processing daily booking check-in', 500);
        }
    }

    /**
     * Cancel booking details
     */
    public function cancelBookingDetails(Request $request): JsonResponse
    {
        try {
            // Validate request
            $request->validate([
                'detail_ids' => 'required|array',
                'detail_ids.*' => 'integer|exists:room_booking_details,id',
                'cancel_reason' => 'nullable|string|max:500'
            ]);

            $detailIds = $request->detail_ids;
            $cancelReason = $request->cancel_reason ?? 'No reason provided';
            $cancelledBy = auth()->id(); // Get authenticated user ID from token

            // Convert array to comma-separated string
            $detailIdsString = implode(',', $detailIds);

            // Execute stored procedure
            try {
                $result = DB::select('CALL sp_cancel_booking_details(?, ?, ?, @p_status, @p_message)', [
                    $detailIdsString,
                    $cancelledBy,
                    $cancelReason
                ]);

                // Get the OUT parameters
                $statusResult = DB::select('SELECT @p_status as status, @p_message as message');
                $status = $statusResult[0]->status ?? 500;
                $message = $statusResult[0]->message ?? 'Unknown error';

                if ($status == 100) {
                    return $this->sendResponse([
                        'status' => 100,
                        'message' => $message,
                        'cancelled_ids' => $detailIds,
                        'cancelled_by' => $cancelledBy,
                        'cancel_reason' => $cancelReason
                    ], 'Booking details cancelled successfully', 100);
                } else {
                    return $this->sendResponse([
                        'status' => $status,
                        'message' => $message,
                        'cancelled_ids' => $detailIds
                    ], 'Cancellation failed', $status);
                }

            } catch (\Exception $procException) {
                return $this->sendResponse([
                    'status' => 500,
                    'message' => 'Procedure execution failed: ' . $procException->getMessage(),
                    'cancelled_ids' => $detailIds
                ], 'Procedure execution failed', 500);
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
                'message' => 'Error processing booking cancellation',
                'error' => $e->getMessage()
            ], 'Error processing booking cancellation', 500);
        }
    }

    /**
     * Check room availability for a given date range
     */
    public function checkRoomAvailability(Request $request): JsonResponse
    {
        try {
            // Validate request
            $request->validate([
                'lease_space_id' => 'required|integer|exists:lease_spaces,id',
//                'from_date' => 'required|date|after_or_equal:today',
                'to_date' => 'required|date|after:from_date',
                'exclude_booking_id' => 'nullable|integer|exists:lease_bookings,id'
            ]);

            $leaseSpaceId = $request->lease_space_id;
            $fromDate = $request->from_date;
            $toDate = $request->to_date;
            $excludeBookingId = $request->exclude_booking_id;

            // Get conflicting bookings for the date range
            $conflictingBookings = DB::table('room_booking_details as rbd')
                ->join('lease_bookings as lb', 'rbd.lease_booking_id', '=', 'lb.id')
                ->join('customers as c', 'lb.customer_id', '=', 'c.id')
                ->where('rbd.lease_space_id', $leaseSpaceId)
                ->where('rbd.status', '!=', 'cancelled')
                ->where(function($query) use ($fromDate, $toDate) {
                    $query->whereBetween('rbd.booking_date', [$fromDate, $toDate])
                          ->orWhere(function($subQuery) use ($fromDate, $toDate) {
                              $subQuery->where('rbd.booking_date', '<=', $fromDate)
                                      ->where('rbd.booking_date', '>=', $toDate);
                          });
                })
                ->when($excludeBookingId, function($query) use ($excludeBookingId) {
                    return $query->where('rbd.lease_booking_id', '!=', $excludeBookingId);
                })
                ->select([
                    'rbd.id',
                    'rbd.booking_date',
                    'rbd.status',
                    'rbd.rate',
                    'lb.id as booking_id',
                    'lb.reference',
                    'lb.start_date',
                    'lb.end_date',
                    'c.name as customer_name',
                    'c.phone as customer_phone',
                    'c.email as customer_email'
                ])
                ->orderBy('rbd.booking_date')
                ->get();

            // Check if room is available
            $isAvailable = $conflictingBookings->isEmpty();
            
            // Calculate availability details
            $totalDays = \Carbon\Carbon::parse($fromDate)->diffInDays(\Carbon\Carbon::parse($toDate));
            $conflictingDays = $conflictingBookings->count();
            $availableDays = $totalDays - $conflictingDays;

            // Get room information
            $roomInfo = DB::table('lease_spaces as ls')
                ->join('lease_service_types as lst', 'ls.lease_service_type_id', '=', 'lst.id')
                ->where('ls.id', $leaseSpaceId)
                ->select([
                    'ls.id',
                    'ls.name',
                    'ls.description',
                    'ls.rate',
                    'lst.name as service_type',
                    'lst.category',
                    'lst.billing_type'
                ])
                ->first();

            // Prepare response
            $response = [
                'status' => 100,
                'is_available' => $isAvailable,
                'room_info' => $roomInfo,
                'date_range' => [
                    'from_date' => $fromDate,
                    'to_date' => $toDate,
                    'total_days' => $totalDays
                ],
                'availability_summary' => [
                    'total_days' => $totalDays,
                    'available_days' => $availableDays,
                    'conflicting_days' => $conflictingDays,
                    'availability_percentage' => $totalDays > 0 ? round(($availableDays / $totalDays) * 100, 2) : 0
                ],
                'conflicting_bookings' => $conflictingBookings,
                'message' => $isAvailable ? 'Room is available for the specified date range' : 'Room has conflicting bookings'
            ];

            return $this->sendResponse($response, 'Room availability checked successfully', 100);

        } catch (\Illuminate\Validation\ValidationException $e) {
            return $this->sendResponse([
                'status' => 400,
                'message' => 'Validation failed',
                'errors' => $e->errors()
            ], 'Validation failed', 400);

        } catch (\Exception $e) {
            return $this->sendResponse([
                'status' => 500,
                'message' => 'Error checking room availability',
                'error' => $e->getMessage()
            ], 'Error checking room availability', 500);
        }
    }

    /**
     * Extend booking details with new date range
     */
    public function extendBookingDetails(Request $request): JsonResponse
    {
        try {
            // Validate request
            $request->validate([
                'lease_booking_id' => 'required|integer|exists:lease_bookings,id',
                'lease_space_id' => 'required|integer|exists:lease_spaces,id',
                'start_date' => 'required|date|after_or_equal:today',
                'end_date' => 'required|date|after:start_date'
            ]);

            $leaseBookingId = $request->lease_booking_id;
            $leaseSpaceId = $request->lease_space_id;
            $startDate = $request->start_date;
            $endDate = $request->end_date;
            $createdBy = auth()->id(); // Get authenticated user ID from token

            // Get the original booking to validate and get necessary details
            $originalBooking = DB::table('lease_bookings')
                ->where('id', $leaseBookingId)
                ->first();

            if (!$originalBooking) {
                return $this->sendResponse([
                    'status' => 404,
                    'message' => 'Original booking not found'
                ], 'Original booking not found', 404);
            }

            // Check if the lease space matches the original booking
            if ($originalBooking->lease_space_id != $leaseSpaceId) {
                return $this->sendResponse([
                    'status' => 400,
                    'message' => 'Lease space ID does not match the original booking'
                ], 'Lease space ID mismatch', 400);
            }

            // Check room availability for the new date range
            $conflictingBookings = DB::table('room_booking_details as rbd')
                ->where('rbd.lease_space_id', $leaseSpaceId)
                ->where('rbd.status', '!=', 'cancelled')
                ->where(function($query) use ($startDate, $endDate) {
                    $query->whereBetween('rbd.booking_date', [$startDate, $endDate])
                          ->orWhere(function($subQuery) use ($startDate, $endDate) {
                              $subQuery->where('rbd.booking_date', '<=', $startDate)
                                      ->where('rbd.booking_date', '>=', $endDate);
                          });
                })
                ->where('rbd.lease_booking_id', '!=', $leaseBookingId) // Exclude current booking
                ->count();

            if ($conflictingBookings > 0) {
                return $this->sendResponse([
                    'status' => 409,
                    'message' => 'Room is not available for the specified date range'
                ], 'Room not available', 409);
            }

            // Calculate the number of nights
            $startCarbon = \Carbon\Carbon::parse($startDate);
            $endCarbon = \Carbon\Carbon::parse($endDate);
            $numberOfNights = $startCarbon->diffInDays($endCarbon);

            // Get the current highest night number for this booking
            $maxNightNumber = DB::table('room_booking_details')
                ->where('lease_booking_id', $leaseBookingId)
                ->max('night_number') ?? 0;

            // Prepare booking details to insert
            $bookingDetailsToInsert = [];
            $currentDate = $startCarbon->copy();

            for ($i = 1; $i <= $numberOfNights; $i++) {
                $bookingDetailsToInsert[] = [
                    'lease_booking_id' => $leaseBookingId,
                    'lease_space_id' => $leaseSpaceId,
                    'booking_date' => $currentDate->format('Y-m-d'),
                    'night_number' => $maxNightNumber + $i,
                    'status' => 'booked',
                    'rate' => $originalBooking->rate,
                    'notes' => 'Extended booking',
                    'created_at' => now(),
                    'updated_at' => now()
                ];
                $currentDate->addDay();
            }

            // Insert the new booking details
            $insertedCount = DB::table('room_booking_details')->insert($bookingDetailsToInsert);

            if ($insertedCount > 0) {
                // Update the original booking's end date and total price
                $totalAdditionalAmount = $numberOfNights * $originalBooking->rate;
                $newTotalPrice = $originalBooking->total_price + $totalAdditionalAmount;

                DB::table('lease_bookings')
                    ->where('id', $leaseBookingId)
                    ->update([
                        'end_date' => $endDate,
                        'total_price' => $newTotalPrice,
                        'quantity' => DB::raw('quantity + ' . $numberOfNights),
                        'updated_by' => $createdBy,
                        'updated_at' => now()
                    ]);

                // Get the newly created booking details for response
                $newBookingDetails = DB::table('room_booking_details as rbd')
                    ->join('lease_bookings as lb', 'rbd.lease_booking_id', '=', 'lb.id')
                    ->join('lease_spaces as ls', 'rbd.lease_space_id', '=', 'ls.id')
                    ->join('customers as c', 'lb.customer_id', '=', 'c.id')
                    ->select([
                        'rbd.id',
                        'rbd.lease_booking_id',
                        'rbd.lease_space_id',
                        'rbd.booking_date',
                        'rbd.night_number',
                        'rbd.status',
                        'rbd.rate',
                        'rbd.notes',
                        'rbd.created_at',
                        'lb.reference',
                        'ls.name as space_name',
                        'c.name as customer_name'
                    ])
                    ->where('rbd.lease_booking_id', $leaseBookingId)
                    ->where('rbd.notes', 'Extended booking')
                    ->orderBy('rbd.booking_date')
                    ->get();

                return $this->sendResponse([
                    'status' => 100,
                    'message' => 'Booking extended successfully',
                    'extended_details' => [
                        'original_booking_id' => $leaseBookingId,
                        'lease_space_id' => $leaseSpaceId,
                        'start_date' => $startDate,
                        'end_date' => $endDate,
                        'nights_added' => $numberOfNights,
                        'additional_amount' => $totalAdditionalAmount,
                        'new_total_price' => $newTotalPrice,
                        'new_booking_details' => $newBookingDetails
                    ],
                    'created_by' => $createdBy
                ], 'Booking extended successfully', 100);
            } else {
                return $this->sendResponse([
                    'status' => 500,
                    'message' => 'Failed to create booking details'
                ], 'Failed to create booking details', 500);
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
                'message' => 'Error extending booking',
                'error' => $e->getMessage()
            ], 'Error extending booking', 500);
        }
    }

    /**
     * Check out a lease booking (mark as completed)
     */
    public function bookingCheckOut(Request $request): JsonResponse
    {
        try {
            // Validate request
            $request->validate([
                'lease_booking_id' => 'required|integer|exists:lease_bookings,id',
                'notes' => 'nullable|string|max:500'
            ]);

            $leaseBookingId = $request->lease_booking_id;
            $notes = $request->notes ?? 'No notes provided';
            $updatedBy = auth()->id(); // Get authenticated user ID from token

            // Get the booking to check current status
            $booking = DB::table('lease_bookings')
                ->where('id', $leaseBookingId)
                ->first();

            if (!$booking) {
                return $this->sendResponse([
                    'status' => 404,
                    'message' => 'Lease booking not found'
                ], 'Lease booking not found', 404);
            }

            // Check if booking is already completed
            if ($booking->status === 'completed') {
                return $this->sendResponse([
                    'status' => 400,
                    'message' => 'Booking is already completed'
                ], 'Booking already completed', 400);
            }

            // Get the first check-in date from room_booking_details
            $firstCheckInDate = DB::table('room_booking_details')
                ->where('lease_booking_id', $leaseBookingId)
                ->where('status', 'checked-in')
                ->orderBy('booking_date', 'asc')
                ->value('booking_date');

            // Update the booking status to completed with additional fields
            $updated = DB::table('lease_bookings')
                ->where('id', $leaseBookingId)
                ->update([
                    'status' => 'completed',
                    'check_in_date' => $firstCheckInDate,
                    'check_out_date' => now()->toDateString(),
                    'checked_out_by' => $updatedBy,
                    'updated_by' => $updatedBy,
                    'updated_at' => now()
                ]);

            // Update notes separately to avoid parameter binding issues
            if ($updated) {
                DB::table('lease_bookings')
                    ->where('id', $leaseBookingId)
                    ->update([
                        'notes' => DB::raw("CONCAT(COALESCE(notes, ''), ' | Checked out on ', NOW(), ' - ', '" . addslashes($notes) . "')")
                    ]);
            }

            if ($updated) {
                // Get updated booking details for response
                $updatedBooking = DB::table('lease_bookings as lb')
                    ->join('lease_spaces as ls', 'lb.lease_space_id', '=', 'ls.id')
                    ->join('customers as c', 'lb.customer_id', '=', 'c.id')
                    ->join('service_centers as sc', 'lb.store_id', '=', 'sc.id')
                    ->leftJoin('users as checked_out_user', 'lb.checked_out_by', '=', 'checked_out_user.id')
                    ->select([
                        'lb.id',
                        'lb.reference',
                        'lb.start_date',
                        'lb.end_date',
                        'lb.check_in_date',
                        'lb.check_out_date',
                        'lb.quantity',
                        'lb.rate',
                        'lb.total_price',
                        'lb.status',
                        'lb.notes',
                        'lb.checked_out_by',
                        'lb.updated_at',
                        'ls.name as space_name',
                        'c.name as customer_name',
                        'c.phone as customer_phone',
                        'c.email as customer_email',
                        'sc.name as store_name',
                        'checked_out_user.first_name as checked_out_by_name',
                        'checked_out_user.last_name as checked_out_by_last_name'
                    ])
                    ->where('lb.id', $leaseBookingId)
                    ->first();

                BookingStaySms::sendCheckout($leaseBookingId, $updatedBy);

                return $this->sendResponse([
                    'status' => 100,
                    'message' => 'Booking checked out successfully',
                    'booking' => $updatedBooking,
                    'checked_out_by' => $updatedBy,
                    'check_out_notes' => $notes
                ], 'Booking checked out successfully', 100);
            } else {
                return $this->sendResponse([
                    'status' => 500,
                    'message' => 'Failed to update booking status'
                ], 'Failed to update booking status', 500);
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
                'message' => 'Error checking out booking',
                'error' => $e->getMessage()
            ], 'Error checking out booking', 500);
        }
    }
}
