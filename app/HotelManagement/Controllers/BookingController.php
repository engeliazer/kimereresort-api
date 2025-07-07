<?php

namespace App\HotelManagement\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use App\HotelManagement\Models\Booking;
use App\HotelManagement\Models\BookingDetail;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use App\HotelManagement\Models\Room;
use App\HotelManagement\Models\BookingModification;

class BookingController extends Controller
{
    /**
     * Display a listing of bookings.
     */
    public function index(): JsonResponse
    {
        $bookings = Booking::with(['room', 'details'])->get()->map(function ($booking) {
            return [
                'id' => $booking->id,
                'room' => [
                    'id' => $booking->room->id,
                    'room_number' => $booking->room->room_number,
                    'room_type' => $booking->room->roomType->name ?? null,
                    'floor' => $booking->room->floor,
                    'status' => $booking->room->status
                ],
                'guest_name' => $booking->guest_name,
                'phone' => $booking->phone,
                'check_in' => $booking->check_in->format('Y-m-d'),
                'check_out' => $booking->check_out->format('Y-m-d'),
                'rate' => $booking->rate,
                'total_amount' => $booking->total_amount,
                'status' => $booking->status,
                'booking_details' => $booking->details->map(function ($detail) {
                    return [
                        'date' => $detail->booking_date->format('Y-m-d'),
                        'status' => $detail->status,
                        'rate' => $detail->rate
                    ];
                })
            ];
        });

        return response()->json([
            'status' => 100,
            'message' => 'Bookings retrieved successfully',
            'data' => $bookings
        ]);
    }

