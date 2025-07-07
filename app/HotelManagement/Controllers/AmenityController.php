<?php

namespace App\HotelManagement\Controllers;

use App\Http\Controllers\Controller;
use App\HotelManagement\Models\Amenity;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;

class AmenityController extends Controller
{
    /**
     * Display a listing of amenities.
     */
    public function index(): JsonResponse
    {
        $amenities = Amenity::all();
        return response()->json([
            'status' => 100,
            'message' => 'Amenities retrieved successfully',
            'data' => $amenities
        ]);
    }

    /**
     * Display the specified amenity.
     */
    public function show(Amenity $amenity): JsonResponse
    {
        Log::info('Showing amenity', [
            'id' => $amenity->id,
            'data' => $amenity->toArray()
        ]);

        return response()->json([
            'status' => 100,
            'message' => 'Amenity retrieved successfully',
            'data' => $amenity
        ]);
    }

    /**
     * Store a newly created amenity.
     */
    public function store(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'icon' => 'nullable|string|max:255',
            'category' => 'nullable|string|max:255'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => 102,
                'message' => 'Required parameters are missing',
                'errors' => $validator->errors()
            ], 422);
        }

        $amenity = Amenity::create($request->all());
        return response()->json([
            'status' => 100,
            'message' => 'Amenity created successfully',
            'data' => $amenity
        ], 201);
    }

    /**
     * Update the specified amenity.
     */
    public function update(Request $request, $id): JsonResponse
    {
        try {
            DB::beginTransaction();

            // Find the amenity manually first
            $amenity = Amenity::find($id);
            
            if (!$amenity) {
                Log::error('Amenity not found', ['id' => $id]);
                return response()->json([
                    'status' => 404,
                    'message' => 'Amenity not found'
                ], 404);
            }

            Log::info('Starting amenity update', [
                'id' => $amenity->id,
                'current_data' => $amenity->toArray(),
                'request_data' => $request->all()
            ]);

            $validator = Validator::make($request->all(), [
                'name' => 'sometimes|required|string|max:255',
                'description' => 'nullable|string',
                'icon' => 'nullable|string|max:255',
                'category' => 'nullable|string|max:255'
            ]);

            if ($validator->fails()) {
                DB::rollBack();
                return response()->json([
                    'status' => 102,
                    'message' => 'Required parameters are missing',
                    'errors' => $validator->errors()
                ], 422);
            }

            // Update the amenity
            $updateData = $request->only(['name', 'description', 'icon', 'category']);
            Log::info('Attempting to update with data', ['update_data' => $updateData]);

            $updated = $amenity->update($updateData);
            
            if (!$updated) {
                DB::rollBack();
                Log::error('Failed to update amenity', [
                    'id' => $amenity->id,
                    'request_data' => $request->all(),
                    'update_data' => $updateData
                ]);
                
                return response()->json([
                    'status' => 404,
                    'message' => 'Failed to update amenity'
                ], 500);
            }

            DB::commit();

            // Refresh the model to get the updated data
            $amenity->refresh();
            
            Log::info('Amenity updated successfully', [
                'id' => $amenity->id,
                'updated_data' => $amenity->toArray()
            ]);

            return response()->json([
                'status' => 100,
                'message' => 'Amenity updated successfully',
                'data' => $amenity
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error updating amenity', [
                'id' => $id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return response()->json([
                'status' => 404,
                'message' => 'An error occurred while updating the amenity: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Remove the specified amenity.
     */
    public function destroy(Amenity $amenity): JsonResponse
    {
        $amenity->delete();
        return response()->json([
            'status' => 100,
            'message' => 'Amenity deleted successfully'
        ]);
    }
} 