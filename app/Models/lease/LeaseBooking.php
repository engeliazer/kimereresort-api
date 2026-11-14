<?php

namespace App\Models\lease;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class LeaseBooking extends Model
{
    use HasFactory;

    protected $primaryKey = 'id';

    protected $fillable = [
        'lease_space_id',
        'reference',
        'customer_id',
        'store_id',
        'start_date',
        'end_date',
        'quantity',
        'rate',
        'price',
        'discount',
        'status',
        'total_price',
        'notes',
        'created_by',
        'updated_by',
    ];

    public static function checkAvailability($lease_space_id, $start_date, $end_date): ?array
    {
        // Check for any bookings that overlap with the given date range and join with the customers table
        $booking = LeaseBooking::where('lease_space_id', $lease_space_id)
            ->whereIn('status', ['active', 'pending','verified'])
            ->where(function ($query) use ($start_date, $end_date) {
                $query->whereBetween('start_date', [$start_date, $end_date])
                    ->orWhereBetween('end_date', [$start_date, $end_date])
                    ->orWhere(function ($query) use ($start_date, $end_date) {
                        $query->where('start_date', '<=', $start_date)
                            ->where('end_date', '>=', $end_date);
                    });
            })
            ->join('customers', 'lease_bookings.customer_id', '=', 'customers.id')
            ->select('lease_bookings.*', 'customers.name as customer_name')
            ->first();

        // If there are any bookings that overlap, return the booking information with customer names
        if ($booking) {
            return [
                'customer'=> $booking->customer_name,
                'start_date' => $booking->start_date,
                'end_date' => $booking->end_date,
                'notes' => $booking->notes,
                'status' => $booking->status,
            ];
        }

        // If no bookings overlap, return null or an empty collection
        return null;
    }

    public static function bookingReference($leaseSpaceId)
    {
        $current = DB::table('lease_bookings')
            ->where('lease_space_id','=',$leaseSpaceId)
            ->max('id');

        $next = $current + 1;

        return 'KMR-'.$leaseSpaceId.'-'.$next;
    }


}
