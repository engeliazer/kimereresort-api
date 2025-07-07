<?php

namespace App\Models\lease;

use App\Models\stock\StockSession;
use Carbon\Carbon;
use DateTime;
use Exception;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class Lease extends Model
{
    use HasFactory;

    protected $primaryKey = 'id';
    protected $fillable = [
        'lease_space_id',
        'customer_id',
        'store_id',
        'booking_id',
        'start_date',
        'end_date',
        'rate',
        'quantity',
        'total_amount_due',
        'notes',
        'created_by',
        'updated_by',
        'status'
    ];

    public static function createLease($request): true|array
    {
        // Check Availability
        $booked = Lease::checkAvailability($request->customer_id, $request->lease_space_id, $request->start_date, $request->end_date);

        if ($booked) {
            $msg = 'Collision: ' . $booked['customer'] . ' between ' . $booked['start_date'] . ' and ' . $booked['end_date'] . ' | ' . $booked['notes'] . ' | ' . $booked['status'];
            return ['booked' => $booked, 'message' => $msg, 'status' => 104];
        }
        $overlaps = Lease::checkOverlaps(['lease_space_id' => $request->lease_space_id, 'start_date' => $request->start_date, 'end_date' => $request->end_date]);
        if ($overlaps) {
            $msg = 'Overlaps: Space already occupied by ' . $overlaps['customer'] . ' | ' . $overlaps['phone'] . ' between ' . $overlaps['start_date'] . ' and ' . $overlaps['end_date'];
            return ['overlaps' => $overlaps, 'message' => $msg, 'status' => 104];
        }


// Loop through quantity to create multiple entries
        $startDate = new DateTime($request->start_date);
        $endDate = new DateTime($request->start_date);

        for ($i = 0; $i < $request->quantity; $i++) {
            $lease = new Lease();

            // Calculate end date by adding 1 day to the current start date
            $endDate->modify('+1 day');
            $details = [
                'lease_space_id' => $request->lease_space_id,
                'customer_id' => $request->customer_id,
                'store_id' => $request->store_id,
                'booking_id' => $request->booking_id,
                'start_date' => $startDate->format('Y-m-d'),
                'end_date' => $endDate->format('Y-m-d'),
                'quantity' => 1,  // Save each entry with quantity 1
                'rate' => $request->rate,
                'status' => 'ACTIVE',
                'total_amount_due' => $request->rate,
                'notes' => $request->notes,
                'created_by' => $request->created_by,
                'updated_by' => $request->updated_by
            ];

            $lease->fill($details);
            try {
                if ($lease->save()) {
                    $clear = Lease::clearBooking($request->booking_id);

                    // Move start date to the next day (this was previously the end date)
                    $startDate->modify('+1 day');
                    // Set the end date to be equal to the start date before it increments in the next loop
                    $endDate = clone $startDate;

                } else {
                    return ['status' => 103, 'message' => 'Could not save the lease:error'];
                }
            } catch (Exception $ex) {
                return ['status' => 103, 'message' => $ex->getMessage()];
            }
        }

        $date = Carbon::now();
        $parsedDate = Carbon::parse($date);
        $bookingDetailModel = LeaseBookingDetails::where('booking_id', $request->booking_id);
        $updates = ['check_in_at' => $parsedDate, 'updated_by' => $request->created_by, 'status' => 'CHECKED IN'];

        if ($bookingDetailModel->update($updates)) {
            return ['status' => 100, 'message' => 'Save completed'];
        } else {
            return ['status' => 102, 'message' => 'Booking details could not be updated'];
        }

    }

//    public static function checkAvailability($customer_id, $lease_space_id, $start_date, $end_date): ?array
//    {
//        // Check for any bookings that overlap with the given date range and join with the customers table
//        $booking = LeaseBooking::where('lease_space_id', $lease_space_id)
//            ->whereIn('status', ['active', 'pending'])
//            ->whereNot('customer_id', '=', $customer_id)
//            ->where(function ($query) use ($start_date, $end_date) {
//                $query->whereBetween('start_date', [$start_date, $end_date])
//                    ->orWhereBetween('end_date', [$start_date, $end_date])
//                    ->orWhere(function ($query) use ($start_date, $end_date) {
//                        $query->where('start_date', '<=', $start_date)
//                            ->where('end_date', '>=', $end_date);
//                    });
//            })
//            ->join('customers', 'lease_bookings.customer_id', '=', 'customers.id')
//            ->select('lease_bookings.*', 'customers.name as customer_name')
//            ->first();
//
//        // If there are any bookings that overlap, return the booking information with customer names
//        if ($booking) {
//            return [
//                'customer' => $booking->customer_name,
//                'start_date' => $booking->start_date,
//                'end_date' => $booking->end_date,
//                'notes' => $booking->notes,
//                'status' => $booking->status,
//            ];
//        }
//
//        // If no bookings overlap, return null or an empty collection
//        return null;
//    }

    public static function checkAvailability($customer_id, $lease_space_id, $check_in_date, $check_out_date): ?array
    {
        // Use Laravel Query Builder to construct the query
        $booking = Lease::where('lease_space_id', $lease_space_id)
            ->whereIn('status', ['ACTIVE', 'PENDING CANCELLATION'])
            ->where('customer_id', '!=', $customer_id)
            ->where(function ($query) use ($check_in_date, $check_out_date) {
                $query->where('start_date', '<', $check_out_date)
                    ->where('end_date', '>', $check_in_date);
            })
            ->join('customers', 'leases.customer_id', '=', 'customers.id')
            ->select('leases.*', 'customers.name as customer_name')
            ->limit(1) // limit to one result as in SQL query
            ->first(); // get the first result

        // If there are any bookings that overlap, return the booking information with customer names
        if ($booking) {
            return [
                'customer' => $booking->customer_name,
                'start_date' => $booking->start_date,
                'end_date' => $booking->end_date,
                'notes' => $booking->notes,
                'status' => $booking->status,
            ];
        }

        // If no bookings overlap, return null
        return null;
    }


    public static function checkOverlaps($attributes): ?array
    {
        $overlappingLease = Lease::join('customers', 'customers.id', '=', 'leases.customer_id')
            ->where('leases.lease_space_id', $attributes['lease_space_id'])
            ->whereIn('leases.status', ['ACTIVE', 'PENDING CANCELLATION'])
            ->where(function (Builder $query) use ($attributes) {
                $query->where('leases.start_date', '<', $attributes['end_date'])
                    ->where('leases.end_date', '>', $attributes['start_date']);
            })
            ->select('leases.*', 'customers.name', 'customers.phone', 'customers.email')
            ->limit(1)
            ->first();

        if ($overlappingLease) {
            return [
                'id' => $overlappingLease->id,
                'start_date' => $overlappingLease->start_date,
                'end_date' => $overlappingLease->end_date,
                'customer' => $overlappingLease->name,
                'phone' => $overlappingLease->phone,
                'email' => $overlappingLease->email,
            ];
        }

        return null;
    }



    public static function clearBooking($bookingId): bool
    {
        $booking = LeaseBooking::find($bookingId);

        if (!$booking) {
            // Handle the case where the booking is not found
            return false;
        }

        $quantity = DB::table('leases')
            ->where('booking_id', '=', $bookingId)
            ->whereNotNull('quantity')
            ->sum('quantity');

        if ($quantity && $quantity >= $booking->quantity) {
            $booking->status = 'completed';
            $booking->save();

            return true;
        }
        return false;
    }

    public static function extendCheckIn($details): array
    {
        // Find the model for the given booking ID, if necessary
        // $model = self::find($bookingId);  // If you need to check if the booking ID exists.

        $bookingId = $details['bookingId'];
        $storeId = $details['storeId'];
        $fromDate = $details['fromDate'];
        $toDate = $details['toDate'];
        $userId = $details['userId'];
        $description = $details['description'];
        $spaceCategory = $details['spaceCategory'];
        $stockSessionId = $details['stockSessionId'];

        try {
            // Call the stored procedure with input parameters and the output parameter
            DB::statement('CALL sp_extend_check_in(?, ?, ?, ?, ?, ?, ?,?, @v_message)', [
                $bookingId,        // p_booking_id
                $storeId,          // p_store_id
                $fromDate,         // p_from_date
                $toDate,           // p_to_date
                $userId,           // p_user_id
                $description,      // p_description
                $spaceCategory,     // p_space_category
                $stockSessionId    // p_stock_session_id
            ]);

            // Retrieve the OUT parameter value from the stored procedure
            $messageResult = DB::select('SELECT @v_message AS message');
            $message = $messageResult[0]->message ?? 'No message returned';

            // Return the response
            return [
                'status' => 100,
                'message' => $message,
            ];
        } catch (\Exception $ex) {
            // Handle exceptions and return an error response
            return [
                'status' => 105,
                'message' => $ex->getMessage(),
            ];
        }
    }

}
