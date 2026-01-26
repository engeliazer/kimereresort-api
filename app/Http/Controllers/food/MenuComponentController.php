<?php

namespace App\Http\Controllers\food;

use App\Http\Controllers\common\BaseController;
use App\Models\DataValidation;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Exception;

class MenuComponentController extends BaseController
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request): JsonResponse
    {
        $menuProductId = $request->get('menu_product_id');
        $menuTypeId = $request->get('menu_type_id');
        $isActive = $request->get('is_active');

        $query = DB::table('menu_components as mc')
            ->join('products as menu', 'mc.menu_product_id', '=', 'menu.id')
            ->join('products as component', 'mc.component_product_id', '=', 'component.id')
            ->leftJoin('menu_types as mt', 'menu.id', '=', 'mt.menu_product_id')
            ->leftJoin('users as creator', 'mc.created_by', '=', 'creator.id')
            ->leftJoin('users as updater', 'mc.updated_by', '=', 'updater.id')
            ->select(
                'mc.*',
                'menu.name as menu_product_name',
                'component.name as component_product_name',
                'mt.id as menu_type_id',
                'mt.name as menu_type_name',
                DB::raw("CONCAT(creator.first_name, ' ', creator.last_name) as created_by_name"),
                DB::raw("CONCAT(updater.first_name, ' ', updater.last_name) as updated_by_name")
            );

        if ($menuProductId) {
            $query->where('mc.menu_product_id', '=', $menuProductId);
        }

        if ($menuTypeId) {
            $query->where('mt.id', '=', $menuTypeId);
        }

        // Normalize is_active so values like "true"/"false"/"1"/"0" work correctly
        if ($isActive !== null) {
            if ($isActive === 'true' || $isActive === 1 || $isActive === '1' || $isActive === true) {
                $isActive = 1;
            } elseif ($isActive === 'false' || $isActive === 0 || $isActive === '0' || $isActive === false) {
                $isActive = 0;
            }
            $query->where('mc.is_active', '=', $isActive);
        }

        $components = $query->orderBy('mc.menu_product_id', 'asc')
            ->orderBy('mc.id', 'asc')
            ->get();

        $result = [
            'status' => 101,
            'message' => 'Menu components retrieved successfully',
            'components' => $components
        ];

        return $this->sendResponse($result, 'Menu components retrieved successfully', 201);
    }

    /**
     * Get menu components for a specific menu product
     */
    public function componentsPerMenuProduct($menuProductId): JsonResponse
    {
        $components = DB::table('menu_components as mc')
            ->join('products as menu', 'mc.menu_product_id', '=', 'menu.id')
            ->join('products as component', 'mc.component_product_id', '=', 'component.id')
            ->leftJoin('menu_types as mt', 'menu.id', '=', 'mt.menu_product_id')
            ->leftJoin('users as creator', 'mc.created_by', '=', 'creator.id')
            ->leftJoin('users as updater', 'mc.updated_by', '=', 'updater.id')
            ->select(
                'mc.*',
                'menu.name as menu_product_name',
                'component.name as component_product_name',
                'mt.id as menu_type_id',
                'mt.name as menu_type_name',
                DB::raw("CONCAT(creator.first_name, ' ', creator.last_name) as created_by_name"),
                DB::raw("CONCAT(updater.first_name, ' ', updater.last_name) as updated_by_name")
            )
            ->where('mc.menu_product_id', '=', $menuProductId)
            ->where('mc.is_active', '=', true)
            ->get();

        if ($components) {
            $result = [
                'status' => 101,
                'message' => 'Menu components retrieved successfully',
                'components' => $components
            ];
            return $this->sendResponse($result, 'Menu components retrieved successfully', 201);
        }

        $result = ['status' => 103, 'message' => 'Error retrieving menu components'];
        return $this->sendResponse($result, 'Error retrieving menu components', 201);
    }

    /**
     * Get active menu components for a specific menu product (considering effective dates)
     */
    public function activeComponentsPerMenuProduct($menuProductId): JsonResponse
    {
        $components = DB::table('menu_components as mc')
            ->join('products as menu', 'mc.menu_product_id', '=', 'menu.id')
            ->join('products as component', 'mc.component_product_id', '=', 'component.id')
            ->leftJoin('menu_types as mt', 'menu.id', '=', 'mt.menu_product_id')
            ->select(
                'mc.*',
                'menu.name as menu_product_name',
                'component.name as component_product_name',
                'mt.id as menu_type_id',
                'mt.name as menu_type_name'
            )
            ->where('mc.menu_product_id', '=', $menuProductId)
            ->where('mc.is_active', '=', true)
            ->where(function($query) {
                $query->whereNull('mc.effective_from')
                      ->orWhere('mc.effective_from', '<=', DB::raw('CURDATE()'));
            })
            ->where(function($query) {
                $query->whereNull('mc.effective_to')
                      ->orWhere('mc.effective_to', '>=', DB::raw('CURDATE()'));
            })
            ->get();

        if ($components) {
            $result = [
                'status' => 101,
                'message' => 'Active menu components retrieved successfully',
                'components' => $components
            ];
            return $this->sendResponse($result, 'Active menu components retrieved successfully', 201);
        }

        $result = ['status' => 103, 'message' => 'Error retrieving active menu components'];
        return $this->sendResponse($result, 'Error retrieving active menu components', 201);
    }

    /**
     * Get menu components for a specific menu type
     */
    public function componentsPerMenuType($menuTypeId): JsonResponse
    {
        $components = DB::table('menu_components as mc')
            ->join('products as menu', 'mc.menu_product_id', '=', 'menu.id')
            ->join('products as component', 'mc.component_product_id', '=', 'component.id')
            ->join('menu_types as mt', 'menu.id', '=', 'mt.menu_product_id')
            ->leftJoin('users as creator', 'mc.created_by', '=', 'creator.id')
            ->leftJoin('users as updater', 'mc.updated_by', '=', 'updater.id')
            ->select(
                'mc.*',
                'menu.name as menu_product_name',
                'component.name as component_product_name',
                'mt.id as menu_type_id',
                'mt.name as menu_type_name',
                DB::raw("CONCAT(creator.first_name, ' ', creator.last_name) as created_by_name"),
                DB::raw("CONCAT(updater.first_name, ' ', updater.last_name) as updated_by_name")
            )
            ->where('mt.id', '=', $menuTypeId)
            ->where('mc.is_active', '=', true)
            ->where(function($query) {
                $query->whereNull('mc.effective_from')
                      ->orWhere('mc.effective_from', '<=', DB::raw('CURDATE()'));
            })
            ->where(function($query) {
                $query->whereNull('mc.effective_to')
                      ->orWhere('mc.effective_to', '>=', DB::raw('CURDATE()'));
            })
            ->orderBy('mc.id', 'asc')
            ->get();

        $result = [
            'status' => 101,
            'message' => 'Menu components retrieved successfully',
            'components' => $components
        ];

        return $this->sendResponse($result, 'Menu components retrieved successfully', 201);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request): JsonResponse
    {
        // Validate inputs using DataValidation model
        $validation = DataValidation::validate($request->all(), [
            'menu_product_id' => 'required|integer|exists:products,id',
            'component_product_id' => 'required|integer|exists:products,id',
            'component_qty' => 'required|numeric|min:0',
            'uom' => 'nullable|string|max:30',
            'is_active' => 'nullable|boolean',
            'effective_from' => 'nullable|date',
            'effective_to' => 'nullable|date|after_or_equal:effective_from',
            'created_by' => 'required|integer|exists:users,id',
        ]);

        // If not valid, return error messages
        if (!$validation['status']) {
            return $this->sendResponse($validation, 'Validation Error', 400);
        }

        try {
            // Check for duplicate active component (unique constraint on menu_product_id + component_product_id)
            $existingComponent = DB::table('menu_components')
                ->where('menu_product_id', $request->menu_product_id)
                ->where('component_product_id', $request->component_product_id)
                ->where('is_active', true)
                ->first();

            if ($existingComponent) {
                $result = [
                    'status' => 103,
                    'message' => 'An active menu component already exists for this menu product and component combination'
                ];
                return $this->sendResponse($result, 'Duplicate menu component', 400);
            }

            // Create new menu component
            $componentData = [
                'menu_product_id' => $request->menu_product_id,
                'component_product_id' => $request->component_product_id,
                'component_qty' => $request->component_qty,
                'uom' => $request->uom,
                'is_active' => $request->is_active ?? true,
                'effective_from' => $request->effective_from,
                'effective_to' => $request->effective_to,
                'created_by' => $request->created_by,
                'updated_by' => $request->created_by,
                'created_at' => now(),
                'updated_at' => now(),
            ];

            $componentId = DB::table('menu_components')->insertGetId($componentData);

            // Fetch the created component with related data
            $createdComponent = DB::table('menu_components as mc')
                ->join('products as menu', 'mc.menu_product_id', '=', 'menu.id')
                ->join('products as component', 'mc.component_product_id', '=', 'component.id')
                ->leftJoin('menu_types as mt', 'menu.id', '=', 'mt.menu_product_id')
                ->leftJoin('users as creator', 'mc.created_by', '=', 'creator.id')
                ->leftJoin('users as updater', 'mc.updated_by', '=', 'updater.id')
                ->select(
                    'mc.*',
                    'menu.name as menu_product_name',
                    'component.name as component_product_name',
                    'mt.id as menu_type_id',
                    'mt.name as menu_type_name',
                    DB::raw("CONCAT(creator.first_name, ' ', creator.last_name) as created_by_name"),
                    DB::raw("CONCAT(updater.first_name, ' ', updater.last_name) as updated_by_name")
                )
                ->where('mc.id', '=', $componentId)
                ->first();
            
            $result = [
                'status' => 101,
                'message' => 'Menu component created successfully',
                'component' => $createdComponent
            ];
            
            return $this->sendResponse($result, 'Menu component created successfully', 201);
        } catch (Exception $e) {
            // Check if it's a duplicate key error
            if (str_contains($e->getMessage(), 'Duplicate entry') || str_contains($e->getMessage(), 'uk_menu_component_pair')) {
                $result = [
                    'status' => 103,
                    'message' => 'A menu component already exists for this menu product and component combination'
                ];
                return $this->sendResponse($result, 'Duplicate menu component', 400);
            }
            
            return $this->sendResponse(['error' => $e->getMessage()], 'Menu component creation failed', 400);
        }
    }

    /**
     * Display the specified resource.
     */
    public function show($id): JsonResponse
    {
        $component = DB::table('menu_components as mc')
            ->join('products as menu', 'mc.menu_product_id', '=', 'menu.id')
            ->join('products as component', 'mc.component_product_id', '=', 'component.id')
            ->leftJoin('menu_types as mt', 'menu.id', '=', 'mt.menu_product_id')
            ->leftJoin('users as creator', 'mc.created_by', '=', 'creator.id')
            ->leftJoin('users as updater', 'mc.updated_by', '=', 'updater.id')
            ->select(
                'mc.*',
                'menu.name as menu_product_name',
                'component.name as component_product_name',
                'mt.id as menu_type_id',
                'mt.name as menu_type_name',
                DB::raw("CONCAT(creator.first_name, ' ', creator.last_name) as created_by_name"),
                DB::raw("CONCAT(updater.first_name, ' ', updater.last_name) as updated_by_name")
            )
            ->where('mc.id', '=', $id)
            ->first();

        if ($component) {
            $result = [
                'status' => 101,
                'message' => 'Menu component retrieved successfully',
                'component' => $component
            ];
            return $this->sendResponse($result, 'Menu component retrieved successfully', 201);
        }

        $result = ['status' => 103, 'message' => 'Menu component not found'];
        return $this->sendResponse($result, 'Menu component not found', 404);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, $id): JsonResponse
    {
        // Validate inputs
        $validation = DataValidation::validate($request->all(), [
            'component_qty' => 'nullable|numeric|min:0',
            'uom' => 'nullable|string|max:30',
            'is_active' => 'nullable|boolean',
            'effective_from' => 'nullable|date',
            'effective_to' => 'nullable|date|after_or_equal:effective_from',
            'updated_by' => 'required|integer|exists:users,id',
        ]);

        // If not valid, return error messages
        if (!$validation['status']) {
            return $this->sendResponse($validation, 'Validation Error', 400);
        }

        try {
            $component = DB::table('menu_components')->where('id', $id)->first();

            if (!$component) {
                $result = ['status' => 103, 'message' => 'Menu component not found'];
                return $this->sendResponse($result, 'Menu component not found', 404);
            }

            // Update only provided fields
            $updateData = [];
            
            if ($request->has('component_qty')) {
                $updateData['component_qty'] = $request->component_qty;
            }

            if ($request->has('uom')) {
                $updateData['uom'] = $request->uom;
            }

            if ($request->has('is_active')) {
                $updateData['is_active'] = $request->is_active;
            }

            if ($request->has('effective_from')) {
                $updateData['effective_from'] = $request->effective_from;
            }

            if ($request->has('effective_to')) {
                $updateData['effective_to'] = $request->effective_to;
            }

            $updateData['updated_by'] = $request->updated_by;
            $updateData['updated_at'] = now();

            DB::table('menu_components')
                ->where('id', $id)
                ->update($updateData);

            // Fetch updated component
            $updatedComponent = DB::table('menu_components as mc')
                ->join('products as menu', 'mc.menu_product_id', '=', 'menu.id')
                ->join('products as component', 'mc.component_product_id', '=', 'component.id')
                ->leftJoin('menu_types as mt', 'menu.id', '=', 'mt.menu_product_id')
                ->leftJoin('users as creator', 'mc.created_by', '=', 'creator.id')
                ->leftJoin('users as updater', 'mc.updated_by', '=', 'updater.id')
                ->select(
                    'mc.*',
                    'menu.name as menu_product_name',
                    'component.name as component_product_name',
                    'mt.id as menu_type_id',
                    'mt.name as menu_type_name',
                    DB::raw("CONCAT(creator.first_name, ' ', creator.last_name) as created_by_name"),
                    DB::raw("CONCAT(updater.first_name, ' ', updater.last_name) as updated_by_name")
                )
                ->where('mc.id', '=', $id)
                ->first();

            $result = [
                'status' => 101,
                'message' => 'Menu component updated successfully',
                'component' => $updatedComponent
            ];

            return $this->sendResponse($result, 'Menu component updated successfully', 201);
        } catch (Exception $e) {
            return $this->sendResponse(['error' => $e->getMessage()], 'Menu component update failed', 400);
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy($id): JsonResponse
    {
        try {
            $component = DB::table('menu_components')->where('id', $id)->first();

            if (!$component) {
                $result = ['status' => 103, 'message' => 'Menu component not found'];
                return $this->sendResponse($result, 'Menu component not found', 404);
            }

            DB::table('menu_components')->where('id', $id)->delete();

            $result = [
                'status' => 101,
                'message' => 'Menu component deleted successfully'
            ];

            return $this->sendResponse($result, 'Menu component deleted successfully', 201);
        } catch (Exception $e) {
            return $this->sendResponse(['error' => $e->getMessage()], 'Menu component deletion failed', 400);
        }
    }
}

