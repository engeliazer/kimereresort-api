<?php

namespace App\HotelManagement\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use App\HotelManagement\Models\Room;
use Carbon\Carbon;

class RoomController extends Controller
{
    public function index(): JsonResponse
    {
        $rooms = Room::all();
        return response()->json([
            'status' => 100,
            'message' => 'Rooms retrieved successfully',
            'data' => $rooms
        ]);
    }

    public function show($id): JsonResponse
    {
        $room = Room::with(['roomType', 'amenities'])->find($id);

        if (!$room) {
            return response()->json([
                'status' => 404,
                'message' => 'Room not found'
            ], 404);
        }

        return response()->json([
            'status' => 100,
            'message' => 'The Room retrieved successfully',
            'data' => $room
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'room_number' => 'required|string|unique:hm_rooms,room_number',
            'room_type_id' => 'required|exists:hm_room_types,id',
            'floor' => 'required|integer|min:1'
        ]);

        $room = Room::create([
            'room_number' => $validated['room_number'],
            'room_type_id' => $validated['room_type_id'],
            'floor' => $validated['floor'],
            'created_by' => auth()->id()
        ]);

        return response()->json([
            'status' => 100,
            'message' => 'Room created successfully',
            'data' => $room
        ], 201);
    }

    public function update(Request $request, Room $room): JsonResponse
    {
        // Debug logging before validation
        \Log::info('Room before update:', [
            'room_id' => $room->id,
            'current_room_number' => $room->room_number,
            'request_room_number' => $request->room_number,
            'are_equal' => $request->room_number === $room->room_number
        ]);

        $validated = $request->validate([
            'room_number' => [
                'sometimes',
                'string',
                function ($attribute, $value, $fail) use ($room) {
                    // Skip validation if room number is not being changed
                    if ($value === $room->room_number) {
                        return;
                    }

                    $exists = \App\HotelManagement\Models\Room::where('room_number', $value)
                        ->where('id', '!=', $room->id)
                        ->exists();
                    
                    if ($exists) {
                        $fail('The room number has already been taken.');
                    }
                }
            ],
            'room_type_id' => 'sometimes|required|exists:hm_room_types,id',
            'floor' => 'sometimes|required|integer|min:1',
            'status' => 'sometimes|required|in:available,occupied,maintenance,cleaning',
            'notes' => 'nullable|string'
        ]);

        // Debug logging after validation
        \Log::info('Validated data:', $validated);

        // Update the room with validated data
        $room->fill($validated);
        $room->save();

        // Debug logging after save
        \Log::info('Room after update:', [
            'room_id' => $room->id,
            'room_number' => $room->room_number,
            'room_type_id' => $room->room_type_id,
            'room_type' => $room->roomType
        ]);

        // Load the relationship
        $room->load('roomType');

        return response()->json([
            'status' => 100,
            'message' => 'Room updated successfully',
            'data' => $room
        ]);
    }

    public function destroy(Room $room): JsonResponse
    {
        $room->delete();

        return response()->json([
            'status' => 100,
            'message' => 'Room deleted successfully'
        ]);
    }

