<?php

namespace App\HotelManagement\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use App\HotelManagement\Models\Room;
use App\HotelManagement\Models\RoomStatus;
use Carbon\Carbon;

class RoomStatusController extends Controller
{
    /**
     * Update room status to cleaning or maintenance
     * Used by receptionist and housekeeper
     */
    public function updateStatus(Request $request): JsonResponse
    {
        try {
            DB::beginTransaction();

            $validator = Validator::make($request->all(), [
                'room_id' => 'required|exists:hm_rooms,id',
                'status' => 'required|in:cleaning,maintenance',
                'comments' => 'nullable|string|max:500'
            ]);

            if ($validator->fails()) {
                DB::rollBack();
                return response()->json([
                    'status' => 102,
                    'message' => 'Required parameters are missing',
                    'errors' => $validator->errors()
                ], 422);
            }

            $room = Room::findOrFail($request->room_id);
            
            // Check if room can be marked for cleaning/maintenance
            if ($room->status === 'occupied') {
                DB::rollBack();
                return response()->json([
                    'status' => 400,
                    'message' => 'Cannot mark occupied room for ' . $request->status
                ], 400);
            }

            // Get or create stock session for today
            $stockSession = $this->getOrCreateStockSession();

            // Update room status
            $room->update([
                'status' => $request->status,
                'notes' => $request->comments
            ]);

            // Check if room status record already exists for today
            $existingStatus = RoomStatus::where('room_id', $room->id)
                ->where('session_date', Carbon::today())
                ->where('stock_session_id', $stockSession->id)
                ->first();

            if ($existingStatus) {
                // Update existing record
                $existingStatus->update([
                    'status' => $request->status,
                    'last_updated_at' => Carbon::now(),
                    'updated_by' => auth()->id(),
                    'comments' => $request->comments
                ]);
            } else {
                // Create new room status record
                RoomStatus::create([
                    'room_id' => $room->id,
                    'session_date' => Carbon::today(),
                    'status' => $request->status,
                    'stock_session_id' => $stockSession->id,
                    'updated_by' => auth()->id(),
                    'comments' => $request->comments
                ]);
            }

            DB::commit();

            Log::info('Room status updated', [
                'room_id' => $room->id,
                'room_number' => $room->room_number,
                'status' => $request->status,
                'updated_by' => auth()->id()
            ]);

            return response()->json([
                'status' => 100,
                'message' => 'Room status updated to ' . $request->status . ' successfully',
                'data' => [
                    'room_id' => $room->id,
                    'room_number' => $room->room_number,
                    'status' => $room->status,
                    'comments' => $room->notes
                ]
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error updating room status', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return response()->json([
                'status' => 500,
                'message' => 'An error occurred while updating room status'
            ], 500);
        }
    }

    /**
     * Get all rooms marked for cleaning
     * Used by housekeeper
     */
    public function getRoomsForCleaning(): JsonResponse
    {
        try {
            $rooms = Room::with(['roomType'])
                ->where('status', 'cleaning')
                ->get()
                ->map(function ($room) {
                    return [
                        'id' => $room->id,
                        'room_number' => $room->room_number,
                        'room_type' => $room->roomType->name,
                        'floor' => $room->floor,
                        'status' => $room->status,
                        'notes' => $room->notes,
                        'marked_for_cleaning_at' => $room->updated_at->format('Y-m-d H:i:s')
                    ];
                });

            return response()->json([
                'status' => 100,
                'message' => 'Rooms for cleaning retrieved successfully',
                'data' => $rooms
            ]);

        } catch (\Exception $e) {
            Log::error('Error retrieving rooms for cleaning', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return response()->json([
                'status' => 500,
                'message' => 'An error occurred while retrieving rooms for cleaning'
            ], 500);
        }
    }

    /**
     * Complete cleaning for a room
     * Used by housekeeper
     */
    public function completeCleaning(Request $request): JsonResponse
    {
        try {
            DB::beginTransaction();

            $validator = Validator::make($request->all(), [
                'room_id' => 'required|exists:hm_rooms,id',
                'comments' => 'nullable|string|max:500'
            ]);

            if ($validator->fails()) {
                DB::rollBack();
                return response()->json([
                    'status' => 102,
                    'message' => 'Required parameters are missing',
                    'errors' => $validator->errors()
                ], 422);
            }

            $room = Room::findOrFail($request->room_id);
            
            // Check if room is actually marked for cleaning
            if ($room->status !== 'cleaning') {
                DB::rollBack();
                return response()->json([
                    'status' => 400,
                    'message' => 'Room is not marked for cleaning'
                ], 400);
            }

            // Get or create stock session for today
            $stockSession = $this->getOrCreateStockSession();

            // Update room status to available
            $room->update([
                'status' => 'available',
                'notes' => $request->comments ?: 'Cleaning completed'
            ]);

            // Check if room status record already exists for today
            $existingStatus = RoomStatus::where('room_id', $room->id)
                ->where('session_date', Carbon::today())
                ->where('stock_session_id', $stockSession->id)
                ->first();

            if ($existingStatus) {
                // Update existing record
                $existingStatus->update([
                    'status' => 'available',
                    'last_updated_at' => Carbon::now(),
                    'updated_by' => auth()->id(),
                    'comments' => $request->comments ?: 'Cleaning completed'
                ]);
            } else {
                // Create new room status record for completion
                RoomStatus::create([
                    'room_id' => $room->id,
                    'session_date' => Carbon::today(),
                    'status' => 'available',
                    'stock_session_id' => $stockSession->id,
                    'updated_by' => auth()->id(),
                    'comments' => $request->comments ?: 'Cleaning completed'
                ]);
            }

            DB::commit();

            Log::info('Room cleaning completed', [
                'room_id' => $room->id,
                'room_number' => $room->room_number,
                'completed_by' => auth()->id()
            ]);

            return response()->json([
                'status' => 100,
                'message' => 'Room cleaning completed successfully',
                'data' => [
                    'room_id' => $room->id,
                    'room_number' => $room->room_number,
                    'status' => $room->status,
                    'comments' => $room->notes
                ]
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error completing room cleaning', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return response()->json([
                'status' => 500,
                'message' => 'An error occurred while completing room cleaning'
            ], 500);
        }
    }

    /**
     * Complete maintenance for a room
     * Used by maintenance staff
     */
    public function completeMaintenance(Request $request): JsonResponse
    {
        try {
            DB::beginTransaction();

            $validator = Validator::make($request->all(), [
                'room_id' => 'required|exists:hm_rooms,id',
                'comments' => 'nullable|string|max:500'
            ]);

            if ($validator->fails()) {
                DB::rollBack();
                return response()->json([
                    'status' => 102,
                    'message' => 'Required parameters are missing',
                    'errors' => $validator->errors()
                ], 422);
            }

            $room = Room::findOrFail($request->room_id);
            
            // Check if room is actually under maintenance
            if ($room->status !== 'maintenance') {
                DB::rollBack();
                return response()->json([
                    'status' => 400,
                    'message' => 'Room is not under maintenance'
                ], 400);
            }

            // Get or create stock session for today
            $stockSession = $this->getOrCreateStockSession();

            // Update room status to available
            $room->update([
                'status' => 'available',
                'notes' => $request->comments ?: 'Maintenance completed'
            ]);

            // Check if room status record already exists for today
            $existingStatus = RoomStatus::where('room_id', $room->id)
                ->where('session_date', Carbon::today())
                ->where('stock_session_id', $stockSession->id)
                ->first();

            if ($existingStatus) {
                // Update existing record
                $existingStatus->update([
                    'status' => 'available',
                    'last_updated_at' => Carbon::now(),
                    'updated_by' => auth()->id(),
                    'comments' => $request->comments ?: 'Maintenance completed'
                ]);
            } else {
                // Create new room status record for completion
                RoomStatus::create([
                    'room_id' => $room->id,
                    'session_date' => Carbon::today(),
                    'status' => 'available',
                    'stock_session_id' => $stockSession->id,
                    'updated_by' => auth()->id(),
                    'comments' => $request->comments ?: 'Maintenance completed'
                ]);
            }

            DB::commit();

            Log::info('Room maintenance completed', [
                'room_id' => $room->id,
                'room_number' => $room->room_number,
                'completed_by' => auth()->id()
            ]);

            return response()->json([
                'status' => 100,
                'message' => 'Room maintenance completed successfully',
                'data' => [
                    'room_id' => $room->id,
                    'room_number' => $room->room_number,
                    'status' => $room->status,
                    'comments' => $room->notes
                ]
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error completing room maintenance', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return response()->json([
                'status' => 500,
                'message' => 'An error occurred while completing room maintenance'
            ], 500);
        }
    }

    /**
     * Get rooms under maintenance
     * Used by maintenance staff
     */
    public function getRoomsUnderMaintenance(): JsonResponse
    {
        try {
            $rooms = Room::with(['roomType'])
                ->where('status', 'maintenance')
                ->get()
                ->map(function ($room) {
                    return [
                        'id' => $room->id,
                        'room_number' => $room->room_number,
                        'room_type' => $room->roomType->name,
                        'floor' => $room->floor,
                        'status' => $room->status,
                        'notes' => $room->notes,
                        'marked_for_maintenance_at' => $room->updated_at->format('Y-m-d H:i:s')
                    ];
                });

            return response()->json([
                'status' => 100,
                'message' => 'Rooms under maintenance retrieved successfully',
                'data' => $rooms
            ]);

        } catch (\Exception $e) {
            Log::error('Error retrieving rooms under maintenance', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return response()->json([
                'status' => 500,
                'message' => 'An error occurred while retrieving rooms under maintenance'
            ], 500);
        }
    }

    /**
     * Get or create stock session for today
     * This is required for the hm_room_status table
     */
    private function getOrCreateStockSession()
    {
        // Try to get existing unverified stock session for today
        $stockSession = DB::table('stock_sessions')
            ->where('store_id', 1) // Assuming hotel has store_id = 1
            ->where('status', 'UNVERIFIED')
            ->whereDate('stock_date', Carbon::today())
            ->first();

        if (!$stockSession) {
            // Create new stock session for today
            $sessionId = DB::table('stock_sessions')->insertGetId([
                'store_id' => 1, // Assuming hotel has store_id = 1
                'stock_date' => Carbon::today(),
                'reference_no' => 'HOTEL_' . Carbon::today()->format('Ymd'),
                'status' => 'UNVERIFIED',
                'opened_by' => auth()->id() ?: 1,
                'created_by' => auth()->id() ?: 1,
                'created_at' => Carbon::now(),
                'updated_at' => Carbon::now()
            ]);

            $stockSession = DB::table('stock_sessions')->find($sessionId);
        }

        return $stockSession;
    }
} 