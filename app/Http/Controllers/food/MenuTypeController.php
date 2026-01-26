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

class MenuTypeController extends BaseController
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

        $query = DB::table('menu_types as mt')
            ->join('service_centers as sc', 'mt.store_id', '=', 'sc.id')
            ->leftJoin('products as p', 'mt.menu_product_id', '=', 'p.id')
            ->leftJoin('users as creator', 'mt.created_by', '=', 'creator.id')
            ->leftJoin('users as updater', 'mt.updated_by', '=', 'updater.id')
            ->select(
                'mt.*',
                'sc.name as store_name',
                'p.name as product_name',
                'p.description as product_description',
                DB::raw("CONCAT(creator.first_name, ' ', creator.last_name) as created_by_name"),
                DB::raw("CONCAT(updater.first_name, ' ', updater.last_name) as updated_by_name")
            );

        if ($storeId) {
            $query->where('mt.store_id', '=', $storeId);
        }

        if ($isActive !== null) {
            $query->where('mt.is_active', '=', $isActive);
        }

        if ($approvalStatus) {
            $query->where('mt.approval_status', '=', $approvalStatus);
        }

        $menuTypes = $query->orderBy('mt.name', 'asc')->get();

        $result = [
            'status' => 101,
            'message' => 'Menu types retrieved successfully',
            'menu_types' => $menuTypes
        ];

        return $this->sendResponse($result, 'Menu types retrieved successfully', 201);
    }

    /**
     * Get menu types for a specific store
     */
    public function menuTypesPerStore($storeId, Request $request): JsonResponse
    {
        $isActive = $request->get('is_active', true);

        // Normalize is_active so values like "true"/"false"/"1"/"0" work correctly
        if ($isActive !== null) {
            if ($isActive === 'true' || $isActive === 1 || $isActive === '1' || $isActive === true) {
                $isActive = 1;
            } elseif ($isActive === 'false' || $isActive === 0 || $isActive === '0' || $isActive === false) {
                $isActive = 0;
            }
        }

        $menuTypes = DB::table('menu_types as mt')
            ->leftJoin('products as p', 'mt.menu_product_id', '=', 'p.id')
            ->leftJoin('users as creator', 'mt.created_by', '=', 'creator.id')
            ->leftJoin('users as updater', 'mt.updated_by', '=', 'updater.id')
            ->select(
                'mt.*',
                'p.name as product_name',
                'p.description as product_description',
                DB::raw("CONCAT(creator.first_name, ' ', creator.last_name) as created_by_name"),
                DB::raw("CONCAT(updater.first_name, ' ', updater.last_name) as updated_by_name")
            )
            ->where('mt.store_id', '=', $storeId)
            ->where('mt.is_active', '=', $isActive)
            ->orderBy('mt.name', 'asc')
            ->get();

        $result = [
            'status' => 101,
            'message' => 'Menu types retrieved successfully',
            'menu_types' => $menuTypes
        ];

        return $this->sendResponse($result, 'Menu types retrieved successfully', 201);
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
            'menu_product_id' => 'required|integer|exists:products,id',
            'is_active' => 'nullable|boolean',
            'created_by' => 'required|integer|exists:users,id',
            'menu_components' => 'required|array|min:1',
        ]);

        if (!$validation['status']) {
            return $this->sendResponse($validation, 'Validation Error', 400);
        }

        // Validate menu_components array
        $menuComponents = $request->input('menu_components', []);
        if (!is_array($menuComponents) || empty($menuComponents)) {
            return $this->sendResponse([
                'status' => 0,
                'messages' => [
                    [
                        'label' => 'menu_components',
                        'value' => 'At least one menu component is required'
                    ]
                ]
            ], 'Validation Error', 400);
        }

        // Validate each menu component has required fields
        $validComponents = [];
        foreach ($menuComponents as $index => $component) {
            if (!isset($component['component_product_id']) || !isset($component['component_qty'])) {
                return $this->sendResponse([
                    'status' => 0,
                    'messages' => [
                        [
                            'label' => "menu_components.{$index}",
                            'value' => 'Each menu component must have component_product_id and component_qty'
                        ]
                    ]
                ], 'Validation Error', 400);
            }
            $validComponents[] = $component;
        }

        if (empty($validComponents)) {
            return $this->sendResponse([
                'status' => 0,
                'messages' => [
                    [
                        'label' => 'menu_components',
                        'value' => 'At least one valid menu component is required'
                    ]
                ]
            ], 'Validation Error', 400);
        }

        try {
            $result = DB::transaction(function () use ($request, $validComponents) {
                // Create the menu type
                $menuTypeData = [
                    'name' => $request->name,
                    'description' => $request->description,
                    'store_id' => $request->store_id,
                    'menu_product_id' => $request->menu_product_id,
                    'is_active' => $request->is_active ?? true,
                    'approval_status' => 'PENDING',
                    'approval_stage' => 0,
                    'created_by' => $request->created_by,
                    'updated_by' => $request->created_by,
                    'created_at' => now(),
                    'updated_at' => now(),
                ];

                $menuTypeId = DB::table('menu_types')->insertGetId($menuTypeData);

                // Save menu components (required)
                $componentRows = [];

                foreach ($validComponents as $component) {
                    $componentRows[] = [
                        'menu_product_id' => $request->menu_product_id,
                        'component_product_id' => $component['component_product_id'],
                        'component_qty' => $component['component_qty'],
                        'uom' => $component['uom'] ?? null,
                        'is_active' => true,
                        'effective_from' => $component['effective_from'] ?? now()->toDateString(),
                        'effective_to' => $component['effective_to'] ?? null,
                        'created_by' => $request->created_by,
                        'updated_by' => $request->created_by,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ];
                }

                // Insert all menu component rows
                DB::table('menu_components')->insert($componentRows);

                // Fetch the created menu type with related data
                $menuType = DB::table('menu_types as mt')
                    ->join('service_centers as sc', 'mt.store_id', '=', 'sc.id')
                    ->leftJoin('products as p', 'mt.menu_product_id', '=', 'p.id')
                    ->leftJoin('users as creator', 'mt.created_by', '=', 'creator.id')
                    ->leftJoin('users as updater', 'mt.updated_by', '=', 'updater.id')
                    ->select(
                        'mt.*',
                        'sc.name as store_name',
                        'p.name as product_name',
                        'p.description as product_description',
                        DB::raw("CONCAT(creator.first_name, ' ', creator.last_name) as created_by_name"),
                        DB::raw("CONCAT(updater.first_name, ' ', updater.last_name) as updated_by_name")
                    )
                    ->where('mt.id', '=', $menuTypeId)
                    ->first();

                // Get menu components for this menu type
                $components = DB::table('menu_components as mc')
                    ->join('products as component', 'mc.component_product_id', '=', 'component.id')
                    ->select(
                        'mc.*',
                        'component.name as component_product_name'
                    )
                    ->where('mc.menu_product_id', '=', $request->menu_product_id)
                    ->where('mc.is_active', '=', true)
                    ->orderBy('mc.id', 'asc')
                    ->get();

                // Convert menu_type object to array to add components
                $menuTypeArray = (array) $menuType;
                $menuTypeArray['menu_components'] = $components;

                return [
                    'status' => 101,
                    'message' => 'Menu type created successfully',
                    'menu_type' => $menuTypeArray
                ];
            });

            return $this->sendResponse($result, 'Menu type created successfully', 201);
        } catch (Exception $e) {
            $result = [
                'status' => 103,
                'message' => 'Menu type creation failed: ' . $e->getMessage()
            ];

            return $this->sendResponse($result, 'Menu type creation failed', 400);
        }
    }

    /**
     * Display the specified resource.
     */
    public function show($id): JsonResponse
    {
        $menuType = DB::table('menu_types as mt')
            ->join('service_centers as sc', 'mt.store_id', '=', 'sc.id')
            ->leftJoin('products as p', 'mt.menu_product_id', '=', 'p.id')
            ->leftJoin('users as creator', 'mt.created_by', '=', 'creator.id')
            ->leftJoin('users as updater', 'mt.updated_by', '=', 'updater.id')
            ->select(
                'mt.*',
                'sc.name as store_name',
                'p.name as product_name',
                'p.description as product_description',
                DB::raw("CONCAT(creator.first_name, ' ', creator.last_name) as created_by_name"),
                DB::raw("CONCAT(updater.first_name, ' ', updater.last_name) as updated_by_name")
            )
            ->where('mt.id', '=', $id)
            ->first();

        if ($menuType) {
            // Get menu components for this menu type
            $components = DB::table('menu_components as mc')
                ->join('products as component', 'mc.component_product_id', '=', 'component.id')
                ->select(
                    'mc.*',
                    'component.name as component_product_name'
                )
                ->where('mc.menu_product_id', '=', $menuType->menu_product_id)
                ->where('mc.is_active', '=', true)
                ->orderBy('mc.id', 'asc')
                ->get();

            // Convert menu_type object to array to add components
            $menuTypeArray = (array) $menuType;
            $menuTypeArray['menu_components'] = $components;

            $result = [
                'status' => 101,
                'message' => 'Menu type retrieved successfully',
                'menu_type' => $menuTypeArray
            ];

            return $this->sendResponse($result, 'Menu type retrieved successfully', 201);
        }

        $result = ['status' => 103, 'message' => 'Menu type not found'];
        return $this->sendResponse($result, 'Menu type not found', 404);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, $id): JsonResponse
    {
        // Validate inputs
        $validation = DataValidation::validate($request->all(), [
            'name' => 'nullable|string|max:100',
            'description' => 'nullable|string',
            'menu_product_id' => 'nullable|integer|exists:products,id',
            'is_active' => 'nullable|boolean',
            'updated_by' => 'required|integer|exists:users,id',
        ]);

        if (!$validation['status']) {
            return $this->sendResponse($validation, 'Validation Error', 400);
        }

        try {
            $menuType = DB::table('menu_types')->where('id', $id)->first();

            if (!$menuType) {
                $result = ['status' => 103, 'message' => 'Menu type not found'];
                return $this->sendResponse($result, 'Menu type not found', 404);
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

            if ($request->has('menu_product_id')) {
                $updateData['menu_product_id'] = $request->menu_product_id;
            }

            $updateData['updated_by'] = $request->updated_by;
            $updateData['updated_at'] = now();

            DB::table('menu_types')
                ->where('id', $id)
                ->update($updateData);

            // Fetch updated menu type
            $updatedMenuType = DB::table('menu_types as mt')
                ->join('service_centers as sc', 'mt.store_id', '=', 'sc.id')
                ->leftJoin('products as p', 'mt.menu_product_id', '=', 'p.id')
                ->leftJoin('users as creator', 'mt.created_by', '=', 'creator.id')
                ->leftJoin('users as updater', 'mt.updated_by', '=', 'updater.id')
                ->select(
                    'mt.*',
                    'sc.name as store_name',
                    'p.name as product_name',
                    'p.description as product_description',
                    DB::raw("CONCAT(creator.first_name, ' ', creator.last_name) as created_by_name"),
                    DB::raw("CONCAT(updater.first_name, ' ', updater.last_name) as updated_by_name")
                )
                ->where('mt.id', '=', $id)
                ->first();

            $result = [
                'status' => 101,
                'message' => 'Menu type updated successfully',
                'menu_type' => $updatedMenuType
            ];

            return $this->sendResponse($result, 'Menu type updated successfully', 201);
        } catch (Exception $e) {
            $result = [
                'status' => 103,
                'message' => 'Menu type update failed: ' . $e->getMessage()
            ];

            return $this->sendResponse($result, 'Menu type update failed', 400);
        }
    }

    /**
     * Process approval for a menu type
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
            $menuType = DB::table('menu_types')->where('id', $id)->first();

            if (!$menuType) {
                return $this->sendResponse([
                    'status' => 103,
                    'message' => 'Menu type not found',
                ], 'Menu type not found', 404);
            }

            // Prepare approval details
            $approvalDetails = [
                'store_id' => $menuType->store_id,
                'process_name' => 'MENU TYPES',
                'process_id' => $id,
                'description' => $request->description,
                'previous_status' => $menuType->approval_status ?? 'PENDING',
                'status' => $request->status,
                'approval_stage' => $request->approval_stage ?? (($menuType->approval_stage ?? 0) + 1),
                'created_by' => $userId,
                'updated_by' => $userId,
            ];

            // Save approval using Approval model
            if (Approval::saveApproval($approvalDetails, 'MENU TYPES')) {
                // Fetch updated menu type with approval details
                $updatedMenuType = DB::table('menu_types as mt')
                    ->join('service_centers as sc', 'mt.store_id', '=', 'sc.id')
                    ->leftJoin('products as p', 'mt.menu_product_id', '=', 'p.id')
                    ->leftJoin('users as creator', 'mt.created_by', '=', 'creator.id')
                    ->leftJoin('users as updater', 'mt.updated_by', '=', 'updater.id')
                    ->select(
                        'mt.*',
                        'sc.name as store_name',
                        'p.name as product_name',
                        'p.description as product_description',
                        DB::raw("CONCAT(creator.first_name, ' ', creator.last_name) as created_by_name"),
                        DB::raw("CONCAT(updater.first_name, ' ', updater.last_name) as updated_by_name")
                    )
                    ->where('mt.id', '=', $id)
                    ->first();

                // Get approval history
                $approvals = DB::table('approvals')
                    ->leftJoin('users as creator', 'approvals.created_by', '=', 'creator.id')
                    ->select(
                        'approvals.*',
                        DB::raw("CONCAT(creator.first_name, ' ', creator.last_name) as created_by_name")
                    )
                    ->where('approvals.process_id', '=', $id)
                    ->where('approvals.process_name', '=', 'MENU TYPES')
                    ->orderBy('approvals.id', 'desc')
                    ->get();

                $result = [
                    'status' => 101,
                    'message' => 'Menu type approval processed successfully',
                    'menu_type' => $updatedMenuType,
                    'approvals' => $approvals
                ];

                return $this->sendResponse($result, 'Menu type approval processed successfully', 201);
            } else {
                return $this->sendResponse([
                    'status' => 103,
                    'message' => 'Failed to process menu type approval',
                ], 'Failed to process approval', 400);
            }
        } catch (Exception $e) {
            return $this->sendResponse([
                'status' => 103,
                'message' => 'Menu type approval failed: ' . $e->getMessage(),
            ], 'Menu type approval failed', 400);
        }
    }

    /**
     * Remove the specified resource from storage.
     * Soft delete by setting is_active to false if in use, otherwise hard delete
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
                $menuType = DB::table('menu_types')->where('id', $id)->first();

                if (!$menuType) {
                    return [
                        'http_status' => 404,
                        'payload' => [
                            'status' => 103,
                            'message' => 'Menu type not found',
                        ],
                        'message' => 'Menu type not found',
                    ];
                }

                // Check if menu type is being used in sales (via menu_product_id in sale_details)
                $usedInSales = DB::table('sale_details as sd')
                    ->join('products as p', 'sd.product_id', '=', 'p.id')
                    ->where('p.id', '=', $menuType->menu_product_id)
                    ->exists();

                if ($usedInSales) {
                    // Soft delete: deactivate menu type and its components
                    DB::table('menu_types')
                        ->where('id', $id)
                        ->update([
                            'is_active' => false,
                            'updated_by' => $userId,
                            'updated_at' => now(),
                        ]);

                    // Deactivate all menu components for this menu type
                    DB::table('menu_components')
                        ->where('menu_product_id', '=', $menuType->menu_product_id)
                        ->update([
                            'is_active' => false,
                            'updated_by' => $userId,
                            'updated_at' => now(),
                        ]);

                    return [
                        'http_status' => 200,
                        'payload' => [
                            'status' => 101,
                            'message' => 'Menu type deactivated successfully (was in use)',
                        ],
                        'message' => 'Menu type deactivated successfully',
                    ];
                } else {
                    // Hard delete: delete menu type and its components permanently
                    DB::table('menu_components')
                        ->where('menu_product_id', '=', $menuType->menu_product_id)
                        ->delete();

                    DB::table('menu_types')
                        ->where('id', $id)
                        ->delete();

                    return [
                        'http_status' => 200,
                        'payload' => [
                            'status' => 101,
                            'message' => 'Menu type deleted successfully',
                        ],
                        'message' => 'Menu type deleted successfully',
                    ];
                }
            });

            return $this->sendResponse(
                $result['payload'],
                $result['message'],
                $result['http_status']
            );
        } catch (Exception $e) {
            $result = [
                'status' => 103,
                'message' => 'Menu type deletion failed: ' . $e->getMessage()
            ];

            return $this->sendResponse($result, 'Menu type deletion failed', 400);
        }
    }
}