    public function availability(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'roomNumber' => 'required|integer',
            'checkIn' => 'required|date|after_or_equal:today',
            'checkOut' => 'required|date|after:checkIn'
        ]);

        $room = Room::where('id', $validated['roomNumber'])
            ->with(['roomType', 'bookings' => function ($query) use ($validated) {
                $query->where(function ($q) use ($validated) {
                    $q->whereBetween('check_in', [$validated['checkIn'], $validated['checkOut']])
                        ->orWhereBetween('check_out', [$validated['checkIn'], $validated['checkOut']])
                        ->orWhere(function ($q) use ($validated) {
                            $q->where('check_in', '<=', $validated['checkIn'])
                                ->where('check_out', '>=', $validated['checkOut']);
                        });
                })
                ->whereNotIn('status', ['cancelled', 'checked_out']);
            }])
            ->first();

        if (!$room) {
            return response()->json([
                'success' => false,
                'error' => [
                    'code' => 'ROOM_NOT_FOUND',
                    'message' => 'Room not found'
                ]
            ], 400);
        }

        $conflictingBookings = $room->bookings->map(function ($booking) {
            return [
                'id' => $booking->id,
                'guestName' => $booking->guest_name,
                'checkIn' => $booking->check_in->format('Y-m-d'),
                'checkOut' => $booking->check_out->format('Y-m-d'),
                'status' => $booking->status
            ];
        });

        $isAvailable = $conflictingBookings->isEmpty() && !in_array($room->status, ['maintenance', 'cleaning']);
        
        // Find next available date if room is not available
        $nextAvailableDate = null;
        if (!$isAvailable) {
            $lastBooking = $room->bookings->sortByDesc('check_out')->first();
            if ($lastBooking) {
                $nextAvailableDate = Carbon::parse($lastBooking->check_out)->addDay()->format('Y-m-d');
            }
        }

        return response()->json([
            'success' => true,
            'data' => [
                'isAvailable' => $isAvailable,
                'roomStatus' => $room->status,
                'conflictingBookings' => $conflictingBookings,
                'roomDetails' => [
                    'number' => $room->room_number,
                    'type' => $room->roomType->name,
                    'currentStatus' => $room->status,
                    'nextAvailableDate' => $nextAvailableDate
                ]
            ]
        ]);
    }

    public function available(Request $request)
    {
        try {
            $validated = $request->validate([
                'check_in' => 'required|date',
                'check_out' => 'required|date|after:check_in',
                'room_type' => 'nullable|exists:hm_room_types,id'
            ]);

            $checkIn = Carbon::parse($validated['check_in']);
            $checkOut = Carbon::parse($validated['check_out']);

            $query = Room::with(['roomType', 'amenities'])
                ->whereNotIn('status', ['maintenance', 'cleaning']);

            if ($request->has('room_type')) {
                $query->where('room_type_id', $request->room_type);
            }

            // Load bookings that overlap with the requested date range
            $query->with(['bookings' => function ($query) use ($checkIn, $checkOut) {
                $query->where(function ($q) use ($checkIn, $checkOut) {
                    $q->whereBetween('check_in', [$checkIn, $checkOut])
                        ->orWhereBetween('check_out', [$checkIn, $checkOut])
                        ->orWhere(function ($q) use ($checkIn, $checkOut) {
                            $q->where('check_in', '<=', $checkIn)
                                ->where('check_out', '>=', $checkOut);
                        });
                })
                ->whereNotIn('status', ['cancelled', 'no_show']);
            }]);

            $rooms = $query->get()
                ->filter(function ($room) {
                    // A room is available if it has no active bookings for the date range
                    return $room->bookings->isEmpty();
                })
                ->map(function ($room) {
                    return [
                        'id' => $room->id,
                        'room_number' => $room->room_number,
                        'room_type' => $room->roomType->name,
                        'rate' => $room->roomType->base_price,
                        'floor' => $room->floor,
                        'status' => $room->status,
                        'amenities' => $room->amenities->map(function ($amenity) {
                            return [
                                'id' => $amenity->id,
                                'name' => $amenity->name,
                                'description' => $amenity->description,
                                'icon' => $amenity->icon
                            ];
                        })
                    ];
                });

            if ($rooms->isEmpty()) {
                return response()->json([
                    'status' => 404,
                    'message' => 'No rooms available for the selected criteria'
                ], 404);
            }

            return response()->json([
                'status' => 100,
                'message' => 'Available rooms retrieved successfully',
                'data' => $rooms->values()->all()
            ]);
        } catch (\Exception $e) {
            \Log::error('Error in available method: ' . $e->getMessage());
            return response()->json([
                'status' => 102,
                'message' => 'Required parameters are missing'
            ], 400);
        }
    }
} 