<?php

namespace App\Http\Controllers\report;

use App\Http\Controllers\common\BaseController;
use App\Models\reports\ReportCategories;
use App\Models\services\ServiceCenter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ReportCategoriesController extends BaseController
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        //
    }

    public function subscriberReportTypes($storeId): JsonResponse
    {
        //Get Subscriber id using store id
        $subscriber = DB::table('service_centers')->where('id', $storeId)->first();

        //Get report categories using join service center and report categories using store id and subscriber id

        $reportCategories = ServiceCenter::join('report_categories', 'service_centers.id', '=', 'report_categories.store_id')
            ->where('service_centers.subscriber_id', $subscriber->subscriber_id)
            ->select('report_categories.id', 'report_categories.name', 'report_categories.description', 'report_categories.type')
            ->get();

        return $this->sendResponse($reportCategories, 'Report categories retrieved successfully', '100');

    }

    public function managementReports(Request $request): JsonResponse
    {
        //Get Subscriber id using store id

        $id= $request->id;

        if ($id == 1) {
            $reports = $this->getSalesSummary($request);
            $title = $reports['title'];
            $reports = $reports['reports'];
        } else if ($id == 2) {
            $reports = $this->getRequisitionSummary($request);
            $title = $reports['title'];
            $reports = $reports['reports'];
        }else if ($id == 3) {
            $reports = $this->getRequisitionsVsSales($request);
            $title = $reports['title'];
            $reports = $reports['reports'];
        }else if ($id == 4) {
            $reports = $this->getUnpaidSales($request);
            $title = $reports['title'];
            $reports = $reports['reports'];
        }else if ($id == 5) {
            $reports = $this->getManualStockUpdates($request);
            $title = $reports['title'];
            $reports = $reports['reports'];
        }else if ($id == 6) {
            $reports = $this->getStockSessionPaymentMethods($request);
            $title = $reports['title'];
            $reports = $reports['reports'];
        }else if ($id == 7) {
            $reports = $this->getIncompleteOrders($request);
            $title = $reports['title'];
            $reports = $reports['reports'];
        }else if ($id == 8) {
            $reports = $this->getProductPurchases($request);
            $title = $reports['title'];
            $reports = $reports['reports'];
        }else if ($id == 9) {
            $reports = $this->getExpenses($request);
            $title = $reports['title'];
            $reports = $reports['reports'];
        }else{
            $reports = [];
            $title = '';
        }

        return $this->sendResponse(['status' => 101, 'message' => 'Success', 'report' => $reports, 'title' => $title], 'Report categories retrieved successfully', '100');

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
        //create a new report category using report category model

        $model = new ReportCategories();
        $details = [
            'name' => $request->name,
            'description' => $request->description,
            'type' => $request->type,
        ];
        if ($model->fill($details)->save()) {
            return $this->sendResponse(['status' => 101, 'message' => 'Report Category Added'], 'Report category created successfully', '100');
        }
        return $this->sendResponse(['status' => 103, 'message' => 'Report category failed'], 'Report category failed', '100');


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

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        //
    }

    protected function getSalesSummary($request): array
    {
        $storeId = $request->storeId;
        $fromDate = $request->fromDate;
        $toDate = $request->toDate;
        $myStore = $request->myStore;

        $subscriber = null;
        if ($request->storeId == null || $request->storeId == '') {
            $subscriber = DB::table('service_centers')->where('id', '=', $myStore)->first();

            $reports = DB::table('vw_sales_summary')
                ->selectRaw('
                product_name,
                category_name,
                SUM(total_amount) as total_amount,
                SUM(total_quantity) as total_quantity
                ')
                ->where('subscriber_id', $subscriber->subscriber_id)
                ->whereExists(function ($query) use ($fromDate, $toDate) {
                    $query->select(DB::raw(1))
                        ->from('stock_sessions as ss')
                        ->whereColumn('ss.id', 'vw_sales_summary.stock_session_id')
                        ->whereBetween(DB::raw('DATE(ss.stock_date)'), [$fromDate, $toDate]);
                })
//                ->where('created_at', '>=', $fromDate)
//                ->where('created_at', '<=', $toDate)
                ->groupBy('product_name', 'category_name')
                ->get();
            $title = 'Sales Summary Report between ' . $fromDate . ' and ' . $toDate;

        } else {
            $subscriber = DB::table('service_centers')->where('id', '=', $storeId)->first();

            $reports = DB::table('vw_sales_summary')
                ->selectRaw('
                product_name,
                category_name,
                SUM(total_amount) as total_amount,
                SUM(total_quantity) as total_quantity
                ')
                ->where('store_id', $request->storeId)
                ->whereExists(function ($query) use ($fromDate, $toDate) {
                    $query->select(DB::raw(1))
                        ->from('stock_sessions as ss')
                        ->whereColumn('ss.id', 'vw_sales_summary.stock_session_id')
                        ->whereBetween(DB::raw('DATE(ss.stock_date)'), [$fromDate, $toDate]);
                })
//                ->where('created_at', '>=', $fromDate)
//                ->where('created_at', '<=', $toDate)
                ->groupBy('product_name', 'category_name')
                ->get();

            $title = 'Sales Summary Report between ' . $fromDate . ' and ' . $toDate . ' for ' . $subscriber->name . ' Store';

        }

        return ['reports' => $reports, 'title' => $title];
    }

    protected function getRequisitionSummary($request): array
    {
        $storeId = $request->storeId;
        $fromDate = $request->fromDate;
        $toDate = $request->toDate;
        $myStore = $request->myStore;

        $subscriber = null;
        if ($request->storeId == null || $request->storeId == '') {
            $subscriber = DB::table('service_centers')->where('id', '=', $myStore)->first();

            $reports = DB::table('vw_stock_requisitions')
                ->select(
                    DB::raw('DATE(created_at) as created_at'),  // Select date portion of created_at
                    DB::raw('GROUP_CONCAT(reference_no SEPARATOR ", ") as reference_no'),  // Concatenate reference numbers
                    'from_store_name',
                    DB::raw('SUM(amount) as amount')  // Sum the amount column
                )
                ->where('subscriber_id', $subscriber->subscriber_id)
                ->whereExists(function ($query) use ($fromDate, $toDate) {
                    $query->select(DB::raw(1))
                        ->from('stock_sessions as ss')
                        ->whereColumn('ss.id', 'vw_stock_requisitions.stock_session_id')
                        ->whereBetween(DB::raw('DATE(ss.stock_date)'), [$fromDate, $toDate]);
                })
                ->where('status', '=', 'PROCESSED')
//                ->where('created_at', '>=', $fromDate)
//                ->where('created_at', '<=', $toDate)
                ->groupBy(DB::raw('DATE(created_at)'), 'from_store_name')  // Group by date and from_store_name
                ->orderBy('created_at', 'desc')
                ->get();

            $title = 'Requisition Summary Report between ' . $fromDate . ' and ' . $toDate;

        } else {
            $subscriber = DB::table('service_centers')->where('id', '=', $storeId)->first();

            $reports = DB::table('vw_stock_requisitions')
                ->select(
                    DB::raw('DATE(created_at) as created_at'),  // Select date portion of created_at
                    DB::raw('GROUP_CONCAT(reference_no SEPARATOR ", ") as reference_no'),  // Concatenate reference numbers
                    'from_store_name',
                    DB::raw('SUM(amount) as amount')  // Sum the amount column
                )
                ->where('from_store_id', $request->storeId)
                ->whereExists(function ($query) use ($fromDate, $toDate) {
                    $query->select(DB::raw(1))
                        ->from('stock_sessions as ss')
                        ->whereColumn('ss.id', 'vw_stock_requisitions.stock_session_id')
                        ->whereBetween(DB::raw('DATE(ss.stock_date)'), [$fromDate, $toDate]);
                })
                ->where('status', '=', 'PROCESSED')
//                ->where('created_at', '>=', $fromDate)
//                ->where('created_at', '<=', $toDate)
                ->groupBy(DB::raw('DATE(created_at)'), 'from_store_name')  // Group by date and from_store_name
                ->orderBy('created_at', 'desc')
                ->get();


            $title = 'Requisition Summary Report between ' . $fromDate . ' and ' . $toDate . ' for ' . $subscriber->name . ' Store';

        }

        return ['reports' => $reports, 'title' => $title];
    }

    protected function getRequisitionsVsSales($request): array
    {
        $storeId = $request->storeId;
        $fromDate = $request->fromDate;
        $toDate = $request->toDate;
        $myStore = $request->myStore;

        if ($request->storeId == null || $request->storeId == '') {
            $storeId = $myStore;
        }

        // Get subscriber details for filtering
        $subscriber = DB::table('service_centers')->where('id', '=', $storeId)->first();

        // Fetch requisitions vs sales comparison
        $comparison = DB::table('vw_sales_vs_requisitions')
//            ->whereBetween('created_at', [$fromDate, $toDate])
            ->where('status', '=','PROCESSED')
            ->whereExists(function ($query) use ($fromDate, $toDate) {
                $query->select(DB::raw(1))
                    ->from('stock_sessions as ss')
                    ->whereColumn('ss.id', 'vw_sales_vs_requisitions.stock_session_id')
                    ->whereBetween(DB::raw('DATE(ss.stock_date)'), [$fromDate, $toDate]);
            })
            ->select('from_store_name as store_name',
                DB::raw('SUM(total_requisitions) AS total_requisitions'),
                DB::raw('SUM(total_sales) AS total_sales'))
            ->groupBy('from_store_name')
            ->get();

        // Prepare the report title
        $title = 'Requisitions vs Sales Report between ' . $fromDate . ' and ' . $toDate;

        return ['reports' => $comparison, 'title' => $title];
    }

    protected function getUnpaidSales($request): array
    {
        $storeId = $request->storeId;
        $fromDate = $request->fromDate;
        $toDate = $request->toDate;
        $myStore = $request->myStore;

        $subscriber = null;
        if ($request->storeId == null || $request->storeId == '') {
            $subscriber = DB::table('service_centers')->where('id', '=', $myStore)->first();

            $reports = DB::table('vw_unpaid_sales')
                ->where('subscriber_id', $subscriber->subscriber_id)
                ->select('store_name',
                    DB::raw('SUM(total_amount) AS pending_amount'),
                    DB::raw('SUM(sales_amount) AS sales_amount'),
                    DB::raw('SUM(paid_amount) AS paid_amount'))
                ->where('invoice_date', '>=', $fromDate)
                ->where('invoice_date', '<=', $toDate)
                ->groupBy('store_name')
                ->get();

            $title = 'Unpaid Sales Report between ' . $fromDate . ' and ' . $toDate;

        } else {
            $subscriber = DB::table('service_centers')->where('id', '=', $storeId)->first();

            $reports = DB::table('vw_unpaid_sales')
                ->where('store_id', $request->storeId)
                ->select('store_name','customer_name','company_name','invoice_number', 'invoice_date', 'order_description', 'total_amount as pending_amount', 'sales_amount', 'paid_amount',)
                ->where('invoice_date', '>=', $fromDate)
                ->where('invoice_date', '<=', $toDate)
                ->get();

            $title = 'Unpaid Sales Report between ' . $fromDate . ' and ' . $toDate . ' for ' . $subscriber->name . ' Store';
        }

        return ['reports' => $reports, 'title' => $title];
    }
    protected function getManualStockUpdates($request): array
    {
        $storeId = $request->storeId;
        $fromDate = $request->fromDate;
        $toDate = $request->toDate;
        $myStore = $request->myStore;

        $subscriber = null;
        if ($request->storeId == null || $request->storeId == '') {
            $subscriber = DB::table('service_centers')->where('id', '=', $myStore)->first();

            $reports = DB::table('vw_manual_stock_updates')
                ->where('subscriber_id', $subscriber->subscriber_id)
                ->select('store_name',
                    'product_name',
                    'category_name',
                    'previous_quantity',
                    'new_quantity',
                    'quantity_difference',
                    'created_at',
                    'category',
                    'created_by'
                    )
                ->whereBetween('created_at', [$fromDate,$toDate])
                ->orderBy('store_name') // Order by store_name
                ->orderBy('product_name') // Then by product_name
                ->get();

            $title = 'Manual Stock Taking Report between ' . $fromDate . ' and ' . $toDate;

        } else {
            $subscriber = DB::table('service_centers')->where('id', '=', $storeId)->first();

            $reports = DB::table('vw_manual_stock_updates')
                ->where('store_id', $request->storeId)
                ->select('store_name',
                    'product_name',
                    'category_name',
                    'previous_quantity',
                    'new_quantity',
                    'quantity_difference',
                    'created_at',
                    'category',
                    'created_by'
                )
                ->whereBetween('created_at', [$fromDate,$toDate])
                ->orderBy('store_name') // Order by store_name
                ->orderBy('product_name') // Then by product_name
                ->get();

            $title = 'Manual Stock Taking Report between ' . $fromDate . ' and ' . $toDate . ' for ' . $subscriber->name . ' Store';
        }

        return ['reports' => $reports, 'title' => $title];
    }
    protected function getStockSessionPaymentMethods($request): array
    {
        $storeId = $request->storeId;
        $fromDate = $request->fromDate;
        $toDate = $request->toDate;
        $myStore = $request->myStore;

        $subscriber = null;
        if ($request->storeId == null || $request->storeId == '') {
            $subscriber = DB::table('service_centers')->where('id', '=', $myStore)->first();

            $reports = DB::table('vw_stock_session_payment_summary')
                ->where('subscriber_id', $subscriber->subscriber_id)
                ->select('store_name',
                    'store_id',
                    DB::raw('SUM(credit) as credit'),
                    DB::raw('SUM(cash) as cash'),
                    DB::raw('SUM(mpesa) as mpesa'),
                    DB::raw('SUM(tigopesa) as tigopesa'),
                    DB::raw('SUM(nmb) as nmb'),
                    DB::raw('SUM(crdb) as crdb')
                    )
                ->whereBetween('stock_date', [$fromDate,$toDate])
                ->groupBy('store_id')
                ->orderBy('store_name') // Order by store_name
                ->get();

            $title = 'Session Payment Summary Report between ' . $fromDate . ' and ' . $toDate;

        } else {
            $subscriber = DB::table('service_centers')->where('id', '=', $storeId)->first();

            $reports = DB::table('vw_stock_session_payment_summary')
                ->where('store_id', $request->storeId)
                ->select('store_name',
                    'store_id',
                    DB::raw('SUM(credit) as credit'),
                    DB::raw('SUM(cash) as cash'),
                    DB::raw('SUM(mpesa) as mpesa'),
                    DB::raw('SUM(tigopesa) as tigopesa'),
                    DB::raw('SUM(nmb) as nmb'),
                    DB::raw('SUM(crdb) as crdb')
                )
                ->whereBetween('stock_date', [$fromDate,$toDate])
                ->groupBy( 'store_id')
                ->get();

            $title = 'Stock Session Payment Summary Report between ' . $fromDate . ' and ' . $toDate . ' for ' . $subscriber->name . ' Store';
        }

        return ['reports' => $reports, 'title' => $title];
    }

    protected function getIncompleteOrders($request): array
    {
        $storeId = $request->storeId;
        $fromDate = $request->fromDate;
        $toDate = $request->toDate;
        $myStore = $request->myStore;

        $subscriber = null;
        if ($request->storeId == null || $request->storeId == '') {
            $subscriber = DB::table('service_centers')->where('id', '=', $myStore)->first();
    
            // ss.id as session_id,
            // ss.stock_date,
            // o.total_amount as amount,
            // o.status,
            // o.id as order_id,
            // ss.store_id,
            // sc.name as store_name,
            // concat(u.first_name, ' ', u.last_name) as customer_name,
            // group_concat(p.name separator ', ') as order_details
        $reports = DB::table('vw_incomplete_orders')
            ->where('subscriber_id', $subscriber->subscriber_id)
            ->select('store_name',
                'order_id',
                'order_date',
                'amount',
                'status',
                'user_name',
                'order_details'
            )
            ->whereBetween('stock_date', [$fromDate,$toDate])
            ->orderBy('status', 'desc')
            ->get();

            $title = 'Incomplete Orders Report between ' . $fromDate . ' and ' . $toDate;

        } else {
            $subscriber = DB::table('service_centers')->where('id', '=', $storeId)->first();

            $reports = DB::table('vw_incomplete_orders')
                ->where('store_id', $request->storeId)
                ->select('store_name',
                    'order_id',
                    'order_date',
                    'amount',
                    'status',
                    'user_name',
                    'order_details'
                )
                ->whereBetween('stock_date', [$fromDate,$toDate])
                ->orderBy('status', 'desc')
                ->get();

            $title = 'Incomplete Orders Report between ' . $fromDate . ' and ' . $toDate . ' for ' . $subscriber->name . ' Store';
        }

        return ['reports' => $reports, 'title' => $title];
    }
    protected function getProductPurchases($request): array
    {
        $storeId = $request->storeId;
        $fromDate = $request->fromDate;
        $toDate = $request->toDate;
        $myStore = $request->myStore;

        $subscriber = null;
        if ($request->storeId == null || $request->storeId == '') {
            $subscriber = DB::table('service_centers')->where('id', '=', $myStore)->first();

            // id
            // reference_no
            // purchase_date
            // amount
            // description
            // product_name
            // category_name
            // quantity
            // price
            // username
            // store_id
            // store_name
            // subscriber_id
            // subscriber_id
        $reports = DB::table('vw_product_purchases_summary')
            ->where('subscriber_id', $subscriber->subscriber_id)
            ->select('store_name',
                'reference_no',
                'purchase_date',
                'amount',
                'description',
                'product_name',
                'category_name',
                'quantity',
                'price',
                'username',
            
                )
            ->whereBetween('purchase_date', [$fromDate,$toDate])
            ->orderBy('purchase_date', 'desc')
            ->get();

            $title = 'Product Purchases Report between ' . $fromDate . ' and ' . $toDate;

        } else {
            $subscriber = DB::table('service_centers')->where('id', '=', $storeId)->first();

            $reports = DB::table('vw_product_purchases_summary')
                ->where('store_id', $request->storeId)
                ->select('store_name',
                    'reference_no',
                    'purchase_date',
                    'amount',
                    'description',
                    'product_name',
                    'category_name',
                    'quantity',
                    'price',
                    'username',
                    
                )
                ->whereBetween('purchase_date', [$fromDate,$toDate])
                ->orderBy('purchase_date', 'desc')
                ->get();

            $title = 'Product Purchases Report between ' . $fromDate . ' and ' . $toDate . ' for ' . $subscriber->name . ' Store';
        }

        return ['reports' => $reports, 'title' => $title];
    }
    protected function getExpenses($request): array
    {
        $storeId = $request->storeId;
        $fromDate = $request->fromDate;
        $toDate = $request->toDate;
        $myStore = $request->myStore;

        // ut.name as category_name,
        // v.name  as vendor_name,
        // u.status,
        // u.amount,
        // u.description,
        // u.stock_session_id,
        // u.from_date,
        // u.to_date,
        // ss.stock_date,
        // ss.store_id,
        // sc.subscriber_id

        $subscriber = null;
        if ($request->storeId == null || $request->storeId == '') {
            $subscriber = DB::table('service_centers')->where('id', '=', $myStore)->first();

            $reports = DB::table('vw_expenses')
                ->where('subscriber_id', $subscriber->subscriber_id)
                ->select('store_name',
                    'category_name',
                    'vendor_name',
                    'status',
                    'amount',
                    'description',
                    'stock_session_id',
                    'from_date',
                    'to_date',
                    'stock_date')
                    ->whereBetween(DB::raw('COALESCE(from_date, DATE(created_at))'), [$fromDate, $toDate])
                    ->orderBy('stock_date', 'desc')
                ->get();

            $title = 'Expenses Report between ' . $fromDate . ' and ' . $toDate;

        } else {
            $subscriber = DB::table('service_centers')->where('id', '=', $storeId)->first();

            $reports = DB::table('vw_expenses')
                ->where('store_id', $request->storeId)
                ->select('store_name',
                    'category_name',
                    'vendor_name',
                    'status',
                    'amount',
                    'description',
                    'stock_session_id',
                    'from_date',
                    'to_date',
                    'stock_date')
                    ->whereBetween(DB::raw('COALESCE(from_date, DATE(created_at))'), [$fromDate, $toDate])
                    ->orderBy('stock_date', 'desc')
                ->get();

            $title = 'Expenses Report between ' . $fromDate . ' and ' . $toDate . ' for ' . $subscriber->name . ' Store';
        }
        return ['reports' => $reports, 'title' => $title];
    }
}
