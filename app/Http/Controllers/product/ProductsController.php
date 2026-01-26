<?php

namespace App\Http\Controllers\product;

use App\Http\Controllers\common\BaseController;
use App\Models\DataValidation;
use App\Models\product\Product;
use App\Models\product\ProductCategory;
use App\Models\stock\StockTransactions;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class ProductsController extends BaseController
{
    /**
     * Display a listing of the resource.
     *
     * @return Response
     */
    public function index()
    {
        //
    } 

    public function productsPerStore(Request $request, $id): JsonResponse
    {
        $classification = $request->classification;
        $classifications = DB::table('product_classifications')->get();

        $store = DB::table('service_centers')->where('id', '=', $id)->first();

        if ($classification !== null && $classification !== '' && $classification !== 'null') {

            if ($classification == 'unclassified') {
                $products = DB::table('products')
                    ->join('product_categories', 'products.category_id', '=', 'product_categories.id')
                    ->join('service_centers', 'product_categories.store_id', '=', 'service_centers.id')
                    ->leftJoin('product_classifications', 'products.classification_id', '=', 'product_classifications.id')
                    ->leftJoin('unit_of_measures', 'products.measure_id', '=', 'unit_of_measures.id')
                    ->select(
                        'products.*', 
                        'product_categories.name as category_name', 
                        'product_classifications.name as classification_name',
                        'unit_of_measures.name as unit_name',
                        'unit_of_measures.short_name as unit_abbr'
                    )
                    ->whereNull('products.classification_id')
                    ->where('service_centers.subscriber_id', '=', $store->subscriber_id)->get();
            } else {
                $products = DB::table('products')
                    ->join('product_categories', 'products.category_id', '=', 'product_categories.id')
                    ->join('service_centers', 'product_categories.store_id', '=', 'service_centers.id')
                    ->leftJoin('product_classifications', 'products.classification_id', '=', 'product_classifications.id')
                    ->leftJoin('unit_of_measures', 'products.measure_id', '=', 'unit_of_measures.id')
                    ->select(
                        'products.*', 
                        'product_categories.name as category_name', 
                        'product_classifications.name as classification_name',
                        'unit_of_measures.name as unit_name',
                        'unit_of_measures.short_name as unit_abbr'
                    )
                    ->where('products.classification_id', '=', $classification)
                    ->where('service_centers.subscriber_id', '=', $store->subscriber_id)->get();
            }
        } else {
            $products = DB::table('products')
                ->join('product_categories', 'products.category_id', '=', 'product_categories.id')
                ->join('service_centers', 'product_categories.store_id', '=', 'service_centers.id')
                ->leftJoin('product_classifications', 'products.classification_id', '=', 'product_classifications.id')
                ->leftJoin('unit_of_measures', 'products.measure_id', '=', 'unit_of_measures.id')
                ->select(
                    'products.*', 
                    'product_categories.name as category_name', 
                    'product_classifications.name as classification_name',
                    'unit_of_measures.name as unit_name',
                    'unit_of_measures.short_name as unit_abbr'
                )
                ->where('service_centers.subscriber_id', '=', $store->subscriber_id)->get();
        } 


        if ($products) {
            $result = ['status' => 101, 'message' => 'Products Retrieved Successfully', 'products' => $products,'classifications' => $classifications];
            return $this->sendResponse($result, 'Products Retrieved Successfully', 201);
        }
        $result = ['status' => 103, 'message' => 'Error Retrieving Products',];
        return $this->sendResponse($result, 'Error Retrieving Products', 201);
    }

    /**
     * Get products for a specific store that have stock entries (available in stock_statuses)
     */
    public function productsPerStoreWithStock(Request $request, $id): JsonResponse
    {
        $classification = $request->classification;
        $classifications = DB::table('product_classifications')->get();

        $baseQuery = DB::table('products as p')
            ->join('product_categories as pc', 'p.category_id', '=', 'pc.id')
            ->join('stock_statuses as ss', function($join) use ($id) {
                $join->on('p.id', '=', 'ss.product_id')
                     ->where('ss.store_id', '=', $id);
            })
            ->leftJoin('product_classifications as pcl', 'p.classification_id', '=', 'pcl.id')
            ->leftJoin('unit_of_measures as uom', 'p.measure_id', '=', 'uom.id')
            ->select(
                'p.*',
                'pc.name as category_name',
                'pcl.name as classification_name',
                'ss.quantity as stock_quantity',
                'ss.activity as stock_activity',
                'uom.name as unit_name',
                'uom.short_name as unit_abbr'
            );

        if ($classification !== null && $classification !== '' && $classification !== 'null') {
            if ($classification == 'unclassified') {
                $baseQuery->whereNull('p.classification_id');
            } else {
                $baseQuery->where('p.classification_id', '=', $classification);
            }
        }

        $products = $baseQuery->orderBy('p.name', 'asc')->get();

        if ($products) {
            $result = [
                'status' => 101,
                'message' => 'Products with stock retrieved successfully',
                'products' => $products,
                'classifications' => $classifications
            ];
            return $this->sendResponse($result, 'Products with stock retrieved successfully', 201);
        }

        $result = ['status' => 103, 'message' => 'Error retrieving products with stock'];
        return $this->sendResponse($result, 'Error retrieving products with stock', 201);
    }

    public function unApprovedCategories($id): JsonResponse
    {
        //get categories using store id
        $categories = Product::where('store_id', $id)->where('status', 0)->get();
        if ($categories) {
            $result = ['status' => 101, 'message' => 'Categories Retrieved Successfully', 'categories' => $categories];
            return $this->sendResponse($result, 'Categories Retrieved Successfully', 201);
        }
        $result = ['status' => 103, 'message' => 'Error Retrieving Categories',];
        return $this->sendResponse($result, 'Error Retrieving Categories', 201);
    }


    /**
     * Store a newly created resource in storage.
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function store(Request $request): JsonResponse
    {
        //Create Category using the request data
//        validate the request using DataValidation model

        $validation = DataValidation::validate($request->all(), //            get the validation rules from the fillables of the model

            ['name' => 'required|string', 'description' => 'required|string', 'category_id' => 'required|integer', 'purchase_price' => 'nullable|numeric', 'unit_of_measure' => 'required|string', 'created_by' => 'required|integer', 'updated_by' => 'nullable|integer',]);
//        if not valid, return error messages
        if (!$validation['status']) {
            return $this->sendResponse($validation, 'Validation Error', 400);
        } else {

//            if valid, create the product using products model
//            prepare the details into a variable
            DB::beginTransaction();

            $details = ['name' => $request->name, 'description' => $request->description, 'category_id' => $request->category_id, 'measure_id' => $request->unit_of_measure, 'created_by' => $request->created_by, 'updated_by' => $request->updated_by, 'store_id' => $request->store_id, 'current_purchase_price' => $request->current_purchase_price];
            if ($product = Product::create($details)) {

//                Log the activity using ActivityLog model
                $category = ProductCategory::find($request->category_id)->toArray();
//                $log = ActivityLog::createActivityLog($product->id, 'Created Category - ' . $request->name, 'Create Product', $category['store_id'], $request->created_by);
//                Update StockTransactions
                $details = ['product_id' => $product->id, 'store_id' => $category['store_id'], 'quantity' => 1, 'purchase_price' => 0, 'max_discount' => 0, 'taxable' => 0, 'tax_rate' => 0, 'created_by' => $request->created_by, 'batch_id' => $product->id . '-00000000' . '-0000'];

                if ($category['business_type'] != 'Products') {
                    if (StockTransactions::addToCurrentStock($details)) {
                        if (StockTransactions::initializeStockStatus($details)) {
                            DB::commit();
                        } else {
                            $result = ['status' => 103, 'message' => 'Error Creating Product Transaction',];
                            DB::rollBack();
                            return $this->sendResponse($result, 'Error Creating Product Transaction', 201);
                        }

                    } else {
                        $result = ['status' => 103, 'message' => 'Error Creating Service Product Transaction',];
                        DB::rollBack();
                        return $this->sendResponse($result, 'Error Creating Service Product Transaction', 201);

                    }

                } else {

//                    if (StockTransactions::logStockTransaction($product->id, $category['store_id'], 'IN', $request->quantity, 'New Product', $request->created_by, true)) {
                    if (StockTransactions::initializeStockStatus($details)) {
                        DB::commit();
                    }

                }
                $result = ['status' => 100, 'message' => 'Product Created Successfully',];
                return $this->sendResponse($result, 'Product Created Successfully', 201);
            }
//            Return error message
            $result = ['status' => 103, 'message' => 'Error Creating Product',];
            return $this->sendResponse($result, 'Error Creating Product', 201);

        }
    }

//    save image


    /**
     * Show the form for creating a new resource.
     *
     * @return Response
     */
    public function create()
    {
        //
    }

    /**
     * Display the specified resource.
     *
     * @param int $id
     * @return JsonResponse
     */
    public function show($id): JsonResponse
    {
        //Get product details using id
        $product = Products::find($id);
        if ($product) {
            $result = ['status' => 101, 'message' => 'Product Retrieved Successfully', 'product' => $product];
            return $this->sendResponse($result, 'Product Retrieved Successfully', 201);
        }
        $result = ['status' => 103, 'message' => 'Error Retrieving Product',];
        return $this->sendResponse($result, 'Error Retrieving Product', 201);
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param int $id
     * @return Response
     */
    public function edit($id)
    {
        //
    }

    /**
     * Get unit of measure for a specific product.
     */
    public function getProductUom($productId): JsonResponse
    {
        $uom = DB::table('products as p')
            ->leftJoin('unit_of_measures as u', 'p.measure_id', '=', 'u.id')
            ->select(
                'p.id as product_id',
                'p.name as product_name',
                'p.measure_id',
                'u.name as unit_name',
                'u.short_name as unit_abbr',
                DB::raw('NULL as unit_description')
            )
            ->where('p.id', '=', $productId)
            ->first();

        if (!$uom) {
            return $this->sendResponse(null, 'Product not found', 404);
        }

        $result = [
            'status' => 101,
            'message' => 'Unit of measure retrieved successfully',
            'uom' => $uom,
        ];

        return $this->sendResponse($result, 'Unit of measure retrieved successfully', 201);
    }

    /**
     * Get all product classifications
     */
    public function getClassifications(): JsonResponse
    {
        try {
            $classifications = DB::table('product_classifications')
                ->select('id', 'name', 'description')
                ->orderBy('name', 'asc')
                ->get();

            if ($classifications->isNotEmpty()) {
                // Map the classifications to include label and value for dropdowns
                $formattedClassifications = $classifications->map(function ($classification) {
                    return [
                        'id' => $classification->id,
                        'value' => $classification->id,
                        'name' => $classification->name,
                        'label' => $classification->name,
                        'description' => $classification->description
                    ];
                });

                return $this->sendResponse([
                    'status' => 100,
                    'message' => 'Product classifications retrieved successfully',
                    'classifications' => $formattedClassifications,
                    'total' => $formattedClassifications->count()
                ], 'Product classifications retrieved successfully', 200);
            }

            return $this->sendResponse([
                'status' => 404,
                'message' => 'No product classifications found',
                'classifications' => [],
                'total' => 0
            ], 'No product classifications found', 404);

        } catch (\Exception $e) {
            return $this->sendResponse([
                'status' => 500,
                'message' => 'Error retrieving product classifications',
                'error' => $e->getMessage()
            ], 'Error retrieving product classifications', 500);
        }
    }

    /**
     * Update product classifications
     */
    public function updateClassifications(Request $request): JsonResponse
    {
        try {
            // Validate request
            $request->validate([
                'product_ids' => 'required|array|min:1',
                'product_ids.*' => 'required|integer|exists:products,id',
                'classification_id' => 'required|integer|exists:product_classifications,id'
            ]);

            $productIds = $request->product_ids;
            $classificationId = $request->classification_id;
            $updatedBy = Auth::id();

            // Update products with new classification
            $updated = DB::table('products')
                ->whereIn('id', $productIds)
                ->update([
                    'classification_id' => $classificationId,
                    'updated_by' => $updatedBy,
                    'updated_at' => now()
                ]);

            if ($updated) {
                return $this->sendResponse([
                    'status' => 100,
                    'message' => 'Product classifications updated successfully',
                    'updated_count' => $updated,
                    'classification_id' => $classificationId
                ], 'Product classifications updated successfully', 100);
            } else {
                return $this->sendResponse([
                    'status' => 500,
                    'message' => 'Failed to update product classifications'
                ], 'Failed to update product classifications', 500);
            }

        } catch (\Illuminate\Validation\ValidationException $e) {
            return $this->sendResponse([
                'status' => 400,
                'message' => 'Validation failed',
                'errors' => $e->errors()
            ], 'Validation failed', 400);

        } catch (\Exception $e) {
            return $this->sendResponse([
                'status' => 500,
                'message' => 'Error updating product classifications',
                'error' => $e->getMessage()
            ], 'Error updating product classifications', 500);
        }
    }

    /**
     * Update the specified resource in storage.
     *
     * @param Request $request
     * @param int $id
     * @return JsonResponse
     */
    public function update(Request $request, $id): JsonResponse
    {
        // Fetch the existing Category
        $product = Product::find($id);

        if (!$product) {
            // Handle the case where the category with the given ID is not found
            return $this->sendResponse(['status' => 404, 'message' => 'Product not found'], 100);
        }

        // Store the current details for logging
        $oldDetails = $product->toArray();

        // Initialize an array of fields to exclude
        $excludeFields = ['created_at', 'created_by'];

        // Exclude additional fields as needed
        // $excludeFields[] = 'field1';
        // $excludeFields[] = 'field2';

        // Update the category with the new details, excluding specified fields
        $product->update($request->except($excludeFields));

        // Fetch the updated category details
        $newDetails = $product->fresh()->toArray();

        // Log the activity using ActivityLog model with the new values
        $category = ProductCategory::find($newDetails['category_id'])->toArray();
//        $log = ActivityLog::createActivityLog($id, 'Updated Product - ' . $newDetails['name'], $newDetails['status'] == 1 ? 'Approved Category' : 'Update Category', $category['store_id'], $newDetails['updated_by']);

//        if old quantity is not equal to new quantity, update stock with the difference
//        if ($oldDetails['quantity'] != $newDetails['quantity']) {
//            $difference = $newDetails['quantity'] - $oldDetails['quantity'];
////            ensure difference is positive
//            $stock = StockTransactions::logStockTransaction($id, $category['store_id'], $difference > 0 ? 'IN' : 'OUT', abs($difference), 'Update Product', $newDetails['updated_by']);
//        }

        $result = ['status' => 100, 'message' => 'Product Updated Successfully'];
        return $this->sendResponse($result, 'Product Updated Successfully', 201);
    }


    /**
     * Remove the specified resource from storage.
     * This method performs comprehensive checks to ensure the product can be safely deleted.
     *
     * @param int $id
     * @return JsonResponse
     */
    public function destroy($id): JsonResponse
    {
        DB::beginTransaction();
        
        try {
            // Check if product exists
            $product = Product::find($id);
            if (!$product) {
                return $this->sendResponse([
                    'status' => 404,
                    'message' => 'Product not found'
                ], 'Product not found', 404);
            }

            $productName = $product->name;
            $blockingItems = [];

            // 1. Check for active orders containing this product
            $activeOrders = DB::table('order_details')
                ->join('orders', 'order_details.order_id', '=', 'orders.id')
                ->where('order_details.product_id', $id)
                ->whereNotIn('orders.status', ['COMPLETED', 'CANCELLED'])
                ->count();
            
            if ($activeOrders > 0) {
                $blockingItems[] = [
                    'type' => 'Active Orders',
                    'count' => $activeOrders,
                    'message' => "Product is used in {$activeOrders} active order(s). Complete or cancel these orders first."
                ];
            }

            // 2. Check for sales containing this product (check via orders status)
            $activeSales = DB::table('sale_details')
                ->join('sales', 'sale_details.sale_id', '=', 'sales.id')
                ->join('orders', 'sales.order_id', '=', 'orders.id')
                ->where('sale_details.product_id', $id)
                ->whereNotIn('orders.status', ['COMPLETED', 'CANCELLED'])
                ->count();
            
            if ($activeSales > 0) {
                $blockingItems[] = [
                    'type' => 'Active Sales',
                    'count' => $activeSales,
                    'message' => "Product is used in {$activeSales} sale(s) with active orders. Complete or cancel these orders first."
                ];
            }

            // 3. Check for active purchase requests
            $activePurchaseRequests = DB::table('purchase_request_details')
                ->join('purchase_requests', 'purchase_request_details.request_id', '=', 'purchase_requests.id')
                ->where('purchase_request_details.product_id', $id)
                ->whereNotIn('purchase_requests.status', ['APPROVED', 'CANCELLED', 'REJECTED'])
                ->count();
            
            if ($activePurchaseRequests > 0) {
                $blockingItems[] = [
                    'type' => 'Active Purchase Requests',
                    'count' => $activePurchaseRequests,
                    'message' => "Product is used in {$activePurchaseRequests} active purchase request(s). Approve or cancel these requests first."
                ];
            }

            // 4. Check for current stock (informational, will be deleted automatically)
            $currentStock = DB::table('stock_statuses')
                ->where('product_id', $id)
                ->sum('quantity');
            
            if ($currentStock > 0) {
                $blockingItems[] = [
                    'type' => 'Current Stock',
                    'count' => $currentStock,
                    'message' => "Product has {$currentStock} units in stock. Stock records will be automatically deleted."
                ];
            }

            // 5. Check for menu components (product used as menu or component)
            $menuComponentsAsMenu = DB::table('menu_components')
                ->where('menu_product_id', $id)
                ->count();
            
            $menuComponentsAsComponent = DB::table('menu_components')
                ->where('component_product_id', $id)
                ->count();
            
            if ($menuComponentsAsMenu > 0 || $menuComponentsAsComponent > 0) {
                $total = $menuComponentsAsMenu + $menuComponentsAsComponent;
                $blockingItems[] = [
                    'type' => 'Menu Components',
                    'count' => $total,
                    'message' => "Product is used in {$total} menu component(s) (as menu: {$menuComponentsAsMenu}, as component: {$menuComponentsAsComponent}). Menu components will be automatically deleted."
                ];
            }

            // 6. Check for food BOMs (product used as product or component)
            $foodBomAsProduct = DB::table('food_bom')
                ->where('product_id', $id)
                ->count();
            
            $foodBomAsComponent = DB::table('food_bom')
                ->where('component_product_id', $id)
                ->count();
            
            if ($foodBomAsProduct > 0 || $foodBomAsComponent > 0) {
                $total = $foodBomAsProduct + $foodBomAsComponent;
                $blockingItems[] = [
                    'type' => 'Food BOMs',
                    'count' => $total,
                    'message' => "Product is used in {$total} food BOM(s) (as product: {$foodBomAsProduct}, as component: {$foodBomAsComponent}). Food BOMs will be automatically deleted."
                ];
            }

            // 7. Check for food productions
            $foodProductions = DB::table('food_productions')
                ->where('produced_product_id', $id)
                ->count();
            
            if ($foodProductions > 0) {
                $blockingItems[] = [
                    'type' => 'Food Productions',
                    'count' => $foodProductions,
                    'message' => "Product is used in {$foodProductions} food production(s). Food productions will be automatically deleted."
                ];
            }

            // 8. Check for product_price_lists (NO CASCADE - requires manual cleanup)
            $priceLists = DB::table('product_price_lists')
                ->where('product_id', $id)
                ->count();
            
            if ($priceLists > 0) {
                // Delete price lists first (manual cleanup required)
                DB::table('product_price_lists')
                    ->where('product_id', $id)
                    ->delete();
            }

            // 9. Check for lease_services (NO CASCADE - requires manual cleanup)
            $leaseServices = DB::table('lease_services')
                ->where('product_id', $id)
                ->count();
            
            if ($leaseServices > 0) {
                // Delete lease services first (manual cleanup required)
                DB::table('lease_services')
                    ->where('product_id', $id)
                    ->delete();
            }

            // If there are blocking items that prevent deletion, return error
            $criticalBlockers = array_filter($blockingItems, function($item) {
                return in_array($item['type'], ['Active Orders', 'Active Sales', 'Active Purchase Requests']);
            });

            if (!empty($criticalBlockers)) {
                DB::rollBack();
                return $this->sendResponse([
                    'status' => 400,
                    'message' => 'Cannot delete product. It has active references that must be resolved first.',
                    'product_id' => $id,
                    'product_name' => $productName,
                    'blocking_items' => array_values($criticalBlockers),
                    'warning_items' => array_values(array_filter($blockingItems, function($item) {
                        return !in_array($item['type'], ['Active Orders', 'Active Sales', 'Active Purchase Requests']);
                    }))
                ], 'Cannot delete product', 400);
            }

            // All checks passed - proceed with deletion
            // Note: Most related records will be automatically deleted due to CASCADE constraints
            $product->delete();

            DB::commit();

            return $this->sendResponse([
                'status' => 100,
                'message' => 'Product deleted successfully',
                'product_id' => $id,
                'product_name' => $productName,
                'deleted_related_items' => array_map(function($item) {
                    return [
                        'type' => $item['type'],
                        'count' => $item['count']
                    ];
                }, $blockingItems)
            ], 'Product deleted successfully', 200);

        } catch (\Exception $e) {
            DB::rollBack();
            return $this->sendResponse([
                'status' => 500,
                'message' => 'Error deleting product',
                'error' => $e->getMessage()
            ], 'Error deleting product', 500);
        }
    }

    function getStoreProductPortfolio(Request $request): JsonResponse
    {
        $storeId = $request->storeId;
        $productId = $request->productId;
        $fromDate = $request->fromDate;
        $toDate = $request->toDate;
        $portfolio = DB::table('vw_product_store_portfolio')
            ->select([
                'id',
                'product_id',
                'product_name',
                'category_name',
                'from_store',
                'to_store',
                'store_id',
                'movement_date',
                'activity',
                'description',
                'quantity',
                'previous_quantity',
                'new_quantity',
                'created_by'
            ])
            ->where('product_id', $productId)
            ->where('store_id', $storeId)
            ->whereBetween('movement_date', [$fromDate, $toDate])
            ->orderBy('id', 'desc')
            ->get();

        $title = 'Product Store Portfolio between ' . $fromDate . ' and ' . $toDate;

        $result = ['status' => 100, 'message' => 'Product Store Portfolio Retrieved Successfully', 'portfolio' => $portfolio, 'title' => $title];
        return $this->sendResponse($result, 'Product Store Portfolio Retrieved Successfully', 100);
    }

}
