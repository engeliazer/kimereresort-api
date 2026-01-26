<?php

namespace App\Http\Controllers\food;

use App\Http\Controllers\common\BaseController;
use App\Models\DataValidation;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Exception;

class FoodProductionController extends BaseController
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request): JsonResponse
    {
        $storeId = $request->get('store_id');
        $status = $request->get('status');
        $dateFrom = $request->get('date_from');
        $dateTo = $request->get('date_to');
        $foodTypeId = $request->get('food_type_id');

        $query = DB::table('food_productions as fp')
            ->join('products as p', 'fp.produced_product_id', '=', 'p.id')
            ->join('service_centers as sc', 'fp.kitchen_store_id', '=', 'sc.id')
            ->leftJoin('food_types as ft', 'fp.food_type_id', '=', 'ft.id')
            ->leftJoin('users as creator', 'fp.created_by', '=', 'creator.id')
            ->leftJoin('users as poster', 'fp.posted_by', '=', 'poster.id')
            ->leftJoin('users as voider', 'fp.voided_by', '=', 'voider.id')
            ->select(
                'fp.*',
                'p.name as produced_product_name',
                'sc.name as kitchen_store_name',
                'ft.name as food_type_name',
                DB::raw("CONCAT(creator.first_name, ' ', creator.last_name) as created_by_name"),
                DB::raw("CONCAT(poster.first_name, ' ', poster.last_name) as posted_by_name"),
                DB::raw("CONCAT(voider.first_name, ' ', voider.last_name) as voided_by_name")
            );

        if ($storeId) {
            $query->where('fp.kitchen_store_id', '=', $storeId);
        }

        if ($status) {
            $query->where('fp.status', '=', $status);
        }

        if ($dateFrom) {
            $query->whereDate('fp.production_date', '>=', $dateFrom);
        }

        if ($dateTo) {
            $query->whereDate('fp.production_date', '<=', $dateTo);
        }

        if ($foodTypeId) {
            $query->where('fp.food_type_id', '=', $foodTypeId);
        }

        $productions = $query->orderBy('fp.production_date', 'desc')
            ->orderBy('fp.id', 'desc')
            ->get();

        $result = [
            'status' => 101,
            'message' => 'Food productions retrieved successfully',
            'productions' => $productions
        ];

        return $this->sendResponse($result, 'Food productions retrieved successfully', 201);
    }

    /**
     * Get productions for a specific store
     */
    public function productionsPerStore($storeId, Request $request): JsonResponse
    {
        $status = $request->get('status');
        $dateFrom = $request->get('date_from');
        $dateTo = $request->get('date_to');

        $query = DB::table('food_productions as fp')
            ->join('products as p', 'fp.produced_product_id', '=', 'p.id')
            ->leftJoin('food_types as ft', 'fp.food_type_id', '=', 'ft.id')
            ->leftJoin('users as creator', 'fp.created_by', '=', 'creator.id')
            ->select(
                'fp.*',
                'p.name as produced_product_name',
                'ft.name as food_type_name',
                DB::raw("CONCAT(creator.first_name, ' ', creator.last_name) as created_by_name")
            )
            ->where('fp.kitchen_store_id', '=', $storeId);

        if ($status) {
            $query->where('fp.status', '=', $status);
        }

        if ($dateFrom) {
            $query->whereDate('fp.production_date', '>=', $dateFrom);
        }

        if ($dateTo) {
            $query->whereDate('fp.production_date', '<=', $dateTo);
        }

        $productions = $query->orderBy('fp.production_date', 'desc')
            ->orderBy('fp.id', 'desc')
            ->get();

        $result = [
            'status' => 101,
            'message' => 'Food productions retrieved successfully',
            'productions' => $productions
        ];

        return $this->sendResponse($result, 'Food productions retrieved successfully', 201);
    }

    /**
     * Store a newly created resource in storage.
     * Creates food production using stored procedure
     */
    public function store(Request $request): JsonResponse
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
            'food_type_id' => 'required|integer|exists:food_types,id',
            'produced_qty' => 'required|numeric|min:0.000001',
            'kitchen_store_id' => 'required|integer|exists:service_centers,id',
            'notes' => 'nullable|string|max:500',
        ]);

        if (!$validation['status']) {
            return $this->sendResponse($validation, 'Validation Error', 400);
        }

        try {
            // Get the produced_product_id from food_type_id via food_bom table
            $bomEntry = DB::table('food_bom')
                ->where('food_type_id', $request->food_type_id)
                ->where('is_active', 1)
                ->first();

            if (!$bomEntry) {
                return $this->sendResponse([
                    'status' => 103,
                    'message' => 'No active BOM found for this food type. Cannot determine produced product.',
                ], 'BOM not found', 404);
            }

            $producedProductId = $bomEntry->product_id;

            // Verify the product exists and is active
            $product = DB::table('products')
                ->where('id', $producedProductId)
                ->first();

            if (!$product) {
                return $this->sendResponse([
                    'status' => 103,
                    'message' => 'Produced product not found for this food type',
                ], 'Product not found', 404);
            }

            // Check if product is active (status = 1, or null defaults to active)
            if (isset($product->status) && $product->status != 1) {
                return $this->sendResponse([
                    'status' => 103,
                    'message' => 'Produced product is not active (status = 0)',
                ], 'Product not active', 400);
            }

            // Call the stored procedure
            DB::statement('CALL sp_create_food_production(?, ?, ?, ?, ?, ?, @p_status, @p_message, @p_production_id)', [
                $request->food_type_id,
                $producedProductId,
                $request->produced_qty,
                $request->kitchen_store_id,
                $userId,
                $request->notes ?? null,
            ]);

            // Retrieve the OUT parameters
            $result = DB::select('SELECT @p_status as status, @p_message as message, @p_production_id as production_id');
            
            if (empty($result)) {
                return $this->sendResponse([
                    'status' => 103,
                    'message' => 'Failed to retrieve stored procedure result'
                ], 'Production creation failed', 400);
            }
            
            $status = $result[0]->status ?? 0;
            $message = $result[0]->message ?? 'Unknown error from stored procedure';
            $productionId = $result[0]->production_id ?? null;

            if ($status == 1 && $productionId) {
                // Fetch the created production with details
                $production = $this->getProductionWithDetails($productionId);

                $response = [
                    'status' => 101,
                    'message' => $message,
                    'production' => $production
                ];

                return $this->sendResponse($response, $message, 201);
            } else {
                $response = [
                    'status' => 103,
                    'message' => $message
                ];

                return $this->sendResponse($response, $message, 400);
            }
        } catch (Exception $e) {
            $response = [
                'status' => 103,
                'message' => 'Food production creation failed: ' . $e->getMessage()
            ];

            return $this->sendResponse($response, 'Food production creation failed', 400);
        }
    }

    /**
     * Display the specified resource.
     */
    public function show($id): JsonResponse
    {
        $production = $this->getProductionWithDetails($id);

        if ($production) {
            $result = [
                'status' => 101,
                'message' => 'Food production retrieved successfully',
                'production' => $production
            ];

            return $this->sendResponse($result, 'Food production retrieved successfully', 201);
        }

        $result = ['status' => 103, 'message' => 'Food production not found'];
        return $this->sendResponse($result, 'Food production not found', 404);
    }

    /**
     * Get production details (raw materials used)
     */
    public function getProductionDetails($id): JsonResponse
    {
        $details = DB::table('food_production_details as fpd')
            ->join('products as p', 'fpd.raw_product_id', '=', 'p.id')
            ->select(
                'fpd.*',
                'p.name as raw_product_name'
            )
            ->where('fpd.food_production_id', '=', $id)
            ->get();

        $result = [
            'status' => 101,
            'message' => 'Production details retrieved successfully',
            'details' => $details
        ];

        return $this->sendResponse($result, 'Production details retrieved successfully', 201);
    }

    /**
     * Post a food production (change status from DRAFT to POSTED)
     */
    public function postProduction(Request $request, $id): JsonResponse
    {
        $userId = Auth::id();

        if (!$userId) {
            return $this->sendResponse([
                'status' => 103,
                'message' => 'Unauthenticated: unable to determine user from session',
            ], 'Unauthenticated', 401);
        }

        try {
            $production = DB::table('food_productions')->where('id', $id)->first();

            if (!$production) {
                return $this->sendResponse(['status' => 103, 'message' => 'Food production not found'], 'Food production not found', 404);
            }

            if ($production->status !== 'DRAFT') {
                return $this->sendResponse(
                    ['status' => 103, 'message' => 'Only DRAFT productions can be posted'],
                    'Invalid status for posting',
                    400
                );
            }

            DB::table('food_productions')
                ->where('id', $id)
                ->update([
                    'status' => 'POSTED',
                    'posted_by' => $userId,
                    'posted_at' => now(),
                    'updated_at' => now(),
                ]);

            $updatedProduction = $this->getProductionWithDetails($id);

            $result = [
                'status' => 101,
                'message' => 'Food production posted successfully',
                'production' => $updatedProduction
            ];

            return $this->sendResponse($result, 'Food production posted successfully', 201);
        } catch (Exception $e) {
            return $this->sendResponse(
                ['status' => 103, 'message' => 'Failed to post production: ' . $e->getMessage()],
                'Failed to post production',
                400
            );
        }
    }

    /**
     * Void a food production
     */
    public function voidProduction(Request $request, $id): JsonResponse
    {
        $userId = Auth::id();

        if (!$userId) {
            return $this->sendResponse([
                'status' => 103,
                'message' => 'Unauthenticated: unable to determine user from session',
            ], 'Unauthenticated', 401);
        }

        $validation = DataValidation::validate($request->all(), [
            'void_reason' => 'required|string|max:255',
        ]);

        if (!$validation['status']) {
            return $this->sendResponse($validation, 'Validation Error', 400);
        }

        try {
            // Call stored procedure to void the production
            $result = DB::select('CALL sp_void_food_production(?, ?, ?, @p_status, @p_message)', [
                $id,
                $userId,
                $request->void_reason,
            ]);

            // Get the OUT parameters
            $outParams = DB::select('SELECT @p_status as status, @p_message as message')[0];

            if ($outParams->status == 1) {
                // Get updated production details
                $updatedProduction = $this->getProductionWithDetails($id);
                
                return $this->sendResponse([
                    'status' => 101,
                    'message' => $outParams->message,
                    'production' => $updatedProduction,
                ], 'Production voided successfully', 200);
            } else {
                return $this->sendResponse([
                    'status' => 103,
                    'message' => $outParams->message,
                ], 'Failed to void production', 400);
            }
        } catch (Exception $e) {
            return $this->sendResponse(
                ['status' => 103, 'message' => 'Failed to void production: ' . $e->getMessage()],
                'Failed to void production',
                400
            );
        }
    }

    /**
     * Show the form for creating a new resource.
     * Not applicable for food productions (created via stored procedure)
     */
    public function create(): JsonResponse
    {
        return $this->sendResponse(
            ['status' => 103, 'message' => 'Use POST /api/products/food-productions to create a production'],
            'Method not applicable',
            405
        );
    }

    /**
     * Show the form for editing the specified resource.
     * Food productions cannot be edited, only posted or voided
     */
    public function edit($id): JsonResponse
    {
        return $this->sendResponse(
            ['status' => 103, 'message' => 'Food productions cannot be edited. Use POST /api/products/food-productions/{id}/post to post or POST /api/products/food-productions/{id}/void to void'],
            'Method not applicable',
            405
        );
    }

    /**
     * Update the specified resource in storage.
     * Food productions cannot be updated, only posted or voided
     */
    public function update(Request $request, $id): JsonResponse
    {
        return $this->sendResponse(
            ['status' => 103, 'message' => 'Food productions cannot be updated. Use POST /api/products/food-productions/{id}/post to post or POST /api/products/food-productions/{id}/void to void'],
            'Method not applicable',
            405
        );
    }

    /**
     * Remove the specified resource from storage.
     * Food productions cannot be deleted, only voided
     */
    public function destroy($id): JsonResponse
    {
        return $this->sendResponse(
            ['status' => 103, 'message' => 'Food productions cannot be deleted. Use POST /api/products/food-productions/{id}/void to void a production'],
            'Method not applicable',
            405
        );
    }

    /**
     * Helper method to get production with all details
     */
    private function getProductionWithDetails($id)
    {
        $production = DB::table('food_productions as fp')
            ->join('products as p', 'fp.produced_product_id', '=', 'p.id')
            ->join('service_centers as sc', 'fp.kitchen_store_id', '=', 'sc.id')
            ->leftJoin('food_types as ft', 'fp.food_type_id', '=', 'ft.id')
            ->leftJoin('users as creator', 'fp.created_by', '=', 'creator.id')
            ->leftJoin('users as poster', 'fp.posted_by', '=', 'poster.id')
            ->leftJoin('users as voider', 'fp.voided_by', '=', 'voider.id')
            ->select(
                'fp.*',
                'p.name as produced_product_name',
                'sc.name as kitchen_store_name',
                'ft.name as food_type_name',
                DB::raw("CONCAT(creator.first_name, ' ', creator.last_name) as created_by_name"),
                DB::raw("CONCAT(poster.first_name, ' ', poster.last_name) as posted_by_name"),
                DB::raw("CONCAT(voider.first_name, ' ', voider.last_name) as voided_by_name")
            )
            ->where('fp.id', '=', $id)
            ->first();

        if ($production) {
            // Get production details (raw materials)
            $production->details = DB::table('food_production_details as fpd')
                ->join('products as p', 'fpd.raw_product_id', '=', 'p.id')
                ->select(
                    'fpd.*',
                    'p.name as raw_product_name'
                )
                ->where('fpd.food_production_id', '=', $id)
                ->get();
        }

        return $production;
    }
}
