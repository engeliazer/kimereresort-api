<?php

namespace App\HotelManagement\Controllers;

use App\HotelManagement\Models\BookingDeposit;
use App\HotelManagement\Models\Booking;
use App\HotelManagement\Models\Room;
use App\HotelManagement\Models\BookingDetail;
use App\HotelManagement\Models\BookingModification;
use App\HotelManagement\Models\BookingApproval;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Routing\Controller;
use Carbon\Carbon;

class BookingDepositController extends Controller
{
    /**
     * Create a new booking deposit
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'booking_id' => 'required|exists:hm_bookings,id',
            'guest_name' => 'required|string',
            'amount' => 'required|numeric|min:1',
            'payment_method' => 'required|in:cash,card,mobile',
            'description' => 'nullable|string',
            'received_by' => 'nullable|exists:users,id',
            'total_amount' => 'required|numeric|min:1',
        ]);

        $validated['received_date'] = now();
        $validated['status'] = 'pending';
        $validated['created_by'] = Auth::id();
        $validated['updated_by'] = Auth::id();
        
        // Always set received_by to authenticated user (same as created_by)
        $validated['received_by'] = Auth::id();

        $deposit = BookingDeposit::createWithCurrentSession($validated);
        if (!$deposit) {
            return response()->json([
                'status' => 500,
                'message' => 'No open stock session for store_id 3',
            ], 500);
        }

        return response()->json([
            'status' => 100,
            'message' => 'Booking deposit created successfully',
            'data' => $deposit->fresh(['receiver'])
        ]);
    }

    /**
     * Get all booking deposits with filtering and date range support
     */
    public function index(Request $request): JsonResponse
    {
        $query = BookingDeposit::query()
            ->join('stock_sessions', 'hm_booking_deposits.session_id', '=', 'stock_sessions.id')
            ->join('hm_bookings', 'hm_booking_deposits.booking_id', '=', 'hm_bookings.id')
            ->join('hm_rooms', 'hm_bookings.room_id', '=', 'hm_rooms.id');

        if ($request->filled('start_date') && $request->filled('end_date')) {
            $query->whereBetween('stock_sessions.stock_date', [$request->start_date, $request->end_date]);
        }
        if ($request->filled('status')) {
            $query->where('hm_booking_deposits.status', $request->status);
        }
        if ($request->filled('payment_method')) {
            $query->where('hm_booking_deposits.payment_method', $request->payment_method);
        }
        if ($request->filled('search')) {
            $query->where(function ($q) use ($request) {
                $q->where('hm_booking_deposits.booking_id', 'like', "%{$request->search}%")
                  ->orWhere('hm_booking_deposits.guest_name', 'like', "%{$request->search}%")
                  ->orWhere('hm_booking_deposits.description', 'like', "%{$request->search}%");
            });
        }
        if ($request->filled('received_by')) {
            $query->where('hm_booking_deposits.received_by', $request->received_by);
        }
        if ($request->filled('allocated_by')) {
            $query->where('hm_booking_deposits.allocated_by', $request->allocated_by);
        }

        $deposits = $query->select([
                'hm_bookings.id as booking_id',
                'hm_bookings.guest_name',
                'hm_bookings.total_amount as booking_total_amount',
                'hm_rooms.room_number',
                'hm_rooms.floor',
                DB::raw('COUNT(hm_booking_deposits.id) as total_deposits'),
                DB::raw('SUM(hm_booking_deposits.amount) as total_deposited_amount'),
                DB::raw('SUM(CASE WHEN hm_booking_deposits.status = "allocated" THEN hm_booking_deposits.amount ELSE 0 END) as allocated_amount'),
                DB::raw('SUM(CASE WHEN hm_booking_deposits.status = "pending" THEN hm_booking_deposits.amount ELSE 0 END) as pending_amount'),
                DB::raw('COUNT(CASE WHEN hm_booking_deposits.status = "allocated" THEN 1 END) as allocated_count'),
                DB::raw('COUNT(CASE WHEN hm_booking_deposits.status = "pending" THEN 1 END) as pending_count'),
                DB::raw('(hm_bookings.total_amount - SUM(hm_booking_deposits.amount)) as remaining_amount'),
                DB::raw('CASE WHEN SUM(hm_booking_deposits.amount) >= hm_bookings.total_amount THEN "fully_paid" ELSE "partially_paid" END as payment_status')
            ])
            ->groupBy('hm_bookings.id', 'hm_bookings.guest_name', 'hm_bookings.total_amount', 'hm_rooms.room_number', 'hm_rooms.floor')
            ->orderBy('hm_bookings.id')
            ->get();

        return response()->json([
            'status' => 100,
            'message' => 'Booking deposits retrieved successfully',
            'data' => $deposits
        ]);
    }

