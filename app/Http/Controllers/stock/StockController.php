<?php

namespace App\Http\Controllers\stock;

use App\Http\Controllers\common\BaseController;
use App\Models\stock\CurrentStock;
use App\Models\stock\StockTransactions;
use App\Models\stock\StockVerifications;
use App\Models\stock\StockVerificationSchedules;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;

class StockController extends BaseController
{
    /**
     * Display a listing of the resource.
     *
     * @return JsonResponse
     */
    public function index(): JsonResponse
    {
        //Get all schedules per store
        $schedules = StockVerificationSchedules::all();
        if ($schedules) {
            return $this->sendResponse(['status' => 200, 'message' => 'Stock schedules retrieved successfully', 'schedules' => $schedules], 200);
        } else {
            return $this->sendResponse(['status' => 500, 'message' => 'Stock schedules retrieval failed'], 500);
        }
    }

    public function storeSchedules($id): JsonResponse
    {
        //Get all schedules per store where today is between start date and end date
        $schedules = StockVerificationSchedules::where('store_id', $id)
            ->whereDate('start_date', '<=', now())
            ->whereDate('end_date', '>=', now())
            ->get();
        if ($schedules) {
            return $this->sendResponse(['status' => 200, 'message' => 'Stock schedules retrieved successfully', 'schedules' => $schedules], 200);
        } else {
            return $this->sendResponse(['status' => 500, 'message' => 'Stock schedules retrieval failed'], 500);
        }
    }

//    Get product categories and number of products per category per store which have not been verified per verification schedule
    public function unVerifiedProductCategories($id): JsonResponse
    {
//    get store id using schedule id
        $schedule = StockVerificationSchedules::find($id)->toArray();
        $store_id = $schedule['store_id'];

        $categories = DB::table('current_stocks')
            ->join('products', 'products.id', '=', 'current_stocks.product_id')
            ->join('categories', 'products.category_id', '=', 'categories.id')
            ->select('categories.id as id', 'categories.name as category_name',DB::raw('count(products.id) as product_count'))->where('categories.store_id', $store_id)
//        where not exists in stock verification table where schedule id is equal to id
            ->whereNotExists(function ($query) use ($id) {
                $query->select(DB::raw(1))->from('stock_verifications')->whereRaw('stock_verifications.product_id = products.id')->where('stock_verifications.schedule_id', $id);
            })
            ->where('current_stocks.quantity', '>', 0)
//        group by category name
            ->groupBy('categories.name', 'categories.id')
//        order by product count in descending order, category name in ascending order
            ->orderBy('product_count', 'desc')->get();
        if ($categories) {
            $result = ['status' => 101, 'message' => 'Categories Retrieved Successfully', 'categories' => $categories];
            return $this->sendResponse($result, 'Categories Retrieved Successfully', 201);
        }
        $result = ['status' => 103, 'message' => 'Error Retrieving Categories',];
        return $this->sendResponse($result, 'Error Retrieving Categories', 201);
    }

// get unverified products per schedule id and category id
    public function unVerifiedProducts($schedule_id, $category_id): JsonResponse
    {
        //    get store id using schedule id
        $schedule = StockVerificationSchedules::find($schedule_id)->toArray();
        $store_id = $schedule['store_id'];

        $products = DB::table('current_stocks')
            ->join('products', 'products.id', '=', 'current_stocks.product_id')
            ->join('categories', 'products.category_id', '=', 'categories.id')
            ->select('products.id',DB::raw('sum(current_stocks.quantity) as quantity'), 'categories.name as category_name','products.name as name')
            ->where('categories.store_id', $store_id)
            ->where('products.category_id', $category_id)
            ->where('current_stocks.quantity', '>', 0)
//        where not exists in stock verification table where schedule id is equal to id
            ->whereNotExists(function ($query) use ($schedule_id) {
                $query->select(DB::raw(1))->from('stock_verifications')->whereRaw('stock_verifications.product_id = products.id')->where('stock_verifications.schedule_id', $schedule_id);
            })
            ->groupBy('products.name', 'categories.name')
            ->orderBy('products.name', 'asc')
            ->get();
        if ($products) {
            $result = ['status' => 101, 'message' => 'Products Retrieved Successfully', 'products' => $products];
            return $this->sendResponse($result, 'Products Retrieved Successfully', 201);
        }
        $result = ['status' => 103, 'message' => 'Error Retrieving Products',];
        return $this->sendResponse($result, 'Error Retrieving Products', 201);
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function store(Request $request): JsonResponse
    {
        $schedule = new StockVerificationSchedules();
        $endDate = null;

        if ($request->schedule_type == 'DAILY') {
//            enddate is equal to start date
            $endDate = $request->start_date;
        } elseif ($request->schedule_type == 'WEEKLY') {
//            enddate is equal to start date + 7 days
            $endDate = date('Y-m-d', strtotime($request->start_date . ' + 7 days'));
        } elseif ($request->schedule_type == 'MONTHLY') {
//            enddate is equal to start date + 30 days
            $endDate = date('Y-m-d', strtotime($request->start_date . ' + 30 days'));
        } elseif ($request->schedule_type == 'QUARTERLY') {
//            enddate is equal to start date + 90 days
            $endDate = date('Y-m-d', strtotime($request->start_date . ' + 90 days'));
        } elseif ($request->schedule_type == 'YEARLY') {
//            enddate is equal to start date + 365 days
            $endDate = date('Y-m-d', strtotime($request->start_date . ' + 365 days'));
        }

        $details = ['store_id' => $request->store_id, 'schedule_type' => $request->schedule_type, 'start_date' => $request->start_date, 'end_date' => $endDate, 'created_by' => $request->created_by, 'updated_by' => $request->created_by];

        if ($schedule->create($details)) {
            $result = ['status' => 100, 'message' => 'Stock schedule created successfully'];
            return $this->sendResponse($result, 'Stock schedule created successfully', 201);
        } else {
            $result = ['status' => 103, 'message' => 'Stock schedule creation failed'];
            return $this->sendResponse($result, 'Stock schedule creation failed', 201);
        }
    }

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
     * @return Response
     */
    public function show($id)
    {
        //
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
     * Update the specified resource in storage.
     *
     * @param Request $request
     * @param int $id
     * @return JsonResponse
     */
    public function update(Request $request, $id): JsonResponse
    {
        //Update Stock Schedule
        $schedule = StockVerificationSchedules::find($id);
        $endDate = null;

        if ($request->schedule_type == 'DAILY') {
//            enddate is equal to start date
            $endDate = $request->start_date;
        } elseif ($request->schedule_type == 'WEEKLY') {
//            enddate is equal to start date + 7 days
            $endDate = date('Y-m-d', strtotime($request->start_date . ' + 7 days'));
        } elseif ($request->schedule_type == 'MONTHLY') {
//            enddate is equal to start date + 30 days
            $endDate = date('Y-m-d', strtotime($request->start_date . ' + 30 days'));
        } elseif ($request->schedule_type == 'QUARTERLY') {
//            enddate is equal to start date + 90 days
            $endDate = date('Y-m-d', strtotime($request->start_date . ' + 90 days'));
        } elseif ($request->schedule_type == 'YEARLY') {
//            enddate is equal to start date + 365 days
            $endDate = date('Y-m-d', strtotime($request->start_date . ' + 365 days'));
        }

        $details = ['store_id' => $request->store_id, 'schedule_type' => $request->schedule_type, 'start_date' => $request->start_date, 'end_date' => $endDate, 'updated_by' => $request->updated_by];

        if ($schedule->update($details)) {
            $result = ['status' => 100, 'message' => 'Stock schedule updated successfully'];
            return $this->sendResponse($result, 'Stock schedule updated successfully', 201);
        } else {
            $result = ['status' => 103, 'message' => 'Stock schedule update failed'];
            return $this->sendResponse($result, 'Stock schedule update failed', 201);
        }
    }

//    create Stock Schedule per store

    /**
     * Remove the specified resource from storage.
     *
     * @param int $id
     * @return Response
     */
    public function destroy($id)
    {
        //
    }

//    save stock verification using StockVerifications model
    public function saveStockVerification(Request $request): JsonResponse
    {
//        store_id: formData.store_id,
//            product_id: formData.product_id,
//            schedule_id: formData.schedule_id,
//            quantity: formData.quantity,
//            system_quantity: formData.system_quantity,
//            difference: formData.difference,
//            details: formData.details,
//            reason: formData.reason,

//        begin transaction
        DB::beginTransaction();

        $rows = $request->payload;

        foreach ($rows as $detail) {
            $stockVerification = new StockVerifications();
            $details = ['store_id' => $detail['store_id'], 'product_id' => $detail['product_id'], 'schedule_id' => $detail['schedule_id'], 'quantity' => $detail['quantity'], 'system_quantity' => $detail['system_quantity'], 'difference' => $detail['difference'], 'status' => 'PENDING', 'details' => $detail['details'], 'reason' => $detail['reason'], 'created_by' => $request->created_by,'batch_id'=>$detail['batch_id']];

            if (!$stockVerification->create($details)) {
                DB::rollBack();
                $result = ['status' => 103, 'message' => 'Stock verification save failed'];
                return $this->sendResponse($result, 'Stock verification save failed', 201);
            }
        }
//        commit transaction
        DB::commit();
        $result = ['status' => 100, 'message' => 'Stock verification saved successfully'];
        return $this->sendResponse($result, 'Stock verification saved successfully', 201);

    }

//    verified products per schedule id
    public function stockVerificationDetails($schedule_id): JsonResponse
    {
        $products = DB::table('stock_verifications')
//            join products table
            ->join('products', 'stock_verifications.product_id', '=', 'products.id')
//            join categories table
            ->join('categories', 'products.category_id', '=', 'categories.id')
//            join stock verification schedules table
            ->join('stock_verification_schedules', 'stock_verifications.schedule_id', '=', 'stock_verification_schedules.id')
//            join users table
            ->join('users', 'stock_verifications.created_by', '=', 'users.id')
//            select product id, product name, quantity, system quantity, difference, status, details, reason, created by, updated by, schedule id, schedule type, start date, end date,concat(first name, last name) as created by
            ->select('products.id as product_id', 'categories.name as category_name','products.name as product_name', 'stock_verifications.quantity as quantity', 'stock_verifications.system_quantity as system_quantity', 'stock_verifications.difference as difference', 'stock_verifications.status as status', 'stock_verifications.details as details', 'stock_verifications.reason as reason', 'stock_verifications.created_by as created_by', 'stock_verifications.updated_by as updated_by', 'stock_verifications.schedule_id as schedule_id', 'stock_verification_schedules.schedule_type as schedule_type', DB::raw('DATE_FORMAT(stock_verification_schedules.start_date, "%d/%m/%Y") as start_date'), DB::raw('DATE_FORMAT(stock_verification_schedules.end_date, "%d/%m/%Y") as end_date'), DB::raw('concat(users.first_name, " ", users.last_name) as created_by'),DB::raw('DATE_FORMAT(stock_verification_schedules.created_at, "%d/%m/%Y") as created_at'))
//            where schedule id is equal to schedule id
            ->where('stock_verifications.schedule_id', $schedule_id)
//            order by product name in ascending order
            ->orderBy('products.name', 'asc')
            ->get();
        if ($products) {
            $result = ['status' => 101, 'message' => 'Products Retrieved Successfully', 'products' => $products];
            return $this->sendResponse($result, 'Products Retrieved Successfully', 201);
        }
        $result = ['status' => 103, 'message' => 'Error Retrieving Products',];
        return $this->sendResponse($result, 'Error Retrieving Products', 201);
    }

    public function stockVerificationApproval($storeId): JsonResponse
    {
        $products = DB::table('stock_verifications')
//            join products table
            ->join('products', 'stock_verifications.product_id', '=', 'products.id')
//            join categories table
            ->join('categories', 'products.category_id', '=', 'categories.id')
//            join stock verification schedules table
            ->join('stock_verification_schedules', 'stock_verifications.schedule_id', '=', 'stock_verification_schedules.id')
//            join users table
            ->join('users', 'stock_verifications.created_by', '=', 'users.id')
//            select product id, product name, sum(quantity), sum(system quantity), difference, status, details, reason, created by, updated by, schedule id, schedule type, start date, end date,concat(first name, last name) as created by
            ->select('stock_verifications.id','products.id as product_id','stock_verifications.batch_id', 'categories.name as category_name','products.name as product_name', DB::raw('sum(stock_verifications.quantity) as quantity'), DB::raw('sum(stock_verifications.system_quantity) as system_quantity'), DB::raw('sum(stock_verifications.difference) as difference'), 'stock_verifications.status as status', 'stock_verifications.details as details', 'stock_verifications.reason as reason', 'stock_verifications.created_by as created_by', 'stock_verifications.updated_by as updated_by', 'stock_verifications.schedule_id as schedule_id', 'stock_verification_schedules.schedule_type as schedule_type', DB::raw('DATE_FORMAT(stock_verification_schedules.start_date, "%d/%m/%Y") as start_date'), DB::raw('DATE_FORMAT(stock_verification_schedules.end_date, "%d/%m/%Y") as end_date'), DB::raw('concat(users.first_name, " ", users.last_name) as created_by'),DB::raw('DATE_FORMAT(stock_verification_schedules.created_at, "%d/%m/%Y") as created_at'))
//            where schedule id is equal to schedule id
            ->where('stock_verifications.store_id', $storeId)
            ->where('stock_verifications.status', 'PENDING')
//            group by product id, product name, difference, status, details, reason, created by, updated by, schedule id, schedule type, start date, end date,concat(first name, last name)
            ->groupBy('products.id', 'products.name','stock_verifications.batch_id', 'stock_verifications.status', 'stock_verifications.created_by', 'stock_verifications.updated_by', 'stock_verifications.schedule_id', 'users.first_name', 'users.last_name')
//            order by product name in ascending order
            ->orderBy('products.name', 'asc')
            ->get();
        if ($products) {
            $result = ['status' => 101, 'message' => 'Products Retrieved Successfully', 'products' => $products];
            return $this->sendResponse($result, 'Products Retrieved Successfully', 201);
        }
        $result = ['status' => 103, 'message' => 'Error Retrieving Products',];
        return $this->sendResponse($result, 'Error Retrieving Products', 201);
    }

//    summary of verified products per schedule id

    public function stockVerificationSummary($schedule_id): JsonResponse
    {
        $products = DB::table('stock_verifications')
//            join products table
            ->join('products', 'stock_verifications.product_id', '=', 'products.id')
//            join categories table
            ->join('categories', 'products.category_id', '=', 'categories.id')
//            join stock verification schedules table
            ->join('stock_verification_schedules', 'stock_verifications.schedule_id', '=', 'stock_verification_schedules.id')
//            select schedule id, concat(schedule type, start date, end date) as schedule_type, sum of products, sum of system quantity, sum of difference
            ->select('stock_verification_schedules.id as schedule_id','stock_verifications.batch_id as batch_id',DB::raw('DATE_FORMAT(stock_verification_schedules.start_date, "%d/%m/%Y") as start_date'),DB::raw('DATE_FORMAT(stock_verification_schedules.end_date, "%d/%m/%Y") as end_date'), 'stock_verification_schedules.schedule_type as schedule_type', DB::raw('sum(stock_verifications.quantity) as quantity'), DB::raw('sum(stock_verifications.system_quantity) as system_quantity'), DB::raw('sum(stock_verifications.difference) as difference'))
//            group by schedule id, schedule type, start date, end date
            ->groupBy('stock_verification_schedules.id', 'stock_verification_schedules.schedule_type', 'stock_verification_schedules.start_date', 'stock_verification_schedules.end_date')->where('stock_verifications.schedule_id', $schedule_id)->get();
        if ($products) {
            $result = ['status' => 101, 'message' => 'Products Retrieved Successfully', 'products' => $products];
            return $this->sendResponse($result, 'Products Retrieved Successfully', 201);
        }
        $result = ['status' => 103, 'message' => 'Error Retrieving Products',];
        return $this->sendResponse($result, 'Error Retrieving Products', 201);
    }

//    get product batches from current stock per product id

    public function getProductBatches($id): JsonResponse
    {
        $batches = DB::table('current_stocks')
            ->where('current_stocks.product_id', $id)
//            join table
            ->join('products', 'current_stocks.product_id', '=', 'products.id')
//            select current_stocks.*, product name
            ->select('current_stocks.*', 'products.name as product_name')
//            where quantity is greater than 0
            ->where('current_stocks.quantity', '>', 0)
            ->orderBy('current_stocks.batch_id')
            ->get();
        if ($batches) {
            $result = ['status' => 101, 'message' => 'Batches Retrieved Successfully', 'batches' => $batches];
            return $this->sendResponse($result, 'Batches Retrieved Successfully', 201);
        }
        $result = ['status' => 103, 'message' => 'Error Retrieving Batches',];
        return $this->sendResponse($result, 'Error Retrieving Batches', 201);
    }

//    approve stock verification

        public function approveStockVerification(Request $request): JsonResponse
        {

            $referenceId = $request->reference_id;

//            update all records in stock verification table where product id is equal to product id
            $stockVerification = StockVerifications::find($referenceId)->toArray();

            $model = StockVerifications::where('id',$referenceId);
            if (!$model) {
                $result = ['status' => 103, 'message' => 'Stock verification approval failed'];
                return $this->sendResponse($result, 'Stock verification approval failed', 201);
            }else{
                if ($model->update(['status' => 'APPROVED', 'updated_by' => $request->approved_by])){

//                    update quantity in current stock table using batch_id and product_id
                    $currentStock = CurrentStock::where('batch_id', $stockVerification['batch_id'])
                        ->where('product_id', $stockVerification['product_id'])
                        ->update(['quantity' => $stockVerification['quantity'],'status' => $stockVerification['quantity'] > 0 ? 'ACTIVE' : 'INACTIVE']);
                    $result = ['status' => 100, 'message' => 'Stock verification approved successfully'];
                    return $this->sendResponse($result, 'Stock verification approved successfully', 201);

                }
            }

            $result = ['status' => 103, 'message' => 'Stock verification approval failed'];
            return $this->sendResponse($result, 'Stock verification approval failed', 100);

        }


}
