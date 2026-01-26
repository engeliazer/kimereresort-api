<?php

namespace App\Http\Controllers\food;

use App\Http\Controllers\common\BaseController;
use App\Models\DataValidation;
use App\Models\Models\food\FoodBom;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Exception;

class FoodBomController extends BaseController
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        //
    }

    /**
     * Get BOM items for a specific product
     */
    public function bomPerProduct($productId): JsonResponse
    {
        $bomItems = DB::table('food_bom')
            ->join('products as product', 'food_bom.product_id', '=', 'product.id')
            ->join('products as component', 'food_bom.component_product_id', '=', 'component.id')
            ->leftJoin('service_centers', 'food_bom.store_id', '=', 'service_centers.id')
            ->select(
                'food_bom.*',
                'product.name as product_name',
                'component.name as component_product_name',
                'service_centers.name as store_name'
            )
            ->where('food_bom.product_id', '=', $productId)
            ->where('food_bom.is_active', '=', true)
            ->get();

        if ($bomItems) {
            $result = [
                'status' => 101,
                'message' => 'BOM items retrieved successfully',
                'bom_items' => $bomItems
            ];
            return $this->sendResponse($result, 'BOM items retrieved successfully', 201);
        }

        $result = ['status' => 103, 'message' => 'Error retrieving BOM items'];
        return $this->sendResponse($result, 'Error retrieving BOM items', 201);
    }

    /**
     * Get BOM items for a specific store
     */
    public function bomPerStore($storeId): JsonResponse
    {
        $bomItems = DB::table('food_bom')
            ->join('products as product', 'food_bom.product_id', '=', 'product.id')
            ->join('products as component', 'food_bom.component_product_id', '=', 'component.id')
            ->select(
                'food_bom.*',
                'product.name as product_name',
                'component.name as component_product_name'
            )
            ->where('food_bom.store_id', '=', $storeId)
            ->where('food_bom.is_active', '=', true)
            ->get();

        if ($bomItems) {
            $result = [
                'status' => 101,
                'message' => 'BOM items retrieved successfully',
                'bom_items' => $bomItems
            ];
            return $this->sendResponse($result, 'BOM items retrieved successfully', 201);
        }

        $result = ['status' => 103, 'message' => 'Error retrieving BOM items'];
        return $this->sendResponse($result, 'Error retrieving BOM items', 201);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request): JsonResponse
    {
        // Validate inputs using DataValidation model
        $validation = DataValidation::validate($request->all(), [
            'product_id' => 'required|integer|exists:products,id',
            'food_type_id' => 'nullable|integer|exists:food_types,id',
            'component_product_id' => 'required|integer|exists:products,id',
            'component_qty' => 'required|numeric|min:0',
            'uom' => 'nullable|string|max:30',
            'store_id' => 'nullable|integer|exists:service_centers,id',
            'is_active' => 'nullable|boolean',
            'effective_from' => 'nullable|date',
            'effective_to' => 'nullable|date|after_or_equal:effective_from',
            'notes' => 'nullable|string',
            'created_by' => 'required|integer|exists:users,id',
        ]);

        // If not valid, return error messages
        if (!$validation['status']) {
            return $this->sendResponse($validation, 'Validation Error', 400);
        }

        try {
            // Check for duplicate active BOM line
            $existingBom = DB::table('food_bom')
                ->where('product_id', $request->product_id)
                ->where('component_product_id', $request->component_product_id)
                ->where('store_id', $request->store_id)
                ->where('is_active', true)
                ->first();

            if ($existingBom) {
                $result = [
                    'status' => 103,
                    'message' => 'An active BOM line already exists for this product, component, and store combination'
                ];
                return $this->sendResponse($result, 'Duplicate BOM line', 400);
            }

            // Create new BOM item
            $bom = new FoodBom();
            $bomData = [
                'product_id' => $request->product_id,
                'food_type_id' => $request->food_type_id,
                'component_product_id' => $request->component_product_id,
                'component_qty' => $request->component_qty,
                'uom' => $request->uom,
                'store_id' => $request->store_id,
                'is_active' => $request->is_active ?? true,
                'effective_from' => $request->effective_from,
                'effective_to' => $request->effective_to,
                'notes' => $request->notes,
                'created_by' => $request->created_by,
                'updated_by' => $request->created_by,
            ];

            $bom->fill($bomData);

            if ($bom->save()) {
                // Fetch the created BOM with related data
                $createdBom = DB::table('food_bom')
                    ->join('products as product', 'food_bom.product_id', '=', 'product.id')
                    ->join('products as component', 'food_bom.component_product_id', '=', 'component.id')
                    ->leftJoin('service_centers', 'food_bom.store_id', '=', 'service_centers.id')
                    ->select(
                        'food_bom.*',
                        'product.name as product_name',
                        'component.name as component_product_name',
                        'service_centers.name as store_name'
                    )
                    ->where('food_bom.id', '=', $bom->id)
                    ->first();
                
                return $this->sendResponse($createdBom, 'BOM item created successfully', 100);
            } else {
                return $this->sendResponse(null, 'BOM item creation failed', 400);
            }
        } catch (Exception $e) {
            return $this->sendResponse(['error' => $e->getMessage()], 'BOM item creation failed', 400);
        }
    }

    /**
     * Display the specified resource.
     */
    public function show($id): JsonResponse
    {
        $bom = DB::table('food_bom')
            ->join('products as product', 'food_bom.product_id', '=', 'product.id')
            ->join('products as component', 'food_bom.component_product_id', '=', 'component.id')
            ->leftJoin('service_centers', 'food_bom.store_id', '=', 'service_centers.id')
            ->leftJoin('users as creator', 'food_bom.created_by', '=', 'creator.id')
            ->leftJoin('users as updater', 'food_bom.updated_by', '=', 'updater.id')
            ->select(
                'food_bom.*',
                'product.name as product_name',
                'component.name as component_product_name',
                'service_centers.name as store_name',
                DB::raw("CONCAT(creator.first_name, ' ', creator.last_name) as created_by_name"),
                DB::raw("CONCAT(updater.first_name, ' ', updater.last_name) as updated_by_name")
            )
            ->where('food_bom.id', '=', $id)
            ->first();

        if ($bom) {
            $result = [
                'status' => 101,
                'message' => 'BOM item retrieved successfully',
                'bom_item' => $bom
            ];
            return $this->sendResponse($result, 'BOM item retrieved successfully', 201);
        }

        $result = ['status' => 103, 'message' => 'BOM item not found'];
        return $this->sendResponse($result, 'BOM item not found', 404);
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
            'notes' => 'nullable|string',
            'updated_by' => 'required|integer|exists:users,id',
        ]);

        // If not valid, return error messages
        if (!$validation['status']) {
            return $this->sendResponse($validation, 'Validation Error', 400);
        }

        try {
            $bom = FoodBom::find($id);

            if (!$bom) {
                $result = ['status' => 103, 'message' => 'BOM item not found'];
                return $this->sendResponse($result, 'BOM item not found', 404);
            }

            // Update only provided fields
            $updateData = $request->only([
                'component_qty',
                'uom',
                'is_active',
                'effective_from',
                'effective_to',
                'notes',
            ]);
            $updateData['updated_by'] = $request->updated_by;

            if ($bom->update($updateData)) {
                $result = [
                    'status' => 101,
                    'message' => 'BOM item updated successfully',
                    'bom_item' => $bom
                ];
                return $this->sendResponse($result, 'BOM item updated successfully', 100);
            } else {
                $result = ['status' => 103, 'message' => 'BOM item update failed'];
                return $this->sendResponse($result, 'BOM item update failed', 400);
            }
        } catch (Exception $e) {
            return $this->sendResponse(['error' => $e->getMessage()], 'BOM item update failed', 400);
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy($id): JsonResponse
    {
        try {
            $bom = FoodBom::find($id);

            if (!$bom) {
                $result = ['status' => 103, 'message' => 'BOM item not found'];
                return $this->sendResponse($result, 'BOM item not found', 404);
            }

            if ($bom->delete()) {
                $result = [
                    'status' => 101,
                    'message' => 'BOM item deleted successfully'
                ];
                return $this->sendResponse($result, 'BOM item deleted successfully', 100);
            } else {
                $result = ['status' => 103, 'message' => 'BOM item deletion failed'];
                return $this->sendResponse($result, 'BOM item deletion failed', 400);
            }
        } catch (Exception $e) {
            return $this->sendResponse(['error' => $e->getMessage()], 'BOM item deletion failed', 400);
        }
    }
}