    /**
     * Get individual deposit details
     */
    public function show($id): JsonResponse
    {
        try {
            $deposits = BookingDeposit::with([
                'receiver', 
                'allocator', 
                'booking.room.roomType',
                'stockSession'
            ])->where('booking_id', $id)->get();

            if ($deposits->isEmpty()) {
                return response()->json([
                    'status' => 404,
                    'message' => 'No deposits found for booking ID: ' . $id,
                    'error' => 'No deposits found for this booking'
                ], 404);
            }

            // Get booking information with number of nights
            $booking = Booking::with(['details', 'room.roomType'])->find($id);
            $numberOfNights = $booking ? $booking->details->count() : 0;

            // Add booking information to the response
            $responseData = [
                'booking_info' => [
                    'id' => $booking->id ?? null,
                    'guest_name' => $booking->guest_name ?? null,
                    'room_number' => $booking->room->room_number ?? null,
                    'room_type' => $booking->room->roomType->name ?? null,
                    'check_in' => $booking->check_in ?? null,
                    'check_out' => $booking->check_out ?? null,
                    'total_amount' => $booking->total_amount ?? null,
                    'number_of_nights' => $numberOfNights,
                    'status' => $booking->status ?? null
                ],
                'deposits' => $deposits
            ];

            return response()->json([
                'status' => 100,
                'message' => 'Deposit details retrieved successfully',
                'data' => $responseData
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 500,
                'message' => 'Error retrieving deposit details',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Allocate a pending deposit to a booking
     */
    public function allocate(Request $request, $id): JsonResponse
    {
        $validated = $request->validate([
            'allocated_by' => 'required|exists:users,id',
            'notes' => 'nullable|string',
        ]);

        $deposit = BookingDeposit::findOrFail($id);
        if (!$deposit->canBeAllocated()) {
            return response()->json([
                'status' => 102,
                'message' => 'Deposit is not pending or already allocated',
            ], 400);
        }
        $deposit->allocate($validated['allocated_by'], $validated['notes'] ?? null);
        $deposit->refresh();

        return response()->json([
            'status' => 100,
            'message' => 'Deposit allocated successfully',
            'data' => $deposit->fresh(['allocator'])
        ]);
    }

    /**
     * Update deposit details
     */
    public function update(Request $request, $id): JsonResponse
    {
        $validated = $request->validate([
            'amount' => 'sometimes|numeric|min:1',
            'description' => 'sometimes|string',
            'payment_method' => 'sometimes|in:cash,card,mobile',
        ]);

        $deposit = BookingDeposit::findOrFail($id);
        $deposit->update(array_merge($validated, ['updated_by' => Auth::id()]));
        $deposit->refresh();

        return response()->json([
            'status' => 100,
            'message' => 'Deposit updated successfully',
            'data' => $deposit
        ]);
    }

    // --- Reporting endpoints ---

    /**
     * Get deposit statistics for a date range
     */
    public function statistics(Request $request): JsonResponse
    {
        $request->validate([
            'start_date' => 'required|date',
            'end_date' => 'required|date',
        ]);
        
        $query = BookingDeposit::query()
            ->join('stock_sessions', 'hm_booking_deposits.session_id', '=', 'stock_sessions.id')
            ->whereBetween('stock_sessions.stock_date', [$request->start_date, $request->end_date]);
            
        if ($request->filled('payment_method')) {
            $query->where('hm_booking_deposits.payment_method', $request->payment_method);
        }
        if ($request->filled('status')) {
            $query->where('hm_booking_deposits.status', $request->status);
        }
        
        $deposits = $query->get();
        
        // Get unique booking IDs from deposits
        $bookingIds = $deposits->pluck('booking_id')->unique();
        
        // Get total booking amounts from hm_bookings for these booking IDs
        $totalBookingAmount = Booking::whereIn('id', $bookingIds)->sum('total_amount');
        
        // Calculate total deposit amount from hm_booking_deposits
        $totalDepositAmount = $deposits->sum('amount');
        
        $summary = [
            'total_deposits' => $deposits->count(),
            'total_deposited_amount' => $totalDepositAmount,
            'total_booking_amount' => $totalBookingAmount,
            'remaining_amount' => $totalBookingAmount - $totalDepositAmount,
            'average_deposit' => $deposits->avg('amount'),
        ];
        
        // Add debugging information
        $debug = [
            'requested_start_date' => $request->start_date,
            'requested_end_date' => $request->end_date,
            'deposits_found' => $deposits->count(),
            'booking_ids_found' => $bookingIds->count(),
            'booking_ids' => $bookingIds->toArray(),
            'stock_sessions_in_range' => DB::table('stock_sessions')
                ->whereBetween('stock_date', [$request->start_date, $request->end_date])
                ->where('store_id', 3)
                ->get(['id', 'stock_date', 'status']),
            'all_deposits_count' => BookingDeposit::count(),
            'all_stock_sessions_count' => DB::table('stock_sessions')->where('store_id', 3)->count(),
        ];
        
        return response()->json([
            'status' => 100,
            'message' => 'Deposit statistics retrieved successfully',
            'data' => [
                'summary' => $summary,
                'debug' => $debug
            ]
        ]);
    }

    // Add more reporting endpoints as needed, following the API documentation

    /**
     * Get current stock session date
     */
    public function getCurrentStockDate(): JsonResponse
    {
        $stockSession = BookingDeposit::getCurrentStockSession();
        
        if (!$stockSession) {
            return response()->json([
                'status' => 404,
                'message' => 'No open stock session found for store_id 3',
            ], 404);
        }

        return response()->json([
            'status' => 100,
            'message' => 'Current stock session date retrieved successfully',
            'data' => [
                'session_id' => $stockSession->id,
                'stock_date' => $stockSession->stock_date,
                'reference_no' => $stockSession->reference_no,
                'status' => $stockSession->status
            ]
        ]);
    }

    /**
     * Get available deposit IDs for debugging
     */
    public function getAvailableDepositIds(): JsonResponse
    {
        $depositIds = BookingDeposit::select('id', 'booking_id', 'guest_name', 'amount', 'status')
            ->orderBy('id')
            ->get();

        return response()->json([
            'status' => 100,
            'message' => 'Available deposit IDs retrieved successfully',
            'data' => $depositIds
        ]);
    }
} 