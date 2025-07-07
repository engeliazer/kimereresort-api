<?php

namespace App\HotelManagement\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use App\HotelManagement\Models\HouseKeeping;
use App\HotelManagement\Models\Room;
use Carbon\Carbon;
use App\HotelManagement\Models\HousekeepingMaterial;

class HouseKeepingController extends Controller
{
    /**
     * Create a new housekeeping assignment
     */
    public function createAssignment(Request $request): JsonResponse
    {
        try {
            DB::beginTransaction();

            $validator = Validator::make($request->all(), [
                'room_id' => 'required|exists:hm_rooms,id',
                'assignee' => 'required|exists:users,id',
                'materials' => 'nullable|array',
                'materials.*.id' => 'required|integer|min:1',
                'materials.*.quantity' => 'required|integer|min:1'
            ]);

            if ($validator->fails()) {
                DB::rollBack();
                return response()->json([
                    'status' => 102,
                    'message' => 'Required parameters are missing',
                    'errors' => $validator->errors()
                ], 422);
            }

            // Get or create stock session for today
            $stockSession = $this->getOrCreateStockSession();

            // Check if room already has an active assignment for today
            $existingAssignment = HouseKeeping::where('room_id', $request->room_id)
                ->where('session_id', $stockSession->id)
                ->where('status', '!=', HouseKeeping::STATUS_COMPLETED)
                ->first();

            if ($existingAssignment) {
                DB::rollBack();
                return response()->json([
                    'status' => 400,
                    'message' => 'Room already has an active housekeeping assignment'
                ], 400);
            }

            // Create housekeeping assignment
            $houseKeeping = HouseKeeping::create([
                'room_id' => $request->room_id,
                'session_id' => $stockSession->id,
                'assignee' => $request->assignee,
                'status' => HouseKeeping::STATUS_IN_PROGRESS,
                'materials' => $request->materials,
                'created_by' => auth()->id()
            ]);

            DB::commit();

            // Load relationships for response
            $houseKeeping->load(['room', 'assigneeUser']);

            Log::info('Housekeeping assignment created', [
                'assignment_id' => $houseKeeping->id,
                'room_id' => $houseKeeping->room_id,
                'assignee' => $houseKeeping->assignee,
                'created_by' => auth()->id()
            ]);

            return response()->json([
                'status' => 100,
                'message' => 'Housekeeping assignment created successfully',
                'data' => [
                    'id' => $houseKeeping->id,
                    'room' => [
                        'id' => $houseKeeping->room->id,
                        'room_number' => $houseKeeping->room->room_number,
                        'room_type' => $houseKeeping->room->roomType->name ?? null,
                        'floor' => $houseKeeping->room->floor
                    ],
                    'assignee' => [
                        'id' => $houseKeeping->assigneeUser->id,
                        'name' => $houseKeeping->assigneeUser->first_name . ' ' . $houseKeeping->assigneeUser->last_name
                    ],
                    'status' => $houseKeeping->status,
                    'materials' => $this->enrichMaterialsWithNames($houseKeeping->materials),
                    'created_at' => $houseKeeping->created_at->format('Y-m-d H:i:s')
                ]
            ], 201);

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error creating housekeeping assignment', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return response()->json([
                'status' => 500,
                'message' => 'An error occurred while creating housekeeping assignment'
            ], 500);
        }
    }

    /**
     * Update materials for a housekeeping assignment
     */
    public function updateMaterials(Request $request, $id): JsonResponse
    {
        try {
            DB::beginTransaction();

            // Debug logging
            Log::info('updateMaterials called', [
                'request_data' => $request->all(),
                'materials' => $request->materials
            ]);

            $validator = Validator::make($request->all(), [
                'materials' => 'required|array',
                'materials.*.id' => 'required|integer|min:1',
                'materials.*.quantity' => 'required|integer|min:1'
            ]);

            // Debug logging for validation
            Log::info('Validation rules applied', [
                'rules' => [
                    'materials' => 'required|array',
                    'materials.*.id' => 'required|integer|min:1',
                    'materials.*.quantity' => 'required|integer|min:1'
                ]
            ]);

            if ($validator->fails()) {
                DB::rollBack();
                Log::error('Validation failed', [
                    'errors' => $validator->errors()->toArray()
                ]);
                return response()->json([
                    'status' => 102,
                    'message' => 'Required parameters are missing',
                    'errors' => $validator->errors()
                ], 422);
            }

            $houseKeeping = HouseKeeping::findOrFail($id);

            // Update materials
            $houseKeeping->update([
                'materials' => $request->materials,
                'updated_by' => auth()->id()
            ]);

            DB::commit();

            Log::info('Housekeeping materials updated', [
                'assignment_id' => $houseKeeping->id,
                'materials' => $request->materials,
                'updated_by' => auth()->id()
            ]);

            return response()->json([
                'status' => 100,
                'message' => 'Housekeeping materials updated successfully',
                'data' => [
                    'id' => $houseKeeping->id,
                    'materials' => $this->enrichMaterialsWithNames($houseKeeping->materials),
                    'updated_at' => $houseKeeping->updated_at->format('Y-m-d H:i:s')
                ]
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error updating housekeeping materials', [
                'assignment_id' => $id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return response()->json([
                'status' => 500,
                'message' => 'An error occurred while updating housekeeping materials'
            ], 500);
        }
    }

    /**
     * Update status for a housekeeping assignment
     */
    public function updateStatus(Request $request, $id): JsonResponse
    {
        try {
            DB::beginTransaction();

            $validator = Validator::make($request->all(), [
                'status' => 'required|in:' . implode(',', HouseKeeping::HOUSEKEEPING_STATUSES)
            ]);

            if ($validator->fails()) {
                DB::rollBack();
                return response()->json([
                    'status' => 102,
                    'message' => 'Required parameters are missing',
                    'errors' => $validator->errors()
                ], 422);
            }

            $houseKeeping = HouseKeeping::findOrFail($id);

            // Update status
            $houseKeeping->update([
                'status' => $request->status,
                'updated_by' => auth()->id()
            ]);

            // If status is completed, also update room status to available
            if ($request->status === HouseKeeping::STATUS_COMPLETED) {
                $room = Room::find($houseKeeping->room_id);
                if ($room && $room->status === 'cleaning') {
                    $room->update([
                        'status' => 'available',
                        'notes' => 'Housekeeping completed'
                    ]);
                }
            }

            DB::commit();

            Log::info('Housekeeping status updated', [
                'assignment_id' => $houseKeeping->id,
                'status' => $request->status,
                'updated_by' => auth()->id()
            ]);

            return response()->json([
                'status' => 100,
                'message' => 'Housekeeping status updated successfully',
                'data' => [
                    'id' => $houseKeeping->id,
                    'status' => $houseKeeping->status,
                    'updated_at' => $houseKeeping->updated_at->format('Y-m-d H:i:s')
                ]
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error updating housekeeping status', [
                'assignment_id' => $id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return response()->json([
                'status' => 500,
                'message' => 'An error occurred while updating housekeeping status'
            ], 500);
        }
    }

    /**
     * Get all housekeeping assignments for today
     */
    public function getAssignments(Request $request): JsonResponse
    {
        try {
            $stockSession = $this->getOrCreateStockSession();

            $query = HouseKeeping::with(['room.roomType', 'assigneeUser'])
                ->where('session_id', $stockSession->id);

            // Filter by status if provided
            if ($request->has('status') && in_array($request->status, HouseKeeping::HOUSEKEEPING_STATUSES)) {
                $query->where('status', $request->status);
            }

            // Filter by assignee if provided
            if ($request->has('assignee')) {
                $query->where('assignee', $request->assignee);
            }

            $assignments = $query->get()->map(function ($assignment) {
                return [
                    'id' => $assignment->id,
                    'room' => [
                        'id' => $assignment->room->id,
                        'room_number' => $assignment->room->room_number,
                        'room_type' => $assignment->room->roomType->name ?? null,
                        'floor' => $assignment->room->floor
                    ],
                    'assignee' => [
                        'id' => $assignment->assigneeUser->id,
                        'name' => $assignment->assigneeUser->first_name . ' ' . $assignment->assigneeUser->last_name
                    ],
                    'status' => $assignment->status,
                    'materials_status' => $assignment->materials_status,
                    'materials' => $this->enrichMaterialsWithNames($assignment->materials),
                    'created_at' => $assignment->created_at->format('Y-m-d H:i:s'),
                    'updated_at' => $assignment->updated_at->format('Y-m-d H:i:s')
                ];
            });

            return response()->json([
                'status' => 100,
                'message' => 'Housekeeping assignments retrieved successfully',
                'data' => $assignments
            ]);

        } catch (\Exception $e) {
            Log::error('Error retrieving housekeeping assignments', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return response()->json([
                'status' => 500,
                'message' => 'An error occurred while retrieving housekeeping assignments'
            ], 500);
        }
    }

    /**
     * Get assignment details by ID (for debugging)
     */
    public function getAssignmentById(Request $request, $id): JsonResponse
    {
        try {
            $assignment = HouseKeeping::with(['room.roomType', 'assigneeUser'])
                ->find($id);

            if (!$assignment) {
                return response()->json([
                    'status' => 404,
                    'message' => 'Assignment not found'
                ], 404);
            }

            return response()->json([
                'status' => 100,
                'message' => 'Assignment details retrieved successfully',
                'data' => [
                    'id' => $assignment->id,
                    'room' => [
                        'id' => $assignment->room->id,
                        'room_number' => $assignment->room->room_number,
                        'room_type' => $assignment->room->roomType->name ?? null,
                        'floor' => $assignment->room->floor
                    ],
                    'assignee' => [
                        'id' => $assignment->assigneeUser->id,
                        'name' => $assignment->assigneeUser->first_name . ' ' . $assignment->assigneeUser->last_name
                    ],
                    'status' => $assignment->status,
                    'materials_status' => $assignment->materials_status,
                    'materials' => $this->enrichMaterialsWithNames($assignment->materials),
                    'created_at' => $assignment->created_at->format('Y-m-d H:i:s'),
                    'updated_at' => $assignment->updated_at->format('Y-m-d H:i:s')
                ]
            ]);

        } catch (\Exception $e) {
            Log::error('Error retrieving assignment details', [
                'assignment_id' => $id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return response()->json([
                'status' => 500,
                'message' => 'An error occurred while retrieving assignment details'
            ], 500);
        }
    }

    /**
     * Enrich materials array with product names
     */
    private function enrichMaterialsWithNames($materials)
    {
        if (!$materials || !is_array($materials)) {
            return $materials;
        }

        $enrichedMaterials = [];
        foreach ($materials as $material) {
            $productName = 'Unknown Product';
            $productId = null;
            
            // Handle both old structure (just 'id') and new structure ('id' + 'product_id')
            if (isset($material['product_id'])) {
                $productId = $material['product_id'];
            } elseif (isset($material['id'])) {
                $productId = $material['id'];
            }
            
            // Get product name from database
            if ($productId) {
                $product = DB::table('products')
                    ->where('id', $productId)
                    ->select('name')
                    ->first();
                
                if ($product) {
                    $productName = $product->name;
                }
            }

            $enrichedMaterials[] = [
                'id' => $material['id'] ?? null,
                'product_id' => $material['product_id'] ?? $material['id'] ?? null,
                'quantity' => $material['quantity'] ?? null,
                'name' => $productName
            ];
        }

        return $enrichedMaterials;
    }

    /**
     * Get or create stock session for today
     * This is required for the hm_house_keeping table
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

    /**
     * Confirm materials for a housekeeping assignment
     */
    public function confirmMaterials(Request $request): JsonResponse
    {
        try {
            DB::beginTransaction();

            $validator = Validator::make($request->all(), [
                'id' => 'sometimes|exists:hm_house_keeping,id',
                'assignment_id' => 'sometimes|exists:hm_house_keeping,id',
                'materials' => 'required|array',
                'materials.*.id' => 'required|integer|min:1',
                'materials.*.product_id' => 'required|numeric|min:1',
                'materials.*.quantity' => 'required|integer|min:1',
                'notes' => 'nullable|string|max:500'
            ]);

            // Get assignment ID from either top level or materials array
            $assignmentId = null;
            
            if ($request->has('id')) {
                $assignmentId = $request->id;
            } elseif ($request->has('assignment_id')) {
                $assignmentId = $request->assignment_id;
            } elseif (!empty($request->materials) && isset($request->materials[0]['id'])) {
                // Extract assignment ID from first material's id field
                $assignmentId = $request->materials[0]['id'];
                
                // Remove assignment ID from materials and keep only product info
                $materials = collect($request->materials)->map(function ($material) {
                    return [
                        'product_id' => (int) $material['product_id'],
                        'quantity' => (int) $material['quantity']
                    ];
                })->toArray();
            }

            if (!$assignmentId) {
                return response()->json([
                    'status' => 102,
                    'message' => 'Required parameters are missing',
                    'errors' => [
                        'id' => ['Assignment ID is required either at top level or in materials array.']
                    ]
                ], 422);
            }

            if ($validator->fails()) {
                DB::rollBack();
                return response()->json([
                    'status' => 102,
                    'message' => 'Required parameters are missing',
                    'errors' => $validator->errors()
                ], 422);
            }

            $houseKeeping = HouseKeeping::findOrFail($assignmentId);

            // Validate that the assignment exists and materials are not already confirmed
            if ($houseKeeping->materials_status === HouseKeeping::MATERIALS_STATUS_CONFIRMED) {
                DB::rollBack();
                return response()->json([
                    'status' => 400,
                    'message' => 'Materials already confirmed for this assignment',
                    'data' => [
                        'assignment_id' => $houseKeeping->id,
                        'current_materials_status' => $houseKeeping->materials_status,
                        'current_assignment_status' => $houseKeeping->status,
                        'available_materials_statuses' => array_diff(HouseKeeping::MATERIALS_STATUSES, [HouseKeeping::MATERIALS_STATUS_CONFIRMED])
                    ]
                ], 400);
            }

            // Get or create stock session
            $stockSession = $this->getOrCreateStockSession();

            // Use materials from request or processed materials
            $finalMaterials = $materials ?? collect($request->materials)->map(function ($material) {
                return [
                    'product_id' => (int) $material['product_id'],
                    'quantity' => (int) $material['quantity']
                ];
            })->toArray();

            // Insert records into hm_housekeeping_materials table
            foreach ($finalMaterials as $material) {
                DB::table('hm_housekeeping_materials')->updateOrInsert(
                    [
                        'assignment_id' => $assignmentId,
                        'product_id' => $material['product_id'],
                        'session_id' => $stockSession->id
                    ],
                    [
                        'quantity' => $material['quantity'],
                        'status' => HousekeepingMaterial::STATUS_CONFIRMED,
                        'created_by' => auth()->id(),
                        'updated_by' => auth()->id(),
                        'updated_at' => now()
                    ]
                );
            }

            // Update the assignment materials status to confirmed (not the overall status)
            $houseKeeping->update([
                'materials_status' => HouseKeeping::MATERIALS_STATUS_CONFIRMED,
                'notes' => $request->notes,
                'updated_by' => auth()->id()
            ]);

            // Update room status to available
            $room = Room::find($houseKeeping->room_id);
            if ($room) {
                $room->update([
                    'status' => 'available',
                    'notes' => 'Housekeeping completed - materials confirmed'
                ]);

                // Log room status change - use updateOrInsert to handle unique constraint
                DB::table('hm_room_status')->updateOrInsert(
                    [
                        'room_id' => $room->id,
                        'session_date' => now()->toDateString(),
                        'stock_session_id' => $stockSession->id
                    ],
                    [
                        'status' => 'available',
                        'comments' => 'Housekeeping completed - materials confirmed',
                        'updated_by' => auth()->id(),
                        'last_updated_at' => now(),
                        'updated_at' => now()
                    ]
                );
            }

            DB::commit();

            Log::info('Housekeeping materials confirmed', [
                'assignment_id' => $houseKeeping->id,
                'materials' => $finalMaterials,
                'notes' => $request->notes,
                'materials_status' => $houseKeeping->materials_status,
                'confirmed_by' => auth()->id(),
                'room_status_updated' => $room ? $room->id : null
            ]);

            return response()->json([
                'status' => 100,
                'message' => 'Housekeeping materials confirmed successfully',
                'data' => [
                    'id' => $houseKeeping->id,
                    'materials' => $this->enrichMaterialsWithNames($finalMaterials),
                    'notes' => $houseKeeping->notes,
                    'assignment_status' => $houseKeeping->status,
                    'materials_status' => $houseKeeping->materials_status,
                    'room_status' => $room ? $room->status : null,
                    'confirmed_at' => $houseKeeping->updated_at->format('Y-m-d H:i:s'),
                    'confirmed_by' => auth()->id()
                ]
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error confirming housekeeping materials', [
                'assignment_id' => $request->assignment_id ?? $request->id ?? 'not provided',
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return response()->json([
                'status' => 500,
                'message' => 'An error occurred while confirming housekeeping materials'
            ], 500);
        }
    }

    /**
     * Get comprehensive housekeeping reports
     */
    public function getReports(Request $request): JsonResponse
    {
        try {
            // Get date from request, default to today
            $date = $request->get('date', now()->format('Y-m-d'));
            $reportDate = Carbon::parse($date);

            // Get stock session for the specified date
            $stockSession = DB::table('stock_sessions')
                ->where('store_id', 1)
                ->whereDate('stock_date', $reportDate)
                ->first();

            if (!$stockSession) {
                return response()->json([
                    'status' => 404,
                    'message' => 'No data found for the specified date'
                ], 404);
            }

            // Get all assignments for the date
            $assignments = HouseKeeping::with(['room.roomType', 'assigneeUser'])
                ->where('session_id', $stockSession->id)
                ->get();

            // Calculate summary statistics
            $totalAssignments = $assignments->count();
            $completedAssignments = $assignments->where('status', 'completed')->count();
            $pendingAssignments = $assignments->where('status', 'in progress')->count();
            $inProgressAssignments = $assignments->where('status', 'do not disturb')->count();

            $totalMaterialRequests = $assignments->where('materials_status', '!=', null)->count();
            $confirmedMaterialRequests = $assignments->where('materials_status', 'confirmed')->count();
            $pendingMaterialRequests = $assignments->where('materials_status', 'pending')->count();

            // Assignments by status
            $assignmentsByStatus = [];
            $statuses = ['completed', 'in progress', 'do not disturb'];
            foreach ($statuses as $status) {
                $count = $assignments->where('status', $status)->count();
                $percentage = $totalAssignments > 0 ? round(($count / $totalAssignments) * 100, 1) : 0;
                $assignmentsByStatus[] = [
                    'status' => $status,
                    'count' => $count,
                    'percentage' => $percentage
                ];
            }

            // Assignments by assignee
            $assignmentsByAssignee = [];
            $assigneeGroups = $assignments->groupBy('assignee');
            foreach ($assigneeGroups as $assigneeId => $assigneeAssignments) {
                $assignee = $assigneeAssignments->first()->assigneeUser;
                $totalAssigneeAssignments = $assigneeAssignments->count();
                $completedAssigneeAssignments = $assigneeAssignments->where('status', 'completed')->count();
                $pendingAssigneeAssignments = $assigneeAssignments->where('status', 'in progress')->count();
                $inProgressAssigneeAssignments = $assigneeAssignments->where('status', 'do not disturb')->count();
                $completionRate = $totalAssigneeAssignments > 0 ? round(($completedAssigneeAssignments / $totalAssigneeAssignments) * 100, 1) : 0;

                $assignmentsByAssignee[] = [
                    'assignee_id' => $assigneeId,
                    'assignee_name' => $assignee->first_name . ' ' . $assignee->last_name,
                    'total_assignments' => $totalAssigneeAssignments,
                    'completed_assignments' => $completedAssigneeAssignments,
                    'pending_assignments' => $pendingAssigneeAssignments,
                    'in_progress_assignments' => $inProgressAssigneeAssignments,
                    'completion_rate' => $completionRate
                ];
            }

            // Assignments by room type
            $assignmentsByRoomType = [];
            $roomTypeGroups = $assignments->groupBy('room.roomType.name');
            foreach ($roomTypeGroups as $roomTypeName => $roomTypeAssignments) {
                $count = $roomTypeAssignments->count();
                $percentage = $totalAssignments > 0 ? round(($count / $totalAssignments) * 100, 1) : 0;
                $assignmentsByRoomType[] = [
                    'room_type' => $roomTypeName ?? 'Unknown',
                    'count' => $count,
                    'percentage' => $percentage
                ];
            }

            // Material requests by status
            $materialRequestsByStatus = [];
            $materialStatuses = ['pending', 'confirmed', 'used', 'returned'];
            foreach ($materialStatuses as $materialStatus) {
                $count = $assignments->where('materials_status', $materialStatus)->count();
                $percentage = $totalMaterialRequests > 0 ? round(($count / $totalMaterialRequests) * 100, 1) : 0;
                $materialRequestsByStatus[] = [
                    'status' => $materialStatus,
                    'count' => $count,
                    'percentage' => $percentage
                ];
            }

            // Daily completion trends (last 7 days)
            $dailyCompletionTrends = [];
            for ($i = 6; $i >= 0; $i--) {
                $trendDate = $reportDate->copy()->subDays($i);
                $trendSession = DB::table('stock_sessions')
                    ->where('store_id', 1)
                    ->whereDate('stock_date', $trendDate)
                    ->first();

                if ($trendSession) {
                    $trendAssignments = HouseKeeping::where('session_id', $trendSession->id)->get();
                    $completedTrendAssignments = $trendAssignments->where('status', 'completed')->count();
                    $newTrendAssignments = $trendAssignments->where('created_at', '>=', $trendDate->startOfDay())->count();

                    $dailyCompletionTrends[] = [
                        'date' => $trendDate->format('Y-m-d'),
                        'completed_assignments' => $completedTrendAssignments,
                        'new_assignments' => $newTrendAssignments
                    ];
                }
            }

            // Top materials requested
            $topMaterialsRequested = [];
            $materialRequests = DB::table('hm_housekeeping_materials')
                ->join('products', 'hm_housekeeping_materials.product_id', '=', 'products.id')
                ->where('hm_housekeeping_materials.session_id', $stockSession->id)
                ->select(
                    'hm_housekeeping_materials.product_id',
                    'products.name as product_name',
                    DB::raw('SUM(hm_housekeeping_materials.quantity) as total_quantity'),
                    DB::raw('COUNT(*) as request_count')
                )
                ->groupBy('hm_housekeeping_materials.product_id', 'products.name')
                ->orderBy('total_quantity', 'desc')
                ->limit(10)
                ->get();

            foreach ($materialRequests as $material) {
                $topMaterialsRequested[] = [
                    'product_id' => (string) $material->product_id,
                    'product_name' => $material->product_name,
                    'total_quantity' => (int) $material->total_quantity,
                    'request_count' => (int) $material->request_count
                ];
            }

            return response()->json([
                'status' => 100,
                'message' => 'Housekeeping reports retrieved successfully',
                'data' => [
                    'summary' => [
                        'total_assignments' => $totalAssignments,
                        'completed_assignments' => $completedAssignments,
                        'pending_assignments' => $pendingAssignments,
                        'in_progress_assignments' => $inProgressAssignments,
                        'total_material_requests' => $totalMaterialRequests,
                        'confirmed_material_requests' => $confirmedMaterialRequests,
                        'pending_material_requests' => $pendingMaterialRequests
                    ],
                    'assignments_by_status' => $assignmentsByStatus,
                    'assignments_by_assignee' => $assignmentsByAssignee,
                    'assignments_by_room_type' => $assignmentsByRoomType,
                    'material_requests_by_status' => $materialRequestsByStatus,
                    'daily_completion_trends' => $dailyCompletionTrends,
                    'top_materials_requested' => $topMaterialsRequested
                ]
            ]);

        } catch (\Exception $e) {
            Log::error('Error retrieving housekeeping reports', [
                'date' => $request->get('date'),
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return response()->json([
                'status' => 500,
                'message' => 'An error occurred while retrieving housekeeping reports'
            ], 500);
        }
    }
} 