<?php

namespace App\HotelManagement\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use App\HotelManagement\Models\RoomType;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;

class RoomTypeController extends Controller
{
    /**
     * Display a listing of room types.
     */
    public function index(): JsonResponse
    {
        try {
            $roomTypes = RoomType::with(['rooms', 'amenities'])->get();
            
            Log::info('Room types retrieved successfully', [
                'count' => $roomTypes->count()
            ]);

            return response()->json([
                'status' => 100,
                'message' => 'Room types retrieved successfully',
                'data' => $roomTypes
            ]);
        } catch (\Exception $e) {
            Log::error('Error retrieving room types', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return response()->json([
                'status' => 500,
                'message' => 'An error occurred while retrieving room types'
            ], 500);
        }
    }

    /**
     * Display the specified room type.
     */
    public function show(RoomType $roomType): JsonResponse
    {
        try {
            $roomType->load(['rooms', 'amenities']);
            
            Log::info('Room type retrieved successfully', [
                'id' => $roomType->id,
                'name' => $roomType->name
            ]);

            return response()->json([
                'status' => 100,
                'message' => 'Room type retrieved successfully',
                'data' => $roomType
            ]);
        } catch (\Exception $e) {
            Log::error('Error retrieving room type', [
                'id' => $roomType->id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return response()->json([
                'status' => 500,
                'message' => 'An error occurred while retrieving the room type'
            ], 500);
        }
    }

    /**
     * Store a newly created room type.
     */
    public function store(Request $request): JsonResponse
    {
        try {
            DB::beginTransaction();

            $validator = Validator::make($request->all(), [
                'name' => 'required|string|max:255|unique:hm_room_types,name',
                'description' => 'required|string',
                'base_price' => 'required|numeric|min:0',
                'capacity' => 'required|integer|min:1',
                'amenities' => 'nullable|array',
                'amenities.*' => 'exists:hm_amenities,id'
            ]);

            if ($validator->fails()) {
                DB::rollBack();
                return response()->json([
                    'status' => 102,
                    'message' => 'Required parameters are missing',
                    'errors' => $validator->errors()
                ], 422);
            }

            // Create room type without created_by if user is not authenticated
            $roomTypeData = $request->only(['name', 'description', 'base_price', 'capacity']);
            if (auth()->check()) {
                $roomTypeData['created_by'] = auth()->id();
            }

            $roomType = RoomType::create($roomTypeData);

            // Attach amenities if provided
            if ($request->has('amenities')) {
                $roomType->amenities()->attach($request->amenities);
            }

            DB::commit();

            // Load relationships for response
            $roomType->load('amenities');

            Log::info('Room type created successfully', [
                'id' => $roomType->id,
                'name' => $roomType->name,
                'amenities' => $roomType->amenities->pluck('id')
            ]);

            return response()->json([
                'status' => 100,
                'message' => 'Room type created successfully',
                'data' => $roomType
            ], 201);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error creating room type', [
                'request_data' => $request->all(),
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return response()->json([
                'status' => 500,
                'message' => 'An error occurred while creating the room type: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Update the specified room type.
     */
    public function update(Request $request, RoomType $roomType): JsonResponse
    {
        try {
            DB::beginTransaction();

            $validator = Validator::make($request->all(), [
                'name' => 'sometimes|required|string|max:255|unique:hm_room_types,name,' . $roomType->id,
                'description' => 'sometimes|required|string',
                'base_price' => 'sometimes|required|numeric|min:0',
                'capacity' => 'sometimes|required|integer|min:1'
            ]);

            if ($validator->fails()) {
                DB::rollBack();
                return response()->json([
                    'status' => 102,
                    'message' => 'Required parameters are missing',
                    'errors' => $validator->errors()
                ], 422);
            }

            Log::info('Starting room type update', [
                'id' => $roomType->id,
                'current_data' => $roomType->toArray(),
                'request_data' => $request->all()
            ]);

            $roomType->update([
                ...$request->all(),
                'updated_by' => auth()->id()
            ]);

            DB::commit();

            Log::info('Room type updated successfully', [
                'id' => $roomType->id,
                'name' => $roomType->name
            ]);

            return response()->json([
                'status' => 100,
                'message' => 'Room type updated successfully',
                'data' => $roomType
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error updating room type', [
                'id' => $roomType->id,
                'request_data' => $request->all(),
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return response()->json([
                'status' => 500,
                'message' => 'An error occurred while updating the room type'
            ], 500);
        }
    }

    /**
     * Remove the specified room type.
     */
    public function destroy(RoomType $roomType): JsonResponse
    {
        try {
            DB::beginTransaction();

            if ($roomType->rooms()->exists()) {
                DB::rollBack();
                return response()->json([
                    'status' => 104,
                    'message' => 'Cannot delete room type with associated rooms'
                ], 400);
            }

            $roomType->delete();

            DB::commit();

            Log::info('Room type deleted successfully', [
                'id' => $roomType->id,
                'name' => $roomType->name
            ]);

            return response()->json([
                'status' => 100,
                'message' => 'Room type deleted successfully'
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error deleting room type', [
                'id' => $roomType->id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return response()->json([
                'status' => 500,
                'message' => 'An error occurred while deleting the room type'
            ], 500);
        }
    }
} 