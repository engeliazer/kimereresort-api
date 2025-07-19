<?php

namespace App\Http\Controllers\dashboard;

use App\Http\Controllers\common\BaseController;
use App\Models\dashboard\BiSummaries;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class DashboardController extends BaseController
{
    /**
     * Display a listing of the resource.
     *
     * @return JsonResponse
     */
    public function index(): JsonResponse
    {
        //List of all the dashboard summaries from bi summaries
        $summaries = BiSummaries::all();

        //return the response

        $result = ['status' => 100, 'message' => 'Dashboard Summaries Retrieved Successfully', 'summary' => $summaries];
        return $this->sendResponse($result, 'Dashboard Summaries Retrieved Successfully', 100);


    }

//    Get dashboard summary details for total sales using vw_sales_by_category, vw_purchase_vs_sales

    public function totalSales(Request $request): JsonResponse
    {
        $from_date = '';
        $to_date = '';
        $storeId = $request->store_id;
        if ($request->period == 'custom-dates') {
            $from_date = $request->from_date;
            $to_date = $request->to_date;
        } else if ($request->period == 'today') {
            $from_date = date('Y-m-d');
            $to_date = date('Y-m-d');
        } else if ($request->period == 'yesterday') {
            $from_date = date('Y-m-d', strtotime('yesterday'));
            $to_date = date('Y-m-d', strtotime('yesterday'));
        } else if ($request->period == 'this-week') {
            $from_date = date('Y-m-d', strtotime('monday this week'));
            $to_date = date('Y-m-d', strtotime('sunday this week'));
        } else if ($request->period == 'last-week') {
            $from_date = date('Y-m-d', strtotime('monday last week'));
            $to_date = date('Y-m-d', strtotime('sunday last week'));
        } else if ($request->period == 'this-month') {
            $from_date = date('Y-m-01');
            $to_date = date('Y-m-t');
        } else if ($request->period == 'last-month') {
            $from_date = date('Y-m-01', strtotime('last month'));
            $to_date = date('Y-m-t', strtotime('last month'));
        } else if ($request->period == 'this-year') {
            $from_date = date('Y-01-01');
            $to_date = date('Y-12-31');
        } else if ($request->period == 'last-year') {
            $from_date = date('Y-01-01', strtotime('last year'));
            $to_date = date('Y-12-31', strtotime('last year'));
        }

//        query sales data from table vw_sales_by_category
        // Query sales data from table vw_sales_by_category
        $sales = $this->getTotalSales($from_date, $to_date, $storeId);

// Query purchase data from table vw_purchase_vs_sales
        $purchases = $this->getTotalPurchases($from_date, $to_date, $storeId);


        $profit = BiSummaries::getTotalProfit($from_date, $to_date, $storeId);
        $expenses = BiSummaries::getTotalExpenses($from_date, $to_date, $storeId);

//        get sum of amounts for the expenses
        $expensesSum = $expenses->sum('amount');

        $expenseSummary = ['expense' => $expensesSum, 'profit' => $profit, 'net_profit' => $profit - $expensesSum];

// Add profit to the expenses

        $expenses->push(['category' => 'Profit', 'amount' => $profit - $expensesSum]);

        $dates = ['from_date' => $from_date, 'to_date' => $to_date];
        $expenseData = $expenses;
        $topSellingProducts = $this->getTopSellingProducts($from_date, $to_date, $storeId);
        $topProfitMakingProducts = $this->getTopProfitMakingProducts($from_date, $to_date, $storeId);
        $leastSellingProducts = $this->getLeastSellingProducts($from_date, $to_date, $storeId);

        $result = ['status' => 100, 'message' => 'Dashboard Summaries Retrieved Successfully', 'sales' => $sales, 'purchases' => $purchases, 'expenses' => $expenseData, 'dates' => $dates, 'expense_summary' => $expenseSummary, 'top_selling_products' => $topSellingProducts, 'top_profit_making_products' => $topProfitMakingProducts, 'least_selling_products' => $leastSellingProducts];

        return $this->sendResponse($result, 'Dashboard Summaries Retrieved Successfully', 100);

    }

    protected function getTotalSales($from_date, $to_date, $storeId): Collection
    {
        $subscriber = DB::table('service_centers')->where('id', '=', $storeId)->first();
        $sales = DB::table('vw_sales_by_category')
            ->join('stock_sessions as ss', 'ss.id', '=', 'vw_sales_by_category.stock_session_id') // Joining with stock_sessions table
            ->where('subscriber_id', $subscriber->subscriber_id)
            ->whereBetween(DB::raw('DATE(ss.stock_date)'), [$from_date, $to_date])  // Filter by stock session date
            ->select('category', DB::raw('sum(amountSold) as amountSold'), DB::raw('sum(profit) as profit'))
            ->groupBy('category')->get();
        return $sales;

    }

    protected function getTotalPurchases($from_date, $to_date, $storeId): Collection
    {
        // $purchases = DB::table('product_categories')->leftJoin('vw_purchase_vs_sales', function ($join) use ($storeId, $from_date, $to_date) {
        //     $join->on('product_categories.name', '=', 'vw_purchase_vs_sales.category')->where('vw_purchase_vs_sales.store_id', '=', $storeId)->where(function ($query) use ($from_date, $to_date) {
        //         $query->whereBetween(DB::raw('DATE_FORMAT(purchased_at, "%Y-%m-%d")'), [$from_date, $to_date])->orWhereBetween(DB::raw('DATE_FORMAT(sold_at, "%Y-%m-%d")'), [$from_date, $to_date]);
        //     });
        // })->select('product_categories.name as category', DB::raw('COALESCE(SUM(vw_purchase_vs_sales.purchased), 0) as purchased'), DB::raw('COALESCE(SUM(vw_purchase_vs_sales.purchase_amount), 0) as purchase_amount'), DB::raw('COALESCE(SUM(vw_purchase_vs_sales.sold), 0) as sold'), DB::raw('COALESCE(SUM(vw_purchase_vs_sales.sales_amount), 0) as sales_amount'))->groupBy('product_categories.name')->get();

        $purchases = DB::table('vw_purchase_vs_sales')
    ->select(
        'category',
        'store_id',
        DB::raw('SUM(purchased) AS purchased'),
        DB::raw('SUM(purchase_amount) AS purchase_amount'),
        DB::raw('SUM(sold) AS sold'),
        DB::raw('SUM(sales_amount) AS sales_amount')
    )
//    ->where('store_id', $storeId)
    ->where(function ($query) use ($from_date, $to_date) {
        $query->whereBetween(DB::raw('DATE(purchased_at)'), [$from_date, $to_date])
              ->orWhereBetween(DB::raw('DATE(sold_at)'), [$from_date, $to_date]);
    })
    ->groupBy('category')
    ->get();
        return $purchases;

    }

    protected function getTopSellingProducts($from_date, $to_date, $storeId): Collection
    {
//        get top-selling products from vw_top_selling_products select product name and sum of quantity sold, group by product name, order by quantity sold descending and limit to 10

//        return DB::table('vw_top_selling_products')->where('store_id', $storeId)->where(function ($query) use ($from_date, $to_date) {
//            $query->whereBetween(DB::raw('DATE(sale_date)'), [$from_date, $to_date])->orWhereNull('sale_date');
//        })->select(DB::raw('concat(product_name," - ",product_id) as product_name'), DB::raw('sum(total_sold) as quantity_sold'))->groupBy('product_name')->orderBy('quantity_sold', 'desc')->limit(10)->get();

        $subscriber = DB::table('service_centers')->where('id', '=', $storeId)->first();
        return DB::table('vw_top_selling_products')
            ->where('subscriber_id', $subscriber->subscriber_id)
            ->where(function ($query) use ($from_date, $to_date) {
                $query->whereBetween(DB::raw('DATE(sale_date)'), [$from_date, $to_date])
                    ->orWhereNull('sale_date');
            })
            ->select(DB::raw('concat(product_name, " - ", product_id) as product_name'),
                DB::raw('sum(total_sold) as quantity_sold'))
            ->groupBy('product_name', 'product_id')
            ->orderBy('quantity_sold', 'desc')
            ->limit(10)
            ->get();
    }

//    protected function getTotalExpenses($from_date, $to_date, $storeId): \Illuminate\Support\Collection
//    {
//        $expenses = DB::table('utilities')->leftJoin('utility_types', function ($join) use ($storeId, $from_date, $to_date) {
//                $join->on('utility_types.id', '=', 'utilities.utility_id')->where('utility_types.store_id', '=', $storeId)->where(function ($query) use ($from_date, $to_date) {
//                        $query->whereBetween(DB::raw('DATE_FORMAT(utilities.from_date, "%Y-%m-%d")'), [$from_date, $to_date])->orWhereBetween(DB::raw('DATE_FORMAT(utilities.to_date, "%Y-%m-%d")'), [$from_date, $to_date]);
//                    });
//            })->select('utility_types.name as category', DB::raw('COALESCE(SUM(utilities.amount), 0) as amount'))->groupBy('utility_types.name')->get();
//        return $expenses;
//
//    }

    protected function getTopProfitMakingProducts($from_date, $to_date, $storeId): Collection
    {
//        get top-selling products from vw_top_selling_products select product name and sum of quantity sold, group by product name, order by quantity sold descending and limit to 10

//        return DB::table('vw_top_profit_making_products')->where('store_id', $storeId)->where(function ($query) use ($from_date, $to_date) {
//            $query->whereBetween(DB::raw('DATE(sale_date)'), [$from_date, $to_date])->orWhereNull('sale_date');
//        })->select(DB::raw('concat(product_name," - ",product_id) as product_name'), DB::raw('sum(total_profit) as total_profit'))->groupBy('product_name')->orderBy('total_profit', 'desc')->limit(10)->get();

        $subscriber = DB::table('service_centers')->where('id', '=', $storeId)->first();
        return DB::table('vw_top_profit_making_products')
            ->where(function ($query) use ($from_date, $to_date) {
                $query->whereBetween(DB::raw('DATE(sale_date)'), [$from_date, $to_date])
                    ->orWhereNull('sale_date');
            })
            ->select(
                DB::raw('CONCAT(product_name, " - ", product_id) AS product_name'),
                DB::raw('SUM(total_profit) AS total_profit')
            )
            ->groupBy('product_id', 'product_name')
            ->orderByDesc('total_profit')
            ->limit(10)
            ->get();


    }

//    get current active stock by category

    protected function getLeastSellingProducts($from_date, $to_date, $storeId): Collection
    {
//        get top-selling products from vw_top_selling_products select product name and sum of quantity sold, group by product name, order by quantity sold descending and limit to 10

//        return DB::table('vw_top_selling_products')->where('store_id', $storeId)->where(function ($query) use ($from_date, $to_date) {
//            $query->whereBetween(DB::raw('DATE(sale_date)'), [$from_date, $to_date])->orWhereNull('sale_date');
//        })->select(DB::raw('concat(product_name," - ",product_id) as product_name'), DB::raw('sum(total_sold) as quantity_sold'))->groupBy('product_name')->orderBy('quantity_sold')->limit(10)->get();

        $subscriber = DB::table('service_centers')->where('id', '=', $storeId)->first();
        return DB::table('vw_top_selling_products')
            ->where('subscriber_id', $subscriber->subscriber_id)
            ->where(function ($query) use ($from_date, $to_date) {
                $query->whereBetween(DB::raw('DATE(sale_date)'), [$from_date, $to_date])
                    ->orWhereNull('sale_date');
            })
            ->select(
                DB::raw('concat(product_name, " - ", product_id) as product_name'),
                DB::raw('sum(total_sold) as quantity_sold')
            )
            ->groupBy('product_name', 'product_id') // Ensure both are in GROUP BY
            ->orderBy('quantity_sold', 'asc') // Changed to ascending as per original error
            ->limit(10)
            ->get();

    }

//    get current stock value

    public function stockStatus(Request $request): JsonResponse
    {
        $from_date = '';
        $to_date = '';
        $storeId = $request->store_id;
        if ($request->period == 'custom-dates') {
            $from_date = $request->from_date;
            $to_date = $request->to_date;
        } else if ($request->period == 'today') {
            $from_date = date('Y-m-d');
            $to_date = date('Y-m-d');
        } else if ($request->period == 'yesterday') {
            $from_date = date('Y-m-d', strtotime('yesterday'));
            $to_date = date('Y-m-d', strtotime('yesterday'));
        } else if ($request->period == 'this-week') {
            $from_date = date('Y-m-d', strtotime('monday this week'));
            $to_date = date('Y-m-d', strtotime('sunday this week'));
        } else if ($request->period == 'last-week') {
            $from_date = date('Y-m-d', strtotime('monday last week'));
            $to_date = date('Y-m-d', strtotime('sunday last week'));
        } else if ($request->period == 'this-month') {
            $from_date = date('Y-m-01');
            $to_date = date('Y-m-t');
        } else if ($request->period == 'last-month') {
            $from_date = date('Y-m-01', strtotime('last month'));
            $to_date = date('Y-m-t', strtotime('last month'));
        } else if ($request->period == 'this-year') {
            $from_date = date('Y-01-01');
            $to_date = date('Y-12-31');
        } else if ($request->period == 'last-year') {
            $from_date = date('Y-01-01', strtotime('last year'));
            $to_date = date('Y-12-31', strtotime('last year'));
        }

        $dates = ['from_date' => $from_date, 'to_date' => $to_date];

        $result = ['status' => 100,
            'message' => 'Dashboard Summaries Retrieved Successfully',
            'dates' => $dates,
            'active_stock_by_category' => $this->getCurrentActiveStockByCategory($storeId),
            'current_stock_value' => $this->getCurrentStockValue($storeId),
            'non_selling_products' => $this->getNonSellingProducts($from_date, $to_date, $storeId)
        ];

        return $this->sendResponse($result, 'Dashboard Summaries Retrieved Successfully', 100);

    }

//    top profit making

    protected function getCurrentActiveStockByCategory($storeId): Collection
    {
//        get product count per category from current stocks where status = ACTIVE and store_id = $storeId group by category name

        return DB::table('product_categories as categories')
            ->leftJoin('products', 'categories.id', '=', 'products.category_id')
            ->leftJoin('current_stocks', function ($join) use ($storeId) {
                $join->on('current_stocks.product_id', '=', 'products.id')
                    ->where('current_stocks.status', '=', 'ACTIVE');
            })
            ->where('categories.store_id', $storeId)
            ->select('categories.name as category_name', DB::raw('count(current_stocks.id) as product_count'))
            ->groupBy('categories.name')
            ->get();

    }

    protected function getCurrentStockValue($storeId): Collection
    {
        //        get category name, sum(current_stock.quantity*purchase_price) as purchase_value, sum(current_stock.quantity*selling_price) as selling_value from current stocks where status = ACTIVE and store_id = $storeId group by category name

//        return DB::table('product_categories as categories')
//            ->leftJoin('products', 'categories.id', '=', 'products.category_id')
//            ->leftJoin('product_price_lists', 'product_price_lists.product_id', '=', 'products.id')
//            ->leftJoin('stock_statuses', function ($join) use ($storeId) {
//                $join->on('stock_statuses.product_id', '=', 'products.id')
//                    ->where('stock_statuses.status', '=', 'ACTIVE');
//            })
//            ->where('categories.store_id', $storeId)
//            ->select('categories.name as category_name', DB::raw('COALESCE(sum(stock_statuses.quantity*products.current_purchase_price),0) as purchase_value'), DB::raw('COALESCE(sum(stock_statuses.quantity*stock_statuses.sell_price),0) as selling_value'))
//            ->groupBy('categories.name')
//            ->get();

        return DB::table('product_categories as categories')
            ->leftJoin('products', 'categories.id', '=', 'products.category_id')
            ->leftJoin('product_price_lists', function ($join) use ($storeId) {
                $join->on('product_price_lists.product_id', '=', 'products.id')
                    ->where('product_price_lists.service_center_id', '=', $storeId);
            })
            ->leftJoin('stock_statuses', function ($join) use ($storeId) {
                $join->on('stock_statuses.product_id', '=', 'products.id')
                    ->where('stock_statuses.quantity', '>', 0);
            })
            ->where('categories.store_id', $storeId)
            ->whereIn('categories.business_type', ['Products'])
            ->select('categories.name as category_name',
                DB::raw('COALESCE(sum(stock_statuses.quantity * products.current_purchase_price), 0) as purchase_value'),
                DB::raw('COALESCE(sum(stock_statuses.quantity * product_price_lists.price), 0) as selling_value'))
            ->groupBy('categories.name')
            ->get();

    }

    protected function getNonSellingProducts($from_date, $to_date, $storeId): Collection
    {
        //        get top-selling products from vw_top_selling_products select category_id, category_name, sum of no_sale_records, sum of never_in_sale_details, group by category_id, category_name, order by no_sale_records descending and limit to 10

        $noSaleRecords = DB::table('vw_non_selling_products')->where('store_id', $storeId)->where(function ($query) use ($from_date, $to_date) {
            $query->whereNotBetween(DB::raw('DATE(sale_date)'), [$from_date, $to_date])->WhereNotNull('sale_date');
        })->select('category_name', DB::raw('sum(no_sale_records) as no_sale_records'), DB::raw('sum(0) as never_in_sale_details'))->groupBy('category_name')->orderBy('no_sale_records', 'desc')->get();

        $neverInSaleRecords = DB::table('vw_non_selling_products')->where('store_id', $storeId)->where(function ($query) use ($from_date, $to_date) {
            $query->whereNull('sale_date');
        })->select('category_name', DB::raw('sum(0) as no_sale_records'), DB::raw('sum(never_in_sale_details) as never_in_sale_details'))->groupBy('category_name')->orderBy('no_sale_records', 'desc')->get();

// Merge the two collections
        $nonSellingProducts = $noSaleRecords->merge($neverInSaleRecords);

// Initialize an empty result array
        $result = [];

// Iterate through the merged collection
        foreach ($nonSellingProducts as $item) {
            $category = $item->category_name;

            // If the category is not already in the result array, initialize it
            if (!isset($result[$category])) {
                $result[$category] = ['category_name' => $category, 'no_sale_records' => 0, 'never_in_sale_details' => 0];
            }

            // Sum up the 'no_sale_records' and 'never_in_sale_details' values
            $result[$category]['no_sale_records'] += $item->no_sale_records;
            $result[$category]['never_in_sale_details'] += $item->never_in_sale_details;
        }

// Convert the associative array to indexed array
        $result = array_values($result);

// Convert the array to a collection
        $resultCollection = collect($result);

// Return the collection
        return $resultCollection;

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
     * Store a newly created resource in storage.
     *
     * @param Request $request
     * @return Response
     */
    public function store(Request $request)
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

//    least selling products

    /**
     * Update the specified resource in storage.
     *
     * @param Request $request
     * @param int $id
     * @return Response
     */
    public function update(Request $request, $id)
    {
        //
    }

//    get non selling products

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
}