    /**
     * Store a newly created booking.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'room_id' => 'required|exists:hm_rooms,id',
            'customer_id' => 'required|exists:customers,id',
            'guest_name' => 'required|string|max:255',
            'phone' => 'required|string|max:20',
            'check_in' => 'required|date',
            'check_out' => 'required|date|after:check_in',
            'rate' => 'required|numeric|min:0',
            'base_rate' => 'required|numeric|min:0',
            'discount_rate' => 'nullable|numeric|min:0|max:100',
            'deposit_amount' => 'required|numeric|min:0',
            'notes' => 'nullable|string'
        ]);

        // Get authenticated user
        $user = auth()->user();
        if (!$user) {
            return response()->json([
                'status' => 0,
                'message' => 'Authentication failed'
            ], 401);
        }

        DB::beginTransaction();
        try {
            // Determine initial status based on discount
            $initialStatus = isset($validated['discount_rate']) && $validated['discount_rate'] > 0 ? 'requested' : 'confirmed';

            // Create the booking
            $booking = Booking::create([
                'room_id' => $validated['room_id'],
                'customer_id' => $validated['customer_id'],
                'guest_name' => $validated['guest_name'],
                'phone' => $validated['phone'],
                'check_in' => $validated['check_in'],
                'check_out' => $validated['check_out'],
                'rate' => $validated['rate'],
                'deposit_amount' => $validated['deposit_amount'],
                'notes' => $validated['notes'],
                'status' => $initialStatus,
                'created_by' => $user->id
            ]);

            // Create booking details for each day
            $startDate = Carbon::parse($validated['check_in']);
            $endDate = Carbon::parse($validated['check_out']);
            $currentDate = $startDate->copy();
            $bookingDetailIds = [];

            while ($currentDate->lt($endDate)) {
                $detail = BookingDetail::create([
                    'booking_id' => $booking->id,
                    'room_id' => $validated['room_id'],
                    'booking_date' => $currentDate->format('Y-m-d'),
                    'status' => $initialStatus,
                    'rate' => $validated['rate'],
                    'base_rate' => $validated['base_rate'],
                    'applied' => $initialStatus === 'requested' ? '0' : '1',
                    'applied_status' => $initialStatus === 'requested' ? 'requested' : null,
                    'comments' => $initialStatus === 'requested' ? 'Discounted booking pending approval' : null,
                    'discount_rate' => $validated['discount_rate'] ?? null,
                    'created_by' => $user->id
                ]);
                $bookingDetailIds[] = $detail->id;
                $currentDate->addDay();
            }

            // If there's a discount, create modification record
            if (isset($validated['discount_rate']) && $validated['discount_rate'] > 0) {
                // Calculate rates for modification record
                $oldRate = $validated['base_rate'];
                $newRate = $validated['rate'];
                $rateDifference = $oldRate - $newRate;
                $days = $startDate->diffInDays($endDate);
                $priceDifference = $rateDifference * $days;

                // Create booking modification record
                BookingModification::create([
                    'booking_id' => $booking->id,
                    'booking_detail_ids' => $bookingDetailIds,
                    'modification_type' => 'discounted_booking',
                    'new_room_id' => $validated['room_id'],
                    'old_rate' => $oldRate,
                    'new_rate' => $newRate,
                    'base_rate' => $validated['base_rate'],
                    'price_difference' => $priceDifference,
                    'rate_difference' => $rateDifference,
                    'discount_rate' => $validated['discount_rate'],
                    'requested_by' => $user->id,
                    'requested_at' => now(),
                    'status' => 'requested',
                    'comments' => sprintf(
                        "Discount request: %s%% off base rate of %s. New rate: %s. Total savings: %s",
                        $validated['discount_rate'],
                        number_format($oldRate, 2),
                        number_format($newRate, 2),
                        number_format($priceDifference, 2)
                    )
                ]);

                // Add note to booking
                $booking->update([
                    'notes' => $booking->notes ? $booking->notes . "\n" . sprintf(
                        "Booking created with %s%% discount. Rate: %s (base rate: %s). Pending approval.",
                        $validated['discount_rate'],
                        number_format($validated['rate'], 2),
                        number_format($validated['base_rate'], 2)
                    ) : sprintf(
                        "Booking created with %s%% discount. Rate: %s (base rate: %s). Pending approval.",
                        $validated['discount_rate'],
                        number_format($validated['rate'], 2),
                        number_format($validated['base_rate'], 2)
                    ),
                    'updated_by' => $user->id
                ]);
            }

            DB::commit();

            // Get room details for response
            $room = Room::with('roomType')->find($validated['room_id']);

            // Format response
            $response = [
                'id' => $booking->id,
                'room_id' => $validated['room_id'],
                'customer_id' => $validated['customer_id'],
                'guest_name' => $validated['guest_name'],
                'phone' => $validated['phone'],
                'check_in' => $validated['check_in'],
                'check_out' => $validated['check_out'],
                'room_type' => $room->roomType->name ?? null,
                'rate' => $validated['rate'],
                'base_rate' => $validated['base_rate'],
                'discount_rate' => $validated['discount_rate'] ?? 0,
                'deposit_amount' => $validated['deposit_amount'],
                'notes' => $validated['notes'],
                'status' => $initialStatus
            ];

            return response()->json([
                'status' => 100,
                'message' => $initialStatus === 'requested' 
                    ? 'Booking created successfully. Discount approval pending.' 
                    : 'Booking created successfully',
                'data' => $response
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'status' => 404,
                'message' => 'An error occurred while creating the booking',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Display the specified booking.
     */
    public function show($id): JsonResponse
    {
        $booking = Booking::with(['room.roomType', 'details.room.roomType'])->find($id);

        if (!$booking) {
            return response()->json([
                'status' => 404,
                'message' => 'Booking not found'
            ], 404);
        }

        $data = [
            'id' => $booking->id,
            'room' => $booking->room ? [
                'id' => $booking->room->id,
                'room_number' => $booking->room->room_number,
                'room_type' => $booking->room->roomType ? $booking->room->roomType->name : null,
                'floor' => $booking->room->floor,
                'status' => $booking->room->status
            ] : null,
            'guest_name' => $booking->guest_name,
            'phone' => $booking->phone,
            'check_in' => $booking->check_in ? $booking->check_in->format('Y-m-d') : null,
            'check_out' => $booking->check_out ? $booking->check_out->format('Y-m-d') : null,
            'rate' => $booking->rate,
            'total_amount' => $booking->total_amount,
            'status' => $booking->status,
            'booking_details' => $booking->details->map(function ($detail) {
                $date = $detail->booking_date ? $detail->booking_date->format('Y-m-d') : null;
                $isPast = $date && Carbon::parse($date)->isPast();
                $editable = false;

                if ($detail->status === 'requested') {
                    $editable = false;
                } elseif ($detail->status === 'booked' && !$isPast) {
                    $editable = true;
                } elseif ($detail->status === 'cancelled' || $detail->status === 'checked_out' || ($detail->status === 'checked_in' && $isPast)) {
                    $editable = false;
                } else {
                    $editable = true;
                }

                return [
                    'id' => $detail->id,
                    'date' => $date,
                    'status' => $detail->status,
                    'rate' => $detail->rate,
                    'base_rate' => $detail->base_rate,
                    'editable' => $editable,
                    'room' => $detail->room ? [
                        'id' => $detail->room->id,
                        'room_number' => $detail->room->room_number,
                        'room_type' => $detail->room->roomType ? $detail->room->roomType->name : null
                    ] : null
                ];
            })
        ];

        return response()->json([
            'status' => 100,
            'message' => 'Booking retrieved successfully',
            'data' => $data
        ]);
    }

