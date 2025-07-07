<?php

namespace App\Http\Controllers\lease;

use App\Http\Controllers\common\BaseController;
use App\Models\common\Approval;
use App\Models\DataValidation;
use App\Models\lease\LeaseBooking;
use App\Models\lease\LeaseBookingDetails;
use App\Models\lease\LeaseSpace;
use App\Models\stock\StockSession;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class LeaseBookingController extends BaseController
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        //
    }

    public function storeIndex($storeId, $leaseSpaceId): JsonResponse
    {
        //get all lease types

        $leaseTypes = DB::table('lease_bookings')
            ->join('lease_spaces', 'lease_spaces.id', '=', 'lease_bookings.lease_space_id')
            ->join('lease_service_types', 'lease_service_types.id', '=', 'lease_spaces.lease_service_type_id')
            ->join('customers', 'customers.id', '=', 'lease_bookings.customer_id')
            ->join('users', 'users.id', '=', 'lease_bookings.created_by')
            ->where('lease_bookings.lease_space_id', '=', $leaseSpaceId)
//            ->where('lease_bookings.store_id', '=', $storeId)
            ->whereIn('lease_bookings.status', ['active', 'pending', 'verified'])
            ->select(
                'lease_spaces.name as lease_space',
                'lease_service_types.name as lease_type',
                'lease_bookings.start_date',
                'lease_bookings.end_date',
                'lease_bookings.reference',
                'lease_bookings.notes',
                'lease_bookings.rate',
                'lease_bookings.status',
                'lease_bookings.id as booking_id',
                'lease_bookings.quantity',
                'lease_bookings.total_price',
                'customers.name as customer_name',
                'customers.phone as customer_phone',
                'customers.email as customer_email',
                'customers.id as customer_id',
                'lease_spaces.name',
                'lease_spaces.rate',
                'lease_spaces.id',
                DB::raw('CONCAT(users.first_name," ",users.last_name) as booked_by')
            )
            ->orderBy('lease_bookings.id', 'desc')
            ->get();

        return $this->sendResponse($leaseTypes, 'Lease spaces retrieved successfully', 100);

    }

    public function pendingBookings($storeId, $category, $status): JsonResponse
    {
        //get all lease types

        if ($status == 'all') {
            $status = ['pending', 'verified'];
        } else {
            $status = [$status];
        }
        $leaseTypes = DB::table('lease_bookings')
            ->join('lease_spaces', 'lease_spaces.id', '=', 'lease_bookings.lease_space_id')
            ->join('lease_service_types', 'lease_service_types.id', '=', 'lease_spaces.lease_service_type_id')
            ->join('customers', 'customers.id', '=', 'lease_bookings.customer_id')
            ->where('lease_service_types.category', '=', $category)
            ->where('lease_bookings.store_id', '=', $storeId)
            ->whereIn('lease_bookings.status',  $status)
            ->select(
                'lease_spaces.name as lease_space',
                'lease_service_types.name as lease_type',
                'lease_bookings.start_date',
                'lease_bookings.end_date',
                'lease_bookings.reference',
                'lease_bookings.notes',
                'lease_bookings.rate as discounted_rate',
                'lease_bookings.status',
                'lease_bookings.discount',
                'lease_bookings.price',
                'lease_bookings.status',
                'lease_bookings.id as booking_id',
                'lease_bookings.quantity',
                'lease_bookings.total_price',
                'customers.name as customer_name',
                'customers.phone as customer_phone',
                'customers.email as customer_email',
                'customers.id as customer_id',
                'lease_spaces.id',
                'lease_spaces.name',
                'lease_spaces.rate',
            )
            ->orderBy('lease_bookings.id', 'desc')
            ->get();

        return $this->sendResponse($leaseTypes, 'Lease spaces retrieved successfully', 100);

    }

    public function storeBookedSpaces($storeId): JsonResponse
    {
        //get all lease types

        $leaseTypes = DB::table('lease_spaces')
            ->join('lease_service_types', 'lease_spaces.lease_service_type_id', '=', 'lease_service_types.id')
            ->join('lease_bookings', 'lease_bookings.lease_space_id', 'lease_spaces.id')
            ->join('customers', 'customers.id', '=', 'lease_bookings.customer_id')
            ->select(
                'lease_service_types.name as lease_type',
                'lease_service_types.billing_type',
                'customers.name as customer_name',
                'customers.phone as customer_phone',
                'customers.email as customer_email',
                'lease_bookings.reference as reference',
                'lease_bookings.status as booking_status',
                DB::raw('CONCAT(lease_bookings.start_date," | ",lease_bookings.end_date) as description'),
                'lease_bookings.id as booking_id',
                'lease_spaces.id',
                'lease_spaces.name',
                'lease_spaces.rate')
            ->whereIn('lease_bookings.status', ['active'])
            ->where('lease_spaces.store_id', '=', $storeId)
            ->orderBy('lease_spaces.name', 'asc')
            ->get();

        return $this->sendResponse($leaseTypes, 'Lease spaces retrieved successfully', 100);

    }

    public function searchBookedSpaces($storeId, $searchItem): JsonResponse
    {
        // Get all lease types
        $leaseTypes = DB::table('lease_spaces')
            ->join('lease_service_types', 'lease_spaces.lease_service_type_id', '=', 'lease_service_types.id')
            ->join('lease_bookings', 'lease_bookings.lease_space_id', '=', 'lease_spaces.id')
            ->join('customers', 'customers.id', '=', 'lease_bookings.customer_id')
            ->select(
                'lease_service_types.name as lease_type',
                'lease_service_types.billing_type',
                'customers.name as customer_name',
                'customers.phone as customer_phone',
                'customers.email as customer_email',
                'lease_bookings.reference as reference',
                'lease_bookings.status as booking_status',
                'lease_spaces.id',
                'lease_spaces.name',
                'lease_spaces.rate',
            )
            ->where('lease_spaces.store_id', '=', $storeId)
            ->where(function ($query) use ($searchItem) {
                $query->where('lease_bookings.reference', 'like', '%' . $searchItem . '%')
                    ->orWhere('customers.name', 'like', '%' . $searchItem . '%');
            })
            ->orderBy('lease_bookings.id', 'desc')
            ->get();

        return $this->sendResponse($leaseTypes, 'Lease spaces retrieved successfully', 100);
    }

    public function bookingDiscountApprovals($id): JsonResponse
    {
        // Get all lease types
        $approvals = DB::table('approvals')
            ->join('lease_bookings', 'lease_bookings.id', '=', 'approvals.process_id')
            ->join('lease_spaces', 'lease_spaces.id', '=', 'lease_bookings.lease_space_id')
            ->join('lease_service_types', 'lease_service_types.id', '=', 'lease_spaces.lease_service_type_id')
            ->join('users', 'users.id', '=', 'approvals.created_by')
            ->where('approvals.process_name', '=', 'BOOKING DISCOUNT')
            ->where('approvals.process_id', '=', $id)
            ->select(
                'approvals.*',DB::raw('CONCAT(users.first_name," ",users.last_name) as approved_by'),
            )
            ->orderBy('approvals.id', 'desc')
            ->get();

        $result = ['approvals' => $approvals, 'message' => 'Booking Discount Approvals retrieved successfully', 'statusCode' => 100];

        return $this->sendResponse($result, 'Lease spaces retrieved successfully', 100);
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
        //Create function to store Lease type

        //Validate inputs using DataValidation model
        $validation = DataValidation::validate($request->all(),
            [
                'lease_space_id' => 'required|integer',
                'customer_id' => 'required|integer',
                'store_id' => 'required|integer',
                'start_date' => 'required',
                'end_date' => 'required',
                'quantity' => 'required|integer',
                'rate' => 'required|numeric',
                'total_price' => 'required|integer',
                'notes' => 'required|string',
                'created_by' => 'required|integer',
                'updated_by' => 'nullable'
            ]);
//        if not valid, return error messages
        if (!$validation['status']) {
            return $this->sendResponse($validation, 'Validation Error', 400);
        } else {

//            Check Availability
            $booked = LeaseBooking::checkAvailability($request->lease_space_id, $request->start_date, $request->end_date);
            if ($booked) {

                $msg = 'Collision: ' . $booked['customer'] . ' between ' . $booked['start_date'] . ' and ' . $booked['end_date'] . ' | ' . $booked['notes'] . ' | ' . $booked['status'];
                return $this->sendResponse($booked, $msg, 104);
            }
//            Use model Subscriber to create a new subscriber
            $booking = new LeaseBooking();

            $reference = LeaseBooking::bookingReference($request->lease_space_id);
            $stockSessionId = StockSession::getActiveStockSession($request->store_id);

            $details = [
                'lease_space_id' => $request->lease_space_id,
                'reference' => $reference,
                'customer_id' => $request->customer_id,
                'store_id' => $request->store_id,
                'start_date' => $request->start_date,
                'end_date' => $request->end_date,
                'quantity' => $request->quantity,
                'price' => $request->rate,
                'rate' => $request->discounted_rate,
                'discount' => $request->discount,
                'status' => $request->status,
                'total_price' => $request->total_price,
                'notes' => $request->notes,
                'created_by' => $request->created_by,
                'updated_by' => $request->updated_by
            ];

            $booking->fill($details);

            DB::beginTransaction();
            try {
                if ($booking->save()) {

                    $detailModal = new LeaseBookingDetails();

                    $details = [
                        'booking_id' => $booking->id,
                        'created_by' => $request->created_by,
                        'updated_by' => $request->created_by,
                    ];

                    if ($detailModal->fill($details)->save()) {

                        try{
                            $status = LeaseSpace::updateStatus($request->lease_space_id,'BOOKED', $request->start_date,$request->end_date,$request->created_by,'4',$booking->id,$stockSessionId);
                        }catch (Exception $ex){}

                        // Create room booking details using stored procedure
                        try {
                            $result = DB::select('CALL sp_create_room_booking_details(?, ?, @p_status, @p_message)', [
                                $booking->id,
                                $request->created_by
                            ]);

                            // Get the OUT parameters
                            $statusResult = DB::select('SELECT @p_status as status, @p_message as message');
                            $status = $statusResult[0]->status ?? 500;
                            $message = $statusResult[0]->message ?? 'Unknown error';

                            if ($status != 100) {
                                throw new Exception($message);
                            }
                        } catch (Exception $procException) {
                            // Don't call rollback here since the stored procedure manages its own transaction
                            return $this->sendResponse([
                                'status' => 500,
                                'message' => 'Failed to create room booking details: ' . $procException->getMessage()
                            ], 'Room booking details creation failed', 500);
                        }

                        DB::commit();
                        return $this->sendResponse($booking, 'Lease booking created successfully', 100);
                    } else {
                        DB::rollBack();
                        return $this->sendResponse($booking, 'Failed', 100);
                    }

                } else {
                    DB::rollBack();
                    return $this->sendResponse($booking, 'Lease booking creation failed', 400);
                }
            } catch (Exception $e) {
                return $this->sendResponse($e->getMessage(), 'Lease booking creation failed', 400);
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
    public function update(Request $request, string $id): JsonResponse
    {
        //Update lease booking
        $old = LeaseBooking::find($id);
        $booking = LeaseBooking::find($id);

//        if status == approved, then status = active

        $details = $request->all();
        //        unset created by, and id and created at
        unset($details['created_by']);
        unset($details['id']);
        unset($details['created_at']);

        $activity = $details['activity'] ?? null;
        unset($details['activity']);


        if ($details['status'] == 'approved') {
            $details['status'] = 'active';
        }
        if ($details['status'] == 'rejected') {
            $details['status'] = 'cancelled';
        }

        if ($booking->update($details)) {

            if ($activity == 'approval') {
                $approval = new Approval();
                $approval->fill([

                    'store_id' => $old->store_id,
                    'process_name' => 'BOOKING DISCOUNT',
                    'process_id' => $id,
                    'description' => $details['description'],
                    'previous_status' => $old->status,
                    'status' => $details['status'],
                    'created_by' => $details['updated_by'],
                    'updated_by' => $details['updated_by']

                ]);

                if (!$approval->save()) {
                    return $this->sendResponse($approval, 'Approval creation failed', 400);
                }
            }else if ($details['status'] == 'cancelled'){

                DB::table('lease_space_daily_statuses')
                    ->where('status','=', 'BOOKED')
                    ->where('reference_id','=',$id)
                    ->update(['is_current' => '0']); // Replace $newStatus with the desired status
            }

            $result = ['lease_serve_type' => $booking, 'status' => 101, 'message' => 'Lease booking updated successfully'];
            return $this::sendResponse($result, 'Lease booking updated successfully', 100);
        } else {
            $result = ['lease_serve_type' => $booking, 'status' => 101, 'message' => 'Lease booking update failed'];
            return $this::sendResponse($result, 'Lease booking update failed', 100);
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
