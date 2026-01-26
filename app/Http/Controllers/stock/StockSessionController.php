<?php

namespace App\Http\Controllers\stock;

use App\Http\Controllers\common\BaseController;
use App\Models\auth\User;
use App\Models\stock\StockSession;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class StockSessionController extends BaseController
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        //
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
        //Create a new stock session using StockSession model
        $stockSession = new StockSession();
        $details = [
            'store_id' => $request->store_id,
            'stock_date' => $request->stock_date,
            'reference_no' => $request->reference_no,
            'status' => 'UNVERIFIED',
            'opened_by' => $request->created_by,
            'created_by' => $request->created_by,
            'updated_by' => $request->updated_by
        ];

        if ($stockSession->save($details)) {
            return $this->sendResponse(['status' => 100, 'message' => 'Stock session created successfully'], 'Stock session created successfully', 100);
        }
        return $this->sendResponse([], 'Stock session creation failed', 104);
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

    public function viewSessions($store_id): JsonResponse
    {
        //Get all stock sessions for a store
        $sessions = DB::table('stock_sessions')
            ->join('service_centers', 'stock_sessions.store_id', '=', 'service_centers.id')
            ->where('store_id', $store_id)
            ->select('stock_sessions.id', 'stock_sessions.stock_date', 'stock_sessions.reference_no', 'stock_sessions.status', 'service_centers.name as store_name')
            ->orderBy('id','desc')
            ->get();
        if ($sessions) {
            return $this->sendResponse(['status' => 100, 'message' => 'Stock sessions retrieved successfully', 'sessions' => $sessions], 'Stock sessions retrieved successfully', 100);
        }
        return $this->sendResponse([], 'Error retrieving stock sessions', 104);
    }

    public function unClearedStockSessions(): JsonResponse
    {
        $sessions = DB::table('vw_stock_sessions_with_unpaid_sales')
            ->get();

        $openSessions = DB::table('stock_sessions as ss')
            ->select(
                'ss.id',
                'ss.reference_no',
                'sc.name',
                'ss.stock_date',
                'ss.status',
                DB::raw('DATEDIFF(CURRENT_DATE(), ss.stock_date) as days_overdue')
            )
            ->join('service_centers as sc', 'sc.id', '=', 'ss.store_id')
            ->where('ss.status', 'UNVERIFIED')
            ->whereRaw('DATEDIFF(CURRENT_DATE(), ss.stock_date) > 1')
            ->get();

        if ($sessions) {
            return $this->sendResponse(['status' => 100, 'message' => 'Stock sessions retrieved successfully', 'sessions' => $sessions,'open_sessions' => $openSessions], 'Stock sessions retrieved successfully', 100);
        }
        return $this->sendResponse([], 'Error retrieving stock sessions', 104);
    }

    public function getSessionStockVerifications($id): JsonResponse
    {
        $userId = Auth::id();
        try {
            User::openStockSession($userId);

        } catch (Exception $e) {

        }
        //Get all stock sessions that have been verified
        $sessions = DB::table('vw_stock_verification_details')
            ->where('session_id', $id)
            ->get();

//        $sessions = DB::table('vw_stock_verification_details')
//            ->where('session_id', $id)
//            ->where(function ($q) {
//                $q->where('opening_quantity', '>', 0)
//                    ->orWhere('received_quantity', '>', 0)
//                    ->orWhere('transffered_quantity', '>', 0)
//                    ->orWhere('closing_quantity', '>', 0)
//                    ->orWhere('sold_quantity', '>', 0)
//                    ->orWhere('spoiled_quantity', '>', 0);
//            })
//            ->get();


//        Get stock session collection summary
        $collection = DB::table('vw_stock_session_collection_summary')
            ->where('session_id', $id)
            ->get();

//        Get stock session details
        $summary = DB::table('stock_sessions')
            ->join('service_centers', 'stock_sessions.store_id', '=', 'service_centers.id')
            ->select('stock_sessions.id', 'stock_sessions.stock_date', 'stock_sessions.reference_no', 'stock_sessions.status', 'service_centers.name as store_name','stock_sessions.store_id')
            ->where('stock_sessions.id', $id)
            ->first();

//        Get sales report for the stock session
        $sales = DB::table('vw_session_sales')
            ->where('id', $id)
            ->get();

        $sales_summary = DB::table('vw_session_sales')
            ->where('id', $id)
            ->select(
                'store_id',
                'product_id',
                DB::raw('SUM(amount) as amount'),
                DB::raw('SUM(quantity) as quantity'),
                'product_name',
                'category_name',
            )
            ->groupBy('product_id', 'product_name', 'category_name', 'store_id')
            ->orderBy('product_name')
            ->get();

//        Get session payment modes
        $paymentModes = DB::table('session_payment_modes')
            ->join('payment_modes', 'session_payment_modes.mode_id', '=', 'payment_modes.id')
            ->where('session_id', $id)
            ->select('payment_modes.name as mode_name', 'session_payment_modes.amount', 'session_payment_modes.reference_no', 'session_payment_modes.created_at')
            ->get();
//        Get session payment modes summary by joining with payment modes and group by payment mode
        $paymentModesSummary = DB::table('session_payment_modes')
            ->join('payment_modes', 'session_payment_modes.mode_id', '=', 'payment_modes.id')
            ->select('payment_modes.name as mode_name', DB::raw('SUM(amount) as amount'))
            ->where('session_id', $id)
            ->groupBy('payment_modes.name')
            ->get();

//        Get stock values
        $stockValues = DB::table('stock_verifications as sv')
            ->join('products as p', 'p.id', '=', 'sv.product_id')
            ->join('product_categories as pc', 'pc.id', '=', 'p.category_id')
            ->where('sv.session_id', $id)
            ->select([
                'pc.name as category_name',
                'p.name as product_name',
                'sv.purchase_price',
                'sv.opening_quantity',
                DB::raw('sv.purchase_price * sv.opening_quantity as opening_value'),
                'sv.closing_quantity',
                DB::raw('sv.purchase_price * sv.closing_quantity as closing_value'),
            ])
            ->get();


        if ($sessions) {
            return $this->sendResponse(
                [
                    'status' => 100,
                    'message' => 'Stock sessions retrieved successfully',
                    'sessions' => $sessions, 'collection' => $collection,
                    'summary' => $summary,
                    'sales' => $sales,
                    'payment_modes' => ['summary' => $paymentModesSummary, 'details' => $paymentModes],
                    'sales_summary' => $sales_summary,
                    'stock_values' => $stockValues,
                ], 'Stock sessions retrieved successfully', 100);
        }
        return $this->sendResponse([], 'Error retrieving stock sessions', 104);

    }

    public function closeStockSession(Request $request): JsonResponse
    {
        $prev = DB::table('stock_sessions')
            ->where('id', $request->session_id)
            ->first();

        if (!$prev) {
            return $this->sendResponse(['status' => 103,'message' => 'Stock session not found'], 'Stock session not found', 404);
        }

        // Compare $prev->stock_date with today's date (date only, no time)
        if (date('Y-m-d', strtotime($prev->stock_date)) === date('Y-m-d')) {
            return $this->sendResponse(['status' => 103, 'message' => 'You cannot close a session that was started today.'], 'You cannot close a session that was started today.', 400);
        }

        $model = StockSession::find($request->session_id);

        try {
            // Call the stored procedure
            $result = DB::select('CALL sp_stock_verification(?, @finalValue)', [
                $prev->store_id
            ]);
            // Retrieve the OUT parameter
            $finalValueResult = DB::select('SELECT @finalValue AS finalValue');
            $finalValue = $finalValueResult[0]->finalValue;
        }catch (\Exception $ex){

        }

        $updates = [
            'status' => 'VERIFIED',
            'closed_by' => $request->closed_by,
        ];

        if ($model->update($updates)) {
            return $this->sendResponse(['status' => 100, 'message' => 'Stock session closed successfully'], 'Stock session closed successfully', 100);
        }

        return $this->sendResponse([], 'Error closing stock sessions', 104);

    }

    public function getCurrentSession($storeId): JsonResponse
    {
        try {
            // Get the active session using the existing method
            $sessionId = StockSession::getActiveStockSession($storeId);
            
            if ($sessionId == 0) {
                return $this->sendResponse([
                    'status' => 104,
                    'message' => 'No active session found for this store',
                    'session' => null
                ], 'No active session found', 104);
            }
            
            // Get detailed session information
            $session = DB::table('stock_sessions as ss')
                ->join('service_centers as sc', 'ss.store_id', '=', 'sc.id')
                ->join('users as u', 'ss.opened_by', '=', 'u.id')
                ->select([
                    'ss.id',
                    'ss.store_id',
                    'ss.stock_date',
                    'ss.reference_no',
                    'ss.status',
                    'ss.opened_by',
                    'ss.created_at',
                    'ss.updated_at',
                    'sc.name as store_name',
                    'u.first_name',
                    'u.last_name',
                    DB::raw('CONCAT(u.first_name, " ", u.last_name) as opened_by_name')
                ])
                ->where('ss.id', $sessionId)
                ->first();
            
            return $this->sendResponse([
                'status' => 100,
                'message' => 'Current session retrieved successfully',
                'session' => $session
            ], 'Current session retrieved successfully', 100);
            
        } catch (\Exception $e) {
            return $this->sendResponse([
                'status' => 500,
                'message' => 'Error retrieving current session',
                'error' => $e->getMessage()
            ], 'Error retrieving current session', 500);
        }
    }

    public function getCurrentSessionSimple($storeId): JsonResponse
    {
        try {
            // Get the active session using the existing method
            $sessionId = StockSession::getActiveStockSession($storeId);
            
            if ($sessionId == 0) {
                return $this->sendResponse([
                    'status' => 104,
                    'message' => 'No active session found for this store',
                    'session_id' => null
                ], 'No active session found', 104);
            }
            
            // Get basic session information
            $session = DB::table('stock_sessions')
                ->select('id', 'store_id', 'stock_date', 'reference_no', 'status')
                ->where('id', $sessionId)
                ->first();
            
            return $this->sendResponse([
                'status' => 100,
                'message' => 'Current session retrieved successfully',
                'session_id' => $sessionId,
                'session' => $session
            ], 'Current session retrieved successfully', 100);
            
        } catch (\Exception $e) {
            return $this->sendResponse([
                'status' => 500,
                'message' => 'Error retrieving current session',
                'error' => $e->getMessage()
            ], 'Error retrieving current session', 500);
        }
    }

    /**
     * Get all UNVERIFIED stock sessions whose stock_date is less than today
     */
    public function getOverdueSessions(): JsonResponse
    {
        try {
            $today = date('Y-m-d');
            
            $overdueSessions = DB::table('stock_sessions as ss')
                ->join('service_centers as sc', 'ss.store_id', '=', 'sc.id')
                ->join('users as u', 'ss.opened_by', '=', 'u.id')
                ->select([
                    'ss.id',
                    'ss.store_id',
                    'ss.stock_date',
                    'ss.reference_no',
                    'ss.status',
                    'ss.opened_by',
                    'ss.created_at',
                    'ss.updated_at',
                    'sc.name as store_name',
                    'u.first_name',
                    'u.last_name',
                    DB::raw('CONCAT(u.first_name, " ", u.last_name) as opened_by_name'),
                    DB::raw('DATEDIFF(CURRENT_DATE(), ss.stock_date) as days_overdue')
                ])
                ->where('ss.status', 'UNVERIFIED')
                ->where('ss.stock_date', '<', $today)
                ->orderBy('ss.stock_date', 'asc')
                ->get();
            
            return $this->sendResponse([
                'status' => 100,
                'message' => 'Overdue sessions retrieved successfully',
                'total_count' => $overdueSessions->count(),
                'sessions' => $overdueSessions
            ], 'Overdue sessions retrieved successfully', 100);
            
        } catch (\Exception $e) {
            return $this->sendResponse([
                'status' => 500,
                'message' => 'Error retrieving overdue sessions',
                'error' => $e->getMessage()
            ], 'Error retrieving overdue sessions', 500);
        }
    }

    /**
     * Bulk close multiple stock sessions
     */
    public function bulkCloseSessions(Request $request): JsonResponse
    {
        try {
            // Validate request
            $request->validate([
                'session_ids' => 'required|array|min:1',
                'session_ids.*' => 'integer|exists:stock_sessions,id',
                'closed_by' => 'required|integer|exists:users,id'
            ]);

            $sessionIds = $request->session_ids;
            $closedBy = $request->closed_by;
            $today = date('Y-m-d');
            
            $results = [
                'successful' => [],
                'failed' => [],
                'skipped' => []
            ];

            DB::beginTransaction();

            try {
                foreach ($sessionIds as $sessionId) {
                    // Get session details
                    $session = DB::table('stock_sessions')
                        ->where('id', $sessionId)
                        ->first();

                    if (!$session) {
                        $results['failed'][] = [
                            'session_id' => $sessionId,
                            'reason' => 'Session not found'
                        ];
                        continue;
                    }

                    // Check if session is already closed
                    if ($session->status === 'VERIFIED') {
                        $results['skipped'][] = [
                            'session_id' => $sessionId,
                            'reference_no' => $session->reference_no,
                            'reason' => 'Session already closed'
                        ];
                        continue;
                    }

                    // Check if session was started today
                    if (date('Y-m-d', strtotime($session->stock_date)) === $today) {
                        $results['skipped'][] = [
                            'session_id' => $sessionId,
                            'reference_no' => $session->reference_no,
                            'reason' => 'Cannot close session started today'
                        ];
                        continue;
                    }

                    // Update session - use the same approach as the original closeStockSession method
                    $model = StockSession::find($sessionId);
                    
                    $updates = [
                        'status' => 'VERIFIED',
                        'closed_by' => $closedBy,
                    ];

                    try {
                        // Call the stored procedure
                        $result = DB::select('CALL sp_stock_verification(?, @finalValue)', [
                            $session->store_id
                        ]);
                        // Retrieve the OUT parameter
                        $finalValueResult = DB::select('SELECT @finalValue AS finalValue');
                        $finalValue = $finalValueResult[0]->finalValue;
                    }catch (\Exception $ex){

                    }
                    $updated = $model->update($updates);

                    if ($updated) {
                        $results['successful'][] = [
                            'session_id' => $sessionId,
                            'reference_no' => $session->reference_no,
                            'stock_date' => $session->stock_date
                        ];
                    } else {
                        $results['failed'][] = [
                            'session_id' => $sessionId,
                            'reference_no' => $session->reference_no,
                            'reason' => 'Database update failed'
                        ];
                    }
                }

                DB::commit();

                $totalRequested = count($sessionIds);
                $totalSuccessful = count($results['successful']);
                $totalFailed = count($results['failed']);
                $totalSkipped = count($results['skipped']);

                return $this->sendResponse([
                    'status' => 100,
                    'message' => 'Bulk session closing completed',
                    'summary' => [
                        'total_requested' => $totalRequested,
                        'successful' => $totalSuccessful,
                        'failed' => $totalFailed,
                        'skipped' => $totalSkipped
                    ],
                    'results' => $results
                ], 'Bulk session closing completed', 100);

            } catch (\Exception $e) {
                DB::rollBack();
                throw $e;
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
                'message' => 'Error during bulk session closing',
                'error' => $e->getMessage()
            ], 'Error during bulk session closing', 500);
        }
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
}