    /**
     * Update the specified booking.
     */
    public function update(Request $request, Booking $booking): JsonResponse
    {
        if ($booking->status === 'cancelled') {
            return response()->json([
                'status' => 106,
                'message' => 'Cannot modify ended booking'
            ], 400);
        }

        if ($booking->check_in->isPast()) {
            return response()->json([
                'status' => 105,
                'message' => 'Cannot modify past dates'
            ], 400);
        }

        $validated = $request->validate([
            'guest_name' => 'sometimes|string',
            'phone' => 'sometimes|string',
            'check_out' => 'sometimes|date|after:check_in',
            'rate' => 'sometimes|numeric|min:0',
            'room_id' => 'sometimes|exists:hm_rooms,id'
        ]);

        DB::beginTransaction();
        try {
            $booking->update([
                ...$validated,
                'updated_by' => auth()->id()
            ]);

            // If room_id is changed, update all future booking details
            if (isset($validated['room_id'])) {
                BookingDetail::where('booking_id', $booking->id)
                    ->where('booking_date', '>=', now()->format('Y-m-d'))
                    ->where('status', '!=', 'cancelled')
                    ->update([
                        'room_id' => $validated['room_id'],
                        'updated_by' => auth()->id()
                    ]);
            }

            // If rate is changed, update all future booking details
            if (isset($validated['rate'])) {
                BookingDetail::where('booking_id', $booking->id)
                    ->where('booking_date', '>=', now()->format('Y-m-d'))
                    ->where('status', '!=', 'cancelled')
                    ->update([
                        'rate' => $validated['rate'],
                        'updated_by' => auth()->id()
                    ]);
            }

            // If check_out date is changed, update booking details
            if (isset($validated['check_out'])) {
                $oldCheckOut = $booking->getOriginal('check_out');
                $newCheckOut = Carbon::parse($validated['check_out']);
                $oldCheckOut = Carbon::parse($oldCheckOut);

                if ($newCheckOut->lt($oldCheckOut)) {
                    // If new check-out is earlier, cancel the removed dates
                    BookingDetail::where('booking_id', $booking->id)
                        ->where('booking_date', '>=', $newCheckOut)
                        ->where('booking_date', '<', $oldCheckOut)
                        ->update([
                            'status' => 'cancelled',
                            'updated_by' => auth()->id()
                        ]);
                } else if ($newCheckOut->gt($oldCheckOut)) {
                    // If new check-out is later, add new dates
                    $currentDate = $oldCheckOut->copy();
                    while ($currentDate->lt($newCheckOut)) {
                        BookingDetail::create([
                            'booking_id' => $booking->id,
                            'room_id' => $validated['room_id'] ?? $booking->room_id,
                            'booking_date' => $currentDate->format('Y-m-d'),
                            'status' => 'booked',
                            'rate' => $validated['rate'] ?? $booking->rate,
                            'base_rate' => $validated['rate'] ?? $booking->rate,
                            'created_by' => auth()->id()
                        ]);
                        $currentDate->addDay();
                    }
                }
            }

            DB::commit();
            $booking->load(['room.roomType', 'details.room.roomType']);
            return response()->json([
                'status' => 100,
                'message' => 'Booking updated successfully',
                'data' => $booking
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'status' => 404,
                'message' => 'An error occurred while updating the booking',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Cancel the specified booking.
     */
    public function cancel(Request $request, Booking $booking): JsonResponse
    {
        if ($booking->status === 'cancelled') {
            return response()->json([
                'status' => 106,
                'message' => 'Booking is already cancelled'
            ], 400);
        }

        $validated = $request->validate([
            'cancel_reason' => 'required|string',
            'refund_amount' => 'required|numeric|min:0'
        ]);

        $booking->update([
            'status' => 'cancelled',
            'cancelled_at' => now(),
            'cancel_reason' => $validated['cancel_reason'],
            'refund_amount' => $validated['refund_amount'],
            'updated_by' => auth()->id()
        ]);

        return response()->json([
            'status' => 100,
            'message' => 'Booking cancelled successfully',
            'data' => [
                'id' => $booking->id,
                'status' => $booking->status,
                'cancelled_at' => $booking->cancelled_at,
                'refund_amount' => $booking->refund_amount
            ]
        ]);
    }

    /**
     * Get booking history for a guest.
     */
    public function guestHistory($guestId)
    {
        // TODO: Implement guest booking history
    }

    public function checkIn(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'booking_detail_ids' => 'required|array',
            'booking_detail_ids.*' => 'required|exists:hm_booking_details,id',
            'check_in_time' => 'nullable|date',
            'notes' => 'nullable|string',
            'user_id' => 'nullable|exists:users,id'
        ]);

        // Get the booking details
        $bookingDetails = BookingDetail::with(['booking.room'])->whereIn('id', $validated['booking_detail_ids'])->get();
        
        if ($bookingDetails->isEmpty()) {
            return response()->json([
                'status' => 404,
                'message' => 'No booking details found'
            ], 404);
        }

        // Check if all booking details belong to the same booking
        $bookingIds = $bookingDetails->pluck('booking_id')->unique();
        if ($bookingIds->count() > 1) {
            return response()->json([
                'status' => 400,
                'message' => 'All booking details must belong to the same booking'
            ], 400);
        }

        $booking = $bookingDetails->first()->booking;
        $checkInTime = $validated['check_in_time'] ? Carbon::parse($validated['check_in_time']) : now();
        $userId = $validated['user_id'] ?? auth()->id();

        // Validate that booking details can be checked in
        foreach ($bookingDetails as $detail) {
            if ($detail->status !== 'confirmed') {
                return response()->json([
                    'status' => 106,
                    'message' => "Booking detail ID {$detail->id} is not confirmed for check-in"
                ], 400);
            }
        }

        DB::beginTransaction();
        try {
            // Update booking details status to checked_in
            BookingDetail::whereIn('id', $validated['booking_detail_ids'])
                ->update([
                    'status' => 'checked_in',
                    'updated_by' => $userId
                ]);

            // Update booking status and check_in_time if not already set
            if ($booking->status !== 'checked_in') {
                $booking->update([
                    'status' => 'checked_in',
                    'check_in_time' => $checkInTime,
                    'notes' => $validated['notes'] ?? $booking->notes,
                    'updated_by' => $userId
                ]);
            }

            DB::commit();

            // Get updated booking details
            $updatedDetails = BookingDetail::with(['booking.room'])->whereIn('id', $validated['booking_detail_ids'])->get();

            return response()->json([
                'status' => 100,
                'message' => 'Guest checked in successfully',
                'data' => [
                    'booking_id' => $booking->id,
                    'guest_name' => $booking->guest_name,
                    'room_number' => $booking->room->room_number,
                    'check_in_time' => $checkInTime,
                    'booking_status' => $booking->status,
                    'checked_in_details' => $updatedDetails->map(function ($detail) {
                        return [
                            'id' => $detail->id,
                            'booking_date' => $detail->booking_date,
                            'status' => $detail->status,
                            'rate' => $detail->rate
                        ];
                    })
                ]
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'status' => 500,
                'message' => 'Error during check-in',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function checkOut(Request $request, Booking $booking): JsonResponse
    {
        if ($booking->status !== 'checked_in') {
            return response()->json([
                'status' => 106,
                'message' => 'Invalid booking status for check-out'
            ], 400);
        }

        $validated = $request->validate([
            'notes' => 'nullable|string'
        ]);

        $booking->update([
            'status' => 'checked_out',
            'check_out_time' => now(),
            'notes' => $validated['notes'] ?? $booking->notes,
            'updated_by' => auth()->id()
        ]);

        return response()->json([
            'status' => 100,
            'message' => 'Guest checked out successfully',
            'data' => [
                'id' => $booking->id,
                'check_out_time' => $booking->check_out_time,
                'status' => $booking->status
            ]
        ]);
    }

    public function extend(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'booking_id' => 'required|exists:hm_bookings,id',
            'room_id' => 'required|exists:hm_rooms,id',
            'extend_start_date' => 'required|date',
            'extend_end_date' => 'required|date|after:extend_start_date',
            'rate' => 'required|numeric|min:0',
            'base_rate' => 'required|numeric|min:0',
            'discount' => 'nullable|numeric|min:0|max:100'
        ]);

        $booking = Booking::with(['room.roomType'])->findOrFail($validated['booking_id']);

        if ($booking->status === 'cancelled') {
            return response()->json([
                'status' => 106,
                'message' => 'Cannot extend cancelled booking'
            ], 400);
        }

        DB::beginTransaction();
        try {
            $startDate = Carbon::parse($validated['extend_start_date']);
            $endDate = Carbon::parse($validated['extend_end_date']);
            
            // Create booking details for extended days
            $currentDate = $startDate->copy();
            while ($currentDate->lt($endDate)) {
                BookingDetail::create([
                    'booking_id' => $booking->id,
                    'room_id' => $validated['room_id'],
                    'booking_date' => $currentDate->format('Y-m-d'),
                    'status' => 'booked',
                    'rate' => $validated['rate'],  // Use rate as provided
                    'base_rate' => $validated['base_rate'],  // Store base_rate for record
                    'created_by' => auth()->id()
                ]);
                $currentDate->addDay();
            }

            // Update booking with new check-out date and extension note
            $extensionNote = sprintf(
                "Extended from %s to %s with rate %s (base rate: %s)%s",
                $startDate->format('Y-m-d'),
                $endDate->format('Y-m-d'),
                number_format($validated['rate'], 2),
                number_format($validated['base_rate'], 2),
                isset($validated['discount']) ? " (with {$validated['discount']}% discount)" : ""
            );
            
            $booking->update([
                'check_out' => $endDate,
                'rate' => $validated['rate'],  // Use rate as provided
                'notes' => $booking->notes ? $booking->notes . "\n" . $extensionNote : $extensionNote,
                'updated_by' => auth()->id()
            ]);

            DB::commit();
            
            // Format response according to documentation
            $response = [
                'id' => $booking->id,
                'room_id' => $validated['room_id'],
                'guest_name' => $booking->guest_name,
                'phone' => $booking->phone,
                'original_check_in' => $booking->check_in->format('Y-m-d'),
                'original_check_out' => $booking->getOriginal('check_out')->format('Y-m-d'),
                'new_check_out' => $endDate->format('Y-m-d'),
                'room_type' => $booking->room->roomType->name ?? null,
                'original_rate' => $booking->getOriginal('rate'),
                'new_rate' => $validated['rate'],
                'base_rate' => $validated['base_rate'],
                'discount' => $validated['discount'] ?? 0,
                'total_amount' => $booking->total_amount,
                'status' => $booking->status
            ];

            return response()->json([
                'status' => 100,
                'message' => 'Booking extended successfully',
                'data' => $response
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'status' => 404,
                'message' => 'An error occurred while extending the booking',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function changeRoom(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'booking_detail_ids' => 'required|array',
            'booking_detail_ids.*' => 'required|exists:hm_booking_details,id',
            'room_id' => 'required|exists:hm_rooms,id',
            'price_difference' => 'required|numeric',
            'rate_difference' => 'required|numeric',
            'base_rate' => 'required|numeric|min:0',
            'rate' => 'required|numeric|min:0'
        ]);

        // Get the first booking detail to check booking status
        $firstDetail = BookingDetail::with(['booking', 'room'])->findOrFail($validated['booking_detail_ids'][0]);
        $booking = $firstDetail->booking;

        // Check if booking has ended
        if ($booking->status === 'ended') {
            return response()->json([
                'status' => 106,
                'message' => 'Cannot modify ended booking'
            ], 400);
        }

        DB::beginTransaction();
        try {
            // Create booking modification record
            $modification = BookingModification::create([
                'booking_id' => $booking->id,
                'booking_detail_ids' => $validated['booking_detail_ids'],
                'modification_type' => 'room_change',
                'old_room_id' => $firstDetail->room_id,
                'new_room_id' => $validated['room_id'],
                'old_rate' => $firstDetail->rate,
                'new_rate' => $validated['rate'],
                'base_rate' => $validated['base_rate'],
                'price_difference' => $validated['price_difference'],
                'rate_difference' => $validated['rate_difference'],
                'requested_by' => auth()->id(),
                'requested_at' => now(),
                'status' => 'requested'
            ]);

            // Update booking details to pending approval
            BookingDetail::whereIn('id', $validated['booking_detail_ids'])
                ->update([
                    'applied' => '0',
                    'applied_status' => 'requested',
                    'comments' => 'Room change request pending approval'
                ]);

            // Add note to booking
            $booking->update([
                'notes' => $booking->notes ? $booking->notes . "\n" . sprintf(
                    "Room change requested from %s to %s with rate from %s to %s (base rate: %s) with price difference of %s. Pending approval.",
                    $firstDetail->room->room_number ?? 'Unknown',
                    Room::find($validated['room_id'])->room_number ?? 'Unknown',
                    number_format($firstDetail->rate, 2),
                    number_format($validated['rate'], 2),
                    number_format($validated['base_rate'], 2),
                    number_format($validated['price_difference'], 2)
                ) : sprintf(
                    "Room change requested from %s to %s with rate from %s to %s (base rate: %s) with price difference of %s. Pending approval.",
                    $firstDetail->room->room_number ?? 'Unknown',
                    Room::find($validated['room_id'])->room_number ?? 'Unknown',
                    number_format($firstDetail->rate, 2),
                    number_format($validated['rate'], 2),
                    number_format($validated['base_rate'], 2),
                    number_format($validated['price_difference'], 2)
                ),
                'updated_by' => auth()->id()
            ]);

            DB::commit();

            // Get the new room for response
            $newRoom = Room::with('roomType')->find($validated['room_id']);

            // Format response according to documentation
            $response = [
                'id' => $booking->id,
                'room_id' => $validated['room_id'],
                'guest_name' => $booking->guest_name,
                'phone' => $booking->phone,
                'check_in' => $booking->check_in->format('Y-m-d'),
                'check_out' => $booking->check_out->format('Y-m-d'),
                'room_type' => $newRoom->roomType->name ?? null,
                'original_rate' => $firstDetail->rate,
                'new_rate' => $validated['rate'],
                'rate_difference' => $validated['rate_difference'],
                'price_difference' => $validated['price_difference'],
                'status' => 'pending_approval',
                'modification_id' => $modification->id
            ];

            return response()->json([
                'status' => 100,
                'message' => 'Room change request submitted successfully. Pending approval.',
                'data' => $response
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'status' => 404,
                'message' => 'An error occurred while submitting room change request',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function requestCancellation(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'booking_detail_ids' => 'required|array|min:1',
            'booking_detail_ids.*' => 'required|exists:hm_booking_details,id',
            'cancel_reason' => 'required|string'
        ]);

        // Get all booking details with their booking and room information
        $bookingDetails = BookingDetail::with(['booking.room'])
            ->whereIn('id', $validated['booking_detail_ids'])
            ->get();

        if ($bookingDetails->isEmpty()) {
            return response()->json([
                'status' => 404,
                'message' => 'No booking details found'
            ], 404);
        }

        // Check if all booking details belong to the same booking
        $bookingIds = $bookingDetails->pluck('booking_id')->unique();
        if ($bookingIds->count() > 1) {
            return response()->json([
                'status' => 400,
                'message' => 'All booking details must belong to the same booking'
            ], 400);
        }

        $booking = $bookingDetails->first()->booking;
        
        // Separate booking details by status
        $directCancelDetails = $bookingDetails->whereIn('status', ['booked', 'confirmed']);
        $approvalRequiredDetails = $bookingDetails->where('status', 'checked_in');
        
        $directCancelledIds = [];
        $modificationIds = [];
        $errors = [];

        DB::beginTransaction();
        try {
            // Handle direct cancellations for booked/confirmed details
            if ($directCancelDetails->isNotEmpty()) {
                $directCancelIds = $directCancelDetails->pluck('id')->toArray();
                
                BookingDetail::whereIn('id', $directCancelIds)
                    ->update([
                        'status' => 'cancelled',
                        'comments' => $validated['cancel_reason'],
                        'updated_by' => auth()->id()
                    ]);
                
                $directCancelledIds = $directCancelIds;
            }

            // Handle approval-required cancellations for checked_in details
            if ($approvalRequiredDetails->isNotEmpty()) {
                $approvalRequiredIds = $approvalRequiredDetails->pluck('id')->toArray();
                
                // Create booking modification record for check-in cancellation
                $modification = BookingModification::create([
                    'booking_id' => $booking->id,
                    'booking_detail_ids' => $approvalRequiredIds,
                    'modification_type' => 'checkin_cancellation',
                    'old_room_id' => $booking->room_id,
                    'new_room_id' => null, // No new room for cancellation
                    'old_rate' => $approvalRequiredDetails->first()->rate,
                    'new_rate' => 0, // No rate for cancellation
                    'base_rate' => $approvalRequiredDetails->first()->base_rate,
                    'price_difference' => -$approvalRequiredDetails->sum('rate'), // Negative for cancellation
                    'rate_difference' => -$approvalRequiredDetails->first()->rate,
                    'requested_by' => auth()->id(),
                    'requested_at' => now(),
                    'status' => 'requested',
                    'comments' => $validated['cancel_reason']
                ]);

                // Update booking details to pending approval
                BookingDetail::whereIn('id', $approvalRequiredIds)
                    ->update([
                        'applied' => '0',
                        'applied_status' => 'requested',
                        'comments' => 'Check-in cancellation request pending approval'
                    ]);

                $modificationIds = $approvalRequiredIds;
            }

            // Check if all booking details for this booking are now cancelled or pending cancellation
            $remainingActiveDetails = BookingDetail::where('booking_id', $booking->id)
                ->whereNotIn('status', ['cancelled'])
                ->whereNotIn('applied_status', ['requested'])
                ->count();

            // Update main booking status only if all details are cancelled or pending cancellation
            if ($remainingActiveDetails === 0) {
                $booking->update([
                    'status' => 'cancelled',
                    'cancelled_at' => now(),
                    'cancel_reason' => $validated['cancel_reason'],
                    'updated_by' => auth()->id()
                ]);
            } else {
                // Add cancellation note to booking
                $cancellationNote = sprintf(
                    "Partial cancellation requested: %s details cancelled directly, %s details pending approval. Reason: %s",
                    count($directCancelledIds),
                    count($modificationIds),
                    $validated['cancel_reason']
                );
                
                $booking->update([
                    'notes' => $booking->notes ? $booking->notes . "\n" . $cancellationNote : $cancellationNote,
                    'updated_by' => auth()->id()
                ]);
            }

            DB::commit();

            // Prepare response
            $response = [
                'booking_id' => $booking->id,
                'guest_name' => $booking->guest_name,
                'cancel_reason' => $validated['cancel_reason'],
                'direct_cancelled_count' => count($directCancelledIds),
                'approval_required_count' => count($modificationIds),
                'booking_status' => $booking->status,
                'direct_cancelled_ids' => $directCancelledIds,
                'approval_required_ids' => $modificationIds
            ];

            // Add modification info if approval is required
            if (!empty($modificationIds)) {
                $response['modification_id'] = $modification->id ?? null;
                $response['approval_status'] = 'pending';
            }

            $message = sprintf(
                'Cancellation request processed. %s details cancelled directly, %s details pending approval.',
                count($directCancelledIds),
                count($modificationIds)
            );

            return response()->json([
                'status' => 100,
                'message' => $message,
                'data' => $response
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'status' => 500,
                'message' => 'An error occurred while processing cancellation request',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function checkOutByBooking(Request $request, $bookingId): JsonResponse
    {
        // Find the booking with all its details
        $booking = Booking::with(['details'])->find($bookingId);

        if (!$booking) {
            return response()->json([
                'status' => 404,
                'message' => 'Booking not found'
            ], 404);
        }

        // Get all booking details for this booking
        $bookingDetails = $booking->details;

        // Check if at least one booking detail is checked in
        $checkedInDetails = $bookingDetails->where('status', 'checked_in');
        if ($checkedInDetails->isEmpty()) {
            return response()->json([
                'status' => 400,
                'message' => 'Cannot check out: No booking details are currently checked in'
            ], 400);
        }

        // Check if there are any booking details with status requested, booked, or confirmed
        $activeDetails = $bookingDetails->whereIn('status', ['requested', 'booked', 'confirmed']);
        if ($activeDetails->isNotEmpty()) {
            return response()->json([
                'status' => 400,
                'message' => 'Cannot check out: There are active booking details that are not checked in',
                'data' => [
                    'active_details' => $activeDetails->map(function ($detail) {
                        return [
                            'id' => $detail->id,
                            'booking_date' => $detail->booking_date->format('Y-m-d'),
                            'status' => $detail->status
                        ];
                    })
                ]
            ], 400);
        }

        // Validate request body
        $validated = $request->validate([
            'notes' => 'nullable|string'
        ]);

        DB::beginTransaction();
        try {
            // Update all checked-in booking details to checked_out
            BookingDetail::where('booking_id', $bookingId)
                ->where('status', 'checked_in')
                ->update([
                    'status' => 'checked_out',
                    'updated_by' => auth()->id()
                ]);

            // Update booking status and check_out_time
            $booking->update([
                'status' => 'checked_out',
                'check_out_time' => now(),
                'notes' => $validated['notes'] ?? $booking->notes,
                'updated_by' => auth()->id()
            ]);

            DB::commit();

            // Get updated booking details for response
            $updatedDetails = BookingDetail::where('booking_id', $bookingId)
                ->where('status', 'checked_out')
                ->get();

            return response()->json([
                'status' => 100,
                'message' => 'Guest checked out successfully',
                'data' => [
                    'booking_id' => $booking->id,
                    'guest_name' => $booking->guest_name,
                    'room_number' => $booking->room->room_number ?? null,
                    'check_out_time' => $booking->check_out_time,
                    'booking_status' => $booking->status,
                    'checked_out_details' => $updatedDetails->map(function ($detail) {
                        return [
                            'id' => $detail->id,
                            'booking_date' => $detail->booking_date->format('Y-m-d'),
                            'status' => $detail->status,
                            'rate' => $detail->rate
                        ];
                    }),
                    'total_checked_out' => $updatedDetails->count()
                ]
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'status' => 500,
                'message' => 'Error during check-out',
                'error' => $e->getMessage()
            ], 500);
        }
    }
} 