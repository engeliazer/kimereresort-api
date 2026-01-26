<?php

namespace App\Http\Controllers\food;

use App\Http\Controllers\common\BaseController;
use App\Models\common\Approval;
use App\Models\DataValidation;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Exception;

class FoodTypeController extends BaseController
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request): JsonResponse
    {
        $storeId = $request->get('store_id');
        $isActive = $request->get('is_active');
        $approvalStatus = $request->get('approval_status');

        // Normalize is_active so values like "true"/"false"/"1"/"0" work correctly
        if ($isActive !== null) {
            if ($isActive === 'true' || $isActive === 1 || $isActive === '1' || $isActive === true) {
                $isActive = 1;
            } elseif ($isActive === 'false' || $isActive === 0 || $isActive === '0' || $isActive === false) {
                $isActive = 0;
            }
        }

        $query = DB::table('food_types as ft')
            ->join('service_centers as sc', 'ft.store_id', '=', 'sc.id')
            ->leftJoin('users as creator', 'ft.created_by', '=', 'creator.id')
            ->leftJoin('users as updater', 'ft.updated_by', '=', 'updater.id')
            ->select(
                'ft.*',
                'sc.name as store_name',
                DB::raw("CONCAT(creator.first_name, ' ', creator.last_name) as created_by_name"),
                DB::raw("CONCAT(updater.first_name, ' ', updater.last_name) as updated_by_name")
            );

        if ($storeId) {
            $query->where('ft.store_id', '=', $storeId);
        }

        if ($isActive !== null) {
            $query->where('ft.is_active', '=', $isActive);
        }

        if ($approvalStatus) {
            $query->where('ft.approval_status', '=', $approvalStatus);
        }

        $foodTypes = $query->orderBy('ft.name', 'asc')->get();

        $result = [
            'status' => 101,
            'message' => 'Food types retrieved successfully',
            'food_types' => $foodTypes
        ];

        return $this->sendResponse($result, 'Food types retrieved successfully', 201);
    }

    /**
     * Get food types for a specific store
     */
    public function foodTypesPerStore($storeId, Request $request): JsonResponse
    {
        $isActive = $request->get('is_active', true);
        $approvalStatus = $request->get('approval_status');

        // Normalize is_active so values like "true"/"false"/"1"/"0" work correctly
        if ($isActive !== null) {
            if ($isActive === 'true' || $isActive === 1 || $isActive === '1' || $isActive === true) {
                $isActive = 1;
            } elseif ($isActive === 'false' || $isActive === 0 || $isActive === '0' || $isActive === false) {
                $isActive = 0;
            }
        }

        $query = DB::table('food_types as ft')
            ->leftJoin('users as creator', 'ft.created_by', '=', 'creator.id')
            ->leftJoin('users as updater', 'ft.updated_by', '=', 'updater.id')
            ->select(
                'ft.*',
                DB::raw("CONCAT(creator.first_name, ' ', creator.last_name) as created_by_name"),
                DB::raw("CONCAT(updater.first_name, ' ', updater.last_name) as updated_by_name")
            )
            ->where('ft.store_id', '=', $storeId)
            ->where('ft.is_active', '=', $isActive);

        if ($approvalStatus) {
            $query->where('ft.approval_status', '=', $approvalStatus);
        }

        $foodTypes = $query->orderBy('ft.name', 'asc')->get();

        $result = [
            'status' => 101,
            'message' => 'Food types retrieved successfully',
            'food_types' => $foodTypes
        ];

        return $this->sendResponse($result, 'Food types retrieved successfully', 201);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request): JsonResponse
    {
        // Normalize is_active so values like "true"/"false"/"1"/"0" work correctly
        if ($request->has('is_active')) {
            $isActive = $request->get('is_active');
            if ($isActive === 'true' || $isActive === 1 || $isActive === '1' || $isActive === true) {
                $request->merge(['is_active' => true]);
            } elseif ($isActive === 'false' || $isActive === 0 || $isActive === '0' || $isActive === false) {
                $request->merge(['is_active' => false]);
            }
        }

        // Validate inputs
        $validation = DataValidation::validate($request->all(), [
            'name' => 'required|string|max:100',
            'description' => 'nullable|string',
            'store_id' => 'required|integer|exists:service_centers,id',
            'is_active' => 'nullable|boolean',
            'created_by' => 'required|integer|exists:users,id',
            'bom_items' => 'required|array|min:1',
            'bom_items.*.component_product_id' => 'required|integer|exists:products,id',
            'bom_items.*.component_qty' => 'required|numeric|min:0.000001',
            'bom_items.*.uom' => 'nullable|string|max:30',
        ]);

        if (!$validation['status']) {
            return $this->sendResponse($validation, 'Validation Error', 400);
        }

        // Validate that at least one valid BOM item exists
        $bomItems = $request->get('bom_items');
        if (!is_array($bomItems) || empty($bomItems)) {
            return $this->sendResponse([
                'status' => 0,
                'messages' => [
                    [
                        'label' => 'bom_items',
                        'value' => 'At least one BOM item is required'
                    ]
                ]
            ], 'Validation Error', 400);
        }

        // Validate each BOM item has required fields
        $validBomItems = [];
        foreach ($bomItems as $index => $item) {
            if (!isset($item['component_product_id']) || !isset($item['component_qty'])) {
                return $this->sendResponse([
                    'status' => 0,
                    'messages' => [
                        [
                            'label' => "bom_items.{$index}",
                            'value' => 'Each BOM item must have component_product_id and component_qty'
                        ]
                    ]
                ], 'Validation Error', 400);
            }
            $validBomItems[] = $item;
        }

        if (empty($validBomItems)) {
            return $this->sendResponse([
                'status' => 0,
                'messages' => [
                    [
                        'label' => 'bom_items',
                        'value' => 'At least one valid BOM item is required'
                    ]
                ]
            ], 'Validation Error', 400);
        }

        try {
            $result = DB::transaction(function () use ($request, $validBomItems) {
                // Auto-create finished product for this food type
                $productData = [
                    'category_id' => 258, // Fixed category for kitchen finished products
                    'store_id' => $request->store_id,
                    'measure_id' => $request->input('measure_id', 1), // fallback UOM if not provided
                    'name' => $request->name,
                    'description' => $request->description ?? $request->name,
                    'created_by' => $request->created_by,
                    'updated_by' => $request->created_by,
                    'created_at' => now(),
                    'updated_at' => now(),
                ];

                // If classification_id is provided, use it; otherwise default to 11
                $productData['classification_id'] = $request->input('classification_id', 11);

                $productId = DB::table('products')->insertGetId($productData);

                // Create the food type
                $foodTypeData = [
                    'name' => $request->name,
                    'description' => $request->description,
                    'store_id' => $request->store_id,
                    'is_active' => $request->is_active ?? true,
                    'approval_status' => 'PENDING',
                    'approval_stage' => 0,
                    'created_by' => $request->created_by,
                    'updated_by' => $request->created_by,
                    'created_at' => now(),
                    'updated_at' => now(),
                ];

                $foodTypeId = DB::table('food_types')->insertGetId($foodTypeData);

                // Save BOM items in food_bom table (required)
                $bomRows = [];

                foreach ($validBomItems as $item) {
                    $bomRows[] = [
                        'product_id' => $productId,
                        'food_type_id' => $foodTypeId,
                        'component_product_id' => $item['component_product_id'],
                        'component_qty' => $item['component_qty'],
                        'uom' => $item['uom'] ?? null,
                        'store_id' => $request->store_id,
                        'is_active' => true,
                        'effective_from' => now()->toDateString(),
                        'effective_to' => null,
                        'notes' => null,
                        'created_by' => $request->created_by,
                        'updated_by' => $request->created_by,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ];
                }

                // Insert all BOM rows
                DB::table('food_bom')->insert($bomRows);

                // Fetch the created food type with related data
                $foodType = DB::table('food_types as ft')
                    ->join('service_centers as sc', 'ft.store_id', '=', 'sc.id')
                    ->leftJoin('users as creator', 'ft.created_by', '=', 'creator.id')
                    ->select(
                        'ft.*',
                        'sc.name as store_name',
                        DB::raw("CONCAT(creator.first_name, ' ', creator.last_name) as created_by_name")
                    )
                    ->where('ft.id', '=', $foodTypeId)
                    ->first();

                return [
                    'status' => 101,
                    'message' => 'Food type created successfully',
                    'food_type' => $foodType
                ];
            });

            return $this->sendResponse($result, 'Food type created successfully', 201);
        } catch (Exception $e) {
            $result = [
                'status' => 103,
                'message' => 'Food type creation failed: ' . $e->getMessage()
            ];

            return $this->sendResponse($result, 'Food type creation failed', 400);
        }
    }

    /**
     * Display the specified resource.
     */
    public function show($id): JsonResponse
    {
        $foodType = DB::table('food_types as ft')
            ->join('service_centers as sc', 'ft.store_id', '=', 'sc.id')
            ->leftJoin('users as creator', 'ft.created_by', '=', 'creator.id')
            ->leftJoin('users as updater', 'ft.updated_by', '=', 'updater.id')
            ->select(
                'ft.*',
                'sc.name as store_name',
                DB::raw("CONCAT(creator.first_name, ' ', creator.last_name) as created_by_name"),
                DB::raw("CONCAT(updater.first_name, ' ', updater.last_name) as updated_by_name")
            )
            ->where('ft.id', '=', $id)
            ->first();

        if ($foodType) {
            // Get related BOM items
            $bomItems = DB::table('food_bom as fb')
                ->join('products as p', 'fb.component_product_id', '=', 'p.id')
                ->leftJoin('unit_of_measures as uom', 'p.measure_id', '=', 'uom.id')
                ->select(
                    'fb.id',
                    'fb.product_id',
                    'fb.food_type_id',
                    'fb.component_product_id',
                    'fb.component_qty',
                    'fb.uom',
                    'fb.store_id',
                    'fb.is_active',
                    'fb.effective_from',
                    'fb.effective_to',
                    'fb.notes',
                    'p.name as component_product_name',
                    'p.description as component_product_description',
                    'uom.name as unit_name',
                    'uom.short_name as unit_abbr'
                )
                ->where('fb.food_type_id', '=', $id)
                ->where('fb.is_active', '=', 1)
                ->orderBy('fb.id', 'asc')
                ->get();

            // Convert food_type object to array to add BOM items
            $foodTypeArray = (array) $foodType;
            $foodTypeArray['bom_items'] = $bomItems;

            $result = [
                'status' => 101,
                'message' => 'Food type retrieved successfully',
                'food_type' => $foodTypeArray
            ];

            return $this->sendResponse($result, 'Food type retrieved successfully', 201);
        }

        $result = ['status' => 103, 'message' => 'Food type not found'];
        return $this->sendResponse($result, 'Food type not found', 404);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, $id): JsonResponse
    {
        // Normalize is_active so values like "true"/"false"/"1"/"0" work correctly
        if ($request->has('is_active')) {
            $isActive = $request->get('is_active');
            if ($isActive === 'true' || $isActive === 1 || $isActive === '1' || $isActive === true) {
                $request->merge(['is_active' => true]);
            } elseif ($isActive === 'false' || $isActive === 0 || $isActive === '0' || $isActive === false) {
                $request->merge(['is_active' => false]);
            }
        }

        // Validate inputs
        $validation = DataValidation::validate($request->all(), [
            'name' => 'nullable|string|max:100',
            'description' => 'nullable|string',
            'is_active' => 'nullable|boolean',
            'updated_by' => 'required|integer|exists:users,id',
        ]);

        if (!$validation['status']) {
            return $this->sendResponse($validation, 'Validation Error', 400);
        }

        try {
            $foodType = DB::table('food_types')->where('id', $id)->first();

            if (!$foodType) {
                $result = ['status' => 103, 'message' => 'Food type not found'];
                return $this->sendResponse($result, 'Food type not found', 404);
            }

            $updateData = [];
            
            if ($request->has('name')) {
                $updateData['name'] = $request->name;
            }

            if ($request->has('description')) {
                $updateData['description'] = $request->description;
            }

            if ($request->has('is_active')) {
                $updateData['is_active'] = $request->is_active;
            }

            $updateData['updated_by'] = $request->updated_by;
            $updateData['updated_at'] = now();

            DB::table('food_types')
                ->where('id', $id)
                ->update($updateData);

            // Fetch updated food type
            $updatedFoodType = DB::table('food_types as ft')
                ->join('service_centers as sc', 'ft.store_id', '=', 'sc.id')
                ->leftJoin('users as creator', 'ft.created_by', '=', 'creator.id')
                ->leftJoin('users as updater', 'ft.updated_by', '=', 'updater.id')
                ->select(
                    'ft.*',
                    'sc.name as store_name',
                    DB::raw("CONCAT(creator.first_name, ' ', creator.last_name) as created_by_name"),
                    DB::raw("CONCAT(updater.first_name, ' ', updater.last_name) as updated_by_name")
                )
                ->where('ft.id', '=', $id)
                ->first();

            $result = [
                'status' => 101,
                'message' => 'Food type updated successfully',
                'food_type' => $updatedFoodType
            ];

            return $this->sendResponse($result, 'Food type updated successfully', 201);
        } catch (Exception $e) {
            $result = [
                'status' => 103,
                'message' => 'Food type update failed: ' . $e->getMessage()
            ];

            return $this->sendResponse($result, 'Food type update failed', 400);
        }
    }

    /**
     * Remove the specified resource from storage.
     * Soft delete by setting is_active to false
     */
    public function destroy(Request $request, $id): JsonResponse
    {
        try {
            $userId = Auth::id();

            if (!$userId) {
                return $this->sendResponse([
                    'status' => 103,
                    'message' => 'Unauthenticated: unable to determine user from session',
                ], 'Unauthenticated', 401);
            }

            $result = DB::transaction(function () use ($userId, $id) {
                $foodType = DB::table('food_types')->where('id', $id)->first();

                if (!$foodType) {
                    return [
                        'http_status' => 404,
                        'payload' => [
                            'status' => 103,
                            'message' => 'Food type not found',
                        ],
                        'message' => 'Food type not found',
                    ];
                }

                // Collect related product ids from BOM (finished products for this food type)
                $productIds = DB::table('food_bom')
                    ->where('food_type_id', $id)
                    ->pluck('product_id')
                    ->unique()
                    ->values()
                    ->all();

                // Check if food type is being used in productions
                $usageCount = DB::table('food_productions')
                    ->where('food_type_id', $id)
                    ->where('status', '!=', 'VOID')
                    ->count();

                if ($usageCount > 0) {
                    // Soft delete: deactivate food type, soft-deactivate related products,
                    // and hard-delete related BOM lines
                    DB::table('food_types')
                        ->where('id', $id)
                        ->update([
                            'is_active' => false,
                            'updated_by' => $userId,
                            'updated_at' => now(),
                        ]);

                    if (!empty($productIds)) {
                        DB::table('products')
                            ->whereIn('id', $productIds)
                            ->update([
                                'status' => 0,
                                'updated_by' => $userId,
                                'updated_at' => now(),
                            ]);
                    }

                    // Always hard delete BOM entries
                    DB::table('food_bom')
                        ->where('food_type_id', $id)
                        ->delete();

                    return [
                        'http_status' => 201,
                        'payload' => [
                            'status' => 101,
                            'message' => 'Food type deactivated successfully (in use by ' . $usageCount . ' production(s))',
                        ],
                        'message' => 'Food type deleted successfully',
                    ];
                }

                // Hard delete if not in use: remove food type and related BOM lines,
                // and soft-deactivate related products
                DB::table('food_types')->where('id', $id)->delete();

                if (!empty($productIds)) {
                    DB::table('products')
                        ->whereIn('id', $productIds)
                        ->update([
                            'status' => 0,
                            'updated_by' => $userId,
                            'updated_at' => now(),
                        ]);
                }

                DB::table('food_bom')
                    ->where('food_type_id', $id)
                    ->delete();

                return [
                    'http_status' => 201,
                    'payload' => [
                        'status' => 101,
                        'message' => 'Food type deleted successfully',
                    ],
                    'message' => 'Food type deleted successfully',
                ];
            });

            return $this->sendResponse($result['payload'], $result['message'], $result['http_status']);
        } catch (Exception $e) {
            $result = [
                'status' => 103,
                'message' => 'Food type deletion failed: ' . $e->getMessage()
            ];

            return $this->sendResponse($result, 'Food type deletion failed', 400);
        }
    }

    /**
     * Process approval for a food type
     */
    public function processApproval(Request $request, $id): JsonResponse
    {
        $userId = Auth::id();

        if (!$userId) {
            return $this->sendResponse([
                'status' => 103,
                'message' => 'Unauthenticated: unable to determine user from session',
            ], 'Unauthenticated', 401);
        }

        // Validate inputs
        $validation = DataValidation::validate($request->all(), [
            'status' => 'required|string|in:APPROVED,REJECTED,VERIFIED,REVIEWED,RETURNED,PENDING',
            'description' => 'required|string',
            'approval_stage' => 'nullable|integer|min:0',
        ]);

        if (!$validation['status']) {
            return $this->sendResponse($validation, 'Validation Error', 400);
        }

        try {
            $foodType = DB::table('food_types')->where('id', $id)->first();

            if (!$foodType) {
                return $this->sendResponse([
                    'status' => 103,
                    'message' => 'Food type not found',
                ], 'Food type not found', 404);
            }

            // Prepare approval details
            $approvalDetails = [
                'store_id' => $foodType->store_id,
                'process_name' => 'FOOD TYPES',
                'process_id' => $id,
                'description' => $request->description,
                'previous_status' => $foodType->approval_status,
                'status' => $request->status,
                'approval_stage' => $request->approval_stage ?? ($foodType->approval_stage + 1),
                'created_by' => $userId,
                'updated_by' => $userId,
            ];

            // Save approval using Approval model
            if (Approval::saveApproval($approvalDetails, 'FOOD TYPES')) {
                // Fetch updated food type with approval details
                $updatedFoodType = DB::table('food_types as ft')
                    ->join('service_centers as sc', 'ft.store_id', '=', 'sc.id')
                    ->leftJoin('users as creator', 'ft.created_by', '=', 'creator.id')
                    ->leftJoin('users as updater', 'ft.updated_by', '=', 'updater.id')
                    ->select(
                        'ft.*',
                        'sc.name as store_name',
                        DB::raw("CONCAT(creator.first_name, ' ', creator.last_name) as created_by_name"),
                        DB::raw("CONCAT(updater.first_name, ' ', updater.last_name) as updated_by_name")
                    )
                    ->where('ft.id', '=', $id)
                    ->first();

                // Get approval history
                $approvals = DB::table('approvals')
                    ->leftJoin('users as creator', 'approvals.created_by', '=', 'creator.id')
                    ->select(
                        'approvals.*',
                        DB::raw("CONCAT(creator.first_name, ' ', creator.last_name) as created_by_name")
                    )
                    ->where('approvals.process_id', '=', $id)
                    ->where('approvals.process_name', '=', 'FOOD TYPES')
                    ->orderBy('approvals.id', 'desc')
                    ->get();

                $result = [
                    'status' => 101,
                    'message' => 'Food type approval processed successfully',
                    'food_type' => $updatedFoodType,
                    'approvals' => $approvals
                ];

                return $this->sendResponse($result, 'Food type approval processed successfully', 201);
            } else {
                return $this->sendResponse([
                    'status' => 103,
                    'message' => 'Failed to process approval',
                ], 'Failed to process approval', 400);
            }
        } catch (Exception $e) {
            return $this->sendResponse([
                'status' => 103,
                'message' => 'Approval processing failed: ' . $e->getMessage()
            ], 'Approval processing failed', 400);
        }
    }
}

