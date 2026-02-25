<?php

namespace App\Http\Controllers\product;

use App\Http\Controllers\common\BaseController;
use App\Models\product\Product;
use App\Models\product\ProductPriceList;
use App\Models\services\ServiceCenter;
use App\Models\stock\ManualStockUpdate;
use App\Models\stock\StockSession;
use App\Models\stock\StockStatus;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ProductPriceListController extends BaseController
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        //
    }

    public function pendingStorePriceList($storeId): JsonResponse
    {
        $subscriber = ServiceCenter::storeSubscriber($storeId);
        $subscriberId = $subscriber->id;
        $serviceCenters = DB::table('service_centers')
            ->where('service_centers.subscriber_id', '=', $subscriber->id)
            ->whereExists(function ($query) {
                $query->select(DB::raw(1))
                    ->from('product_categories')
                    ->join('products', 'products.category_id', '=', 'product_categories.id')
                    ->leftJoin('product_price_lists', function ($join) {
                        $join->on('product_price_lists.product_id', '=', 'products.id')
                            ->on('product_price_lists.service_center_id', '=', 'service_centers.id');
                    })
                    ->whereNull('product_price_lists.id');
            })
            ->get();

        $productCategories = DB::table('product_categories')
            ->crossJoin('service_centers')
            ->leftJoin('products', 'products.category_id', '=', 'product_categories.id')
            ->leftJoin('product_price_lists', function ($join) {
                $join->on('product_price_lists.product_id', '=', 'products.id')
                    ->on('product_price_lists.service_center_id', '=', 'service_centers.id');
            })
            ->where('service_centers.id', $storeId) // ✅ specific store
            ->whereNull('product_price_lists.id')
            ->select('product_categories.id', 'product_categories.name')
            ->orderBy('product_categories.name')
            ->distinct()
            ->get();

//        $products = DB::table('products')
//            ->join('service_centers', function ($join) use ($subscriberId) {
//                $join->on('service_centers.id', '=', 'products.store_id')
//                    ->where('service_centers.subscriber_id', '=', $subscriberId);
//            })
//            ->whereNotExists(function ($query) {
//                $query->select(DB::raw(1))
//                    ->from('product_price_lists')
//                    ->whereColumn('product_price_lists.product_id', 'products.id');
//            })
//            ->select('products.id', 'products.name', 'products.category_id as categoryId')
//            ->get();

        // All products (any store in subscriber) that have no price for the given store id.
        // store_id and store_name are always the given store (the store we're setting prices for).
        $givenStore = DB::table('service_centers')->where('id', $storeId)->first(['id', 'name']);
        $products = DB::table('products')
            ->join('product_classifications', 'product_classifications.id', '=', 'products.classification_id', 'left')
            ->join('service_centers', function ($join) use ($subscriberId) {
                $join->on('service_centers.id', '=', 'products.store_id')
                    ->where('service_centers.subscriber_id', '=', $subscriberId);
            })
            ->leftJoin('product_price_lists', function ($join) use ($storeId) {
                $join->on('product_price_lists.product_id', '=', 'products.id')
                    ->where('product_price_lists.service_center_id', '=', $storeId);
            })
            ->whereNull('product_price_lists.id')
            ->selectRaw(
                'products.id, products.name, products.category_id as categoryId, ? as store_id, ? as store_name, product_classifications.name as classification_name',
                [(int) $storeId, $givenStore->name ?? '']
            )
            ->get();


//        $productPrices = DB::table('product_price_lists')
//            ->join('service_centers', 'service_centers.id', '=', 'product_price_lists.service_center_id')
//            ->join('product_categories', 'product_categories.id', '=', 'product_price_lists.category_id')
//            ->join('products', 'products.id', '=', 'product_price_lists.product_id')
//            ->where('service_centers.subscriber_id', '=', $subscriberId)
//            ->select(
//                'products.id as product_id',
//                'products.name as product_name',
//                'products.description as product_description',
//                'product_categories.name as category_name',
//                'service_centers.name as center_name',
//                'product_price_lists.price as price',
//                'product_price_lists.id as id',
//            )
//            ->get();

        $result = ['status' => 100, 'message' => 'Pending Prices Retrieved Successfully',
            'pending_price' => [
                'service_centers' => $serviceCenters,
                'product_categories' => $productCategories,
                'products' => $products,
//                'product_prices' => $productPrices
            ]
        ];

        return $this->sendResponse($result, 'Current Stock Details Retrieved Successfully', 201);


    }

    public function pendingPriceList($storeId): JsonResponse
    {
        $subscriber = ServiceCenter::storeSubscriber($storeId);
        $subscriberId = $subscriber->id;
        $serviceCenters = DB::table('service_centers')
            ->where('service_centers.subscriber_id', '=', $subscriber->id)
            ->whereExists(function ($query) {
                $query->select(DB::raw(1))
                    ->from('product_categories')
                    ->join('products', 'products.category_id', '=', 'product_categories.id')
                    ->leftJoin('product_price_lists', function ($join) {
                        $join->on('product_price_lists.product_id', '=', 'products.id')
                            ->on('product_price_lists.service_center_id', '=', 'service_centers.id');
                    })
                    ->whereNull('product_price_lists.id');
            })
            ->get();

        $productCategories = DB::table('product_categories')
            ->crossJoin('service_centers')
            ->leftJoin('products', 'products.category_id', '=', 'product_categories.id')
            ->leftJoin('product_price_lists', function ($join) {
                $join->on('product_price_lists.product_id', '=', 'products.id')
                    ->on('product_price_lists.service_center_id', '=', 'service_centers.id');
            })
            ->where('service_centers.subscriber_id', $subscriberId)
            ->whereNull('product_price_lists.id')
            ->select('product_categories.id', 'product_categories.name')
            ->distinct()
            ->get();

//        $products = DB::table('products')
//            ->join('service_centers', function ($join) use ($subscriberId) {
//                $join->on('service_centers.id', '=', 'products.store_id')
//                    ->where('service_centers.subscriber_id', '=', $subscriberId);
//            })
//            ->whereNotExists(function ($query) {
//                $query->select(DB::raw(1))
//                    ->from('product_price_lists')
//                    ->whereColumn('product_price_lists.product_id', 'products.id');
//            })
//            ->select('products.id', 'products.name', 'products.category_id as categoryId')
//            ->get();

        $products = DB::table('products')
            ->join('service_centers', function ($join) use ($subscriberId) {
                $join->on('service_centers.id', '=', 'products.store_id')
                    ->where('service_centers.subscriber_id', '=', $subscriberId);
            })
            ->select('products.id', 'products.name', 'products.category_id as categoryId')
            ->get();

        $productPrices = DB::table('product_price_lists')
            ->join('service_centers', 'service_centers.id', '=', 'product_price_lists.service_center_id')
            ->join('product_categories', 'product_categories.id', '=', 'product_price_lists.category_id')
            ->join('products', 'products.id', '=', 'product_price_lists.product_id')
            ->where('service_centers.subscriber_id', '=', $subscriberId)
            ->select(
                'products.id as product_id',
                'products.name as product_name',
                'products.description as product_description',
                'product_categories.name as category_name',
                'service_centers.name as center_name',
                'product_price_lists.price as price',
                'product_price_lists.id as id',
            )
            ->get();

        $result = ['status' => 100, 'message' => 'Pending Prices Retrieved Successfully',
            'pending_price' => [
                'service_centers' => $serviceCenters,
                'product_categories' => $productCategories,
                'products' => $products,
                'product_prices' => $productPrices
            ]
        ];

        return $this->sendResponse($result, 'Current Stock Details Retrieved Successfully', 201);


    }

    public function pendingPriceCategories($storeId): JsonResponse
    {
        $subscriber = ServiceCenter::storeSubscriber($storeId);
        $subscriberId = $subscriber->id;

        $productCategories = DB::table('product_categories as pc')
            ->join('service_centers as sc', 'sc.id', '=', 'pc.store_id')
            ->where('sc.subscriber_id', $subscriberId)
            ->where(function ($query) use ($storeId) {
                $query->whereNotExists(function ($subQuery) use ($storeId) {
                    $subQuery->select(DB::raw(1))
                        ->from('product_price_lists as ppl')
                        ->whereColumn('ppl.category_id', 'pc.id')
                        ->where('ppl.service_center_id', $storeId);
                })
                    ->orWhereExists(function ($subQuery) use ($storeId) {
                        $subQuery->select(DB::raw(1))
                            ->from('products as p')
                            ->leftJoin('product_price_lists as ppl', function ($join) use ($storeId) {
                                $join->on('ppl.product_id', '=', 'p.id')
                                    ->where('ppl.service_center_id', $storeId);
                            })
                            ->whereColumn('p.category_id', 'pc.id')
                            ->whereNull('ppl.id');
                    });
            })
            ->select('pc.id', 'pc.name')
            ->get();

        $result = ['status' => 100, 'message' => 'Pending Prices Retrieved Successfully',
            'product_categories' => $productCategories,
        ];

        return $this->sendResponse($result, 'Current Stock Details Retrieved Successfully', 201);


    }

    public function pendingProducts($storeId, $categoryId): JsonResponse
    {

        $products = DB::table('products as p')
            ->leftJoin('product_price_lists as ppl', function ($join) use ($storeId) {
                $join->on('ppl.product_id', '=', 'p.id')
                    ->where('ppl.service_center_id', $storeId);
            })
            ->where('p.category_id', $categoryId)
            ->whereNull('ppl.id')
            ->select('p.id as id', 'p.name as name', 'p.category_id as categoryId')
            ->get();

        $result = ['status' => 100, 'message' => 'Pending Prices Retrieved Successfully',
            'products' => $products,
        ];

        return $this->sendResponse($result, 'Current Stock Details Retrieved Successfully', 201);


    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request): JsonResponse
    {


        foreach ($request->product_price_list as $list) {
            $priceList = new ProductPriceList();

            $details = [
                'category_id' => $list['categoryId'],
                'product_id' => $list['productId'],
                'service_center_id' => $list['serviceCenterId'],
                'price' => $list['price'],
                'created_by' => $request->created_by
            ];

            $priceList->fill($details);
            if ($priceList->save()) {
                $result = ['status' => 100, 'message' => 'Price List saved successfully', 'data' => []];
            } else {
                $result = ['status' => 103, 'message' => 'Price List failed', 'data' => null];
            }

        }

        return $this->sendResponse($result, 'Purchase registered successfully');

    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        //
    }

    public function updateQuantity(Request $request): JsonResponse
    {
        // Find the product in stock status by store_id and product_id
        $priceList = StockStatus::where('store_id', $request->store_id)
            ->where('product_id', $request->product_id)
            ->first();

        $productPrice = Product::where('id', $request->product_id)->first()->current_purchase_price;

//        Keep Log
        $model = new ManualStockUpdate();
        $stockSessionId = StockSession::getActiveStockSession($request->store_id);

        $details = [
            'stock_session_id' => $stockSessionId,
            'product_id' => $request->product_id,
            'store_id' => $request->store_id,
            'new_quantity' => $request->quantity,
            'previous_quantity' => $priceList->quantity,
            'created_by' => $request->updated_by,
            'reason' => $priceList->quantity > $request->quantity ? 'STOCK REDUCTION' : 'STOCK INCREASE',
            'purchase_price' => $productPrice,
        ];
        try {
            if ($priceList->quantity != $request->quantity) {
                $model->fill($details)->save();
            }
        } catch (Exception $ex) {
            return $this->sendResponse(['status' => 103, 'message' => 'Failed to update stock quantity'], $ex->getMessage(), 500);
        }

        if ($priceList) {
            $updates = [
                'quantity' => $request->quantity,
                'updated_by' => $request->updated_by
            ];

            // Update the model
            if ($priceList->update($updates)) {
                $result = ['status' => 100, 'message' => 'Price List updated successfully', 'data' => []];
            } else {
                $result = ['status' => 103, 'message' => 'Price List update failed', 'data' => null];
            }
        } else {
            // Handle case where no record was found
            $result = ['status' => 104, 'message' => 'Price List not found', 'data' => null];
        }

        return $this->sendResponse($result, 'Price List updated successfully');
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        //update product price list
        $priceList = ProductPriceList::find($id);
        $updates = [
            'price' => $request->price,
            'updated_by' => $request->updated_by
        ];

        if ($priceList->update($updates)) {
            $result = ['status' => 100, 'message' => 'Price List updated successfully', 'data' => []];
        } else {
            $result = ['status' => 103, 'message' => 'Price List update failed', 'data' => null];
        }

        return $this->sendResponse($result, 'Price List updated successfully');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        //
    }
}
