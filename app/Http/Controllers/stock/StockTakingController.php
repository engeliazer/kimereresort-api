<?php

namespace App\Http\Controllers\stock;

use App\Http\Controllers\common\BaseController;
use App\Models\common\Approval;
use App\Models\stock\StockSession;
use App\Models\stock\StockTakingSession;
use App\Models\stock\StockTakingStatus;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class StockTakingController extends BaseController
{
    /**
     * Get all stock taking sessions
     */
    public function getAllStockTakingSessions(): JsonResponse
    {
        try {
            $sessions = DB::table('stock_taking_sessions as sts')
                ->join('service_centers as sc', 'sts.store_id', '=', 'sc.id')
                ->select([
                    'sts.id',
                    'sts.store_id',
                    'sc.name as store_name',
                    'sts.reference_no',
                    'sts.stock_date',
                    'sts.status',
                    'sts.description',
                    'sts.created_by',
                    'sts.created_at',
                    'sts.updated_at'
                ])
                ->orderBy('sts.id', 'desc')
                ->get();

            return $this->sendResponse([
                'status' => 200,
                'message' => 'Stock taking sessions retrieved successfully',
                'sessions' => $sessions
            ], 'Stock taking sessions retrieved successfully', 200);

        } catch (Exception $e) {
            return $this->sendResponse([
                'status' => 500,
                'message' => 'Failed to fetch stock taking sessions'
            ], 'Failed to fetch stock taking sessions', 500);
        }
    }

    /**
     * Get stock taking history (closed sessions) with variance totals.
     *
     * Returns:
     * - id
     * - store_id
     * - store_name
     * - reference_no
     * - created_by_name
     * - stock_taking_date
     * - description
     * - status
     * - positive_variance_sum (sum of positive variance quantities)
     * - negative_variance_sum (sum of negative variance quantities as positive numbers)
     */
    public function getStockTakingHistory(): JsonResponse
    {
        try {
            $history = DB::table('stock_taking_sessions as sts')
                ->join('service_centers as sc', 'sts.store_id', '=', 'sc.id')
                ->join('users as u', 'sts.created_by', '=', 'u.id')
                ->leftJoin('stock_taking_status as s', 's.stock_taking_session_id', '=', 'sts.id')
                // Only include sessions with status 'Closed'
                ->where('sts.status', '=', 'Closed')
                ->groupBy(
                    'sts.id',
                    'sts.store_id',
                    'sc.name',
                    'sts.reference_no',
                    'sts.stock_date',
                    'sts.status',
                    'sts.description',
                    'u.first_name',
                    'u.last_name'
                )
                ->select([
                    'sts.id',
                    'sts.store_id',
                    'sc.name as store_name',
                    'sts.reference_no',
                    'sts.stock_date as stock_taking_date',
                    'sts.description',
                    'sts.status',
                    DB::raw("CONCAT(u.first_name, ' ', u.last_name) as created_by_name"),
                    DB::raw('COALESCE(SUM(CASE WHEN s.variance > 0 THEN s.variance ELSE 0 END), 0) as positive_variance_sum'),
                    DB::raw('COALESCE(SUM(CASE WHEN s.variance < 0 THEN ABS(s.variance) ELSE 0 END), 0) as negative_variance_sum')
                ])
                ->orderBy('sts.stock_date', 'desc')
                ->orderBy('sts.id', 'desc')
                ->get();

            return $this->sendResponse([
                'status' => 100,
                'message' => 'Stock taking history retrieved successfully',
                'history' => $history
            ], 'Stock taking history retrieved successfully', 100);

        } catch (Exception $e) {
            return $this->sendResponse([
                'status' => 500,
                'message' => 'Failed to fetch stock taking history',
                'error' => $e->getMessage()
            ], 'Failed to fetch stock taking history', 500);
        }
    }

    /**
     * Get stock taking sessions for a specific store
     */
    public function getStoreStockSessions($storeId): JsonResponse
    {
        try {
            // Check if store exists
            $store = DB::table('service_centers')->where('id', $storeId)->first();
            if (!$store) {
                return $this->sendResponse([
                    'status' => 404,
                    'message' => 'Store not found'
                ], 'Store not found', 404);
            }

            $sessions = DB::table('stock_taking_sessions as sts')
                ->join('service_centers as sc', 'sts.store_id', '=', 'sc.id')
                ->join('users as u', 'sts.created_by', '=', 'u.id')
                ->where('sts.store_id', $storeId)
                ->select([
                    'sts.id',
                    'sts.store_id',
                    'sc.name as store_name',
                    'sts.reference_no',
                    'sts.stock_date',
                    'sts.status',
                    'sts.description',
                    'sts.created_by',
                    'sts.created_at',
                    'sts.updated_at'
                ])
                ->orderBy('sts.id', 'desc')
                ->get();

            return $this->sendResponse([
                'status' => 200,
                'message' => 'Store stock taking sessions retrieved successfully',
                'sessions' => $sessions
            ], 'Store stock taking sessions retrieved successfully', 200);

        } catch (Exception $e) {
            return $this->sendResponse([
                'status' => 500,
                'message' => 'Failed to fetch store stock taking sessions'
            ], 'Failed to fetch store stock taking sessions', 500);
        }
    }

    /**
     * Create a new stock taking session
     */
    public function createStockSession(Request $request): JsonResponse
    {
        try {
            // Validate request
            $validator = Validator::make($request->all(), [
                'store_id' => 'required|integer|exists:service_centers,id',
                'description' => 'nullable|string|max:500',
                'start_date' => 'required|date',
                'end_date' => 'required|date|after_or_equal:start_date',
                'created_by' => 'required|integer|exists:users,id'
            ]);

            if ($validator->fails()) {
                return $this->sendResponse([
                    'status' => 400,
                    'message' => 'Validation failed',
                    'errors' => $validator->errors()
                ], 'Validation failed', 400);
            }

            // Generate reference number
            $referenceNo = $this->generateReferenceNumber();

            // Create stock session
            $sessionData = [
                'store_id' => $request->store_id,
                'stock_date' => $request->start_date,
                'reference_no' => $referenceNo,
                'status' => 'Open',
                'description' => $request->description,
                'start_date' => $request->start_date,
                'end_date' => $request->end_date,
                'created_by' => $request->created_by,
                'updated_by' => $request->created_by,
                'classification_id' => $request->classification_id
            ];

            $sessionId = DB::table('stock_taking_sessions')->insertGetId($sessionData);

            // Get the created session with store name
            $session = DB::table('stock_taking_sessions as sts')
                ->join('service_centers as sc', 'sts.store_id', '=', 'sc.id')
                ->where('sts.id', $sessionId)
                ->select([
                    'sts.id',
                    'sts.store_id',
                    'sc.name as store_name',
                    'sts.reference_no',
                    'sts.stock_date',
                    'sts.status',
                    'sts.classification_id',
                    'sts.description',
                    'sts.start_date',
                    'sts.end_date',
                    'sts.created_by',
                    'sts.created_at',
                    'sts.updated_at'
                ])
                ->first();

            return $this->sendResponse([
                'status' => 200,
                'message' => 'Stock taking session created successfully',
                'session' => $session
            ], 'Stock taking session created successfully', 200);

        } catch (Exception $e) {
            return $this->sendResponse([
                'status' => 500,
                'message' => 'Failed to create stock taking session'
            ], 'Failed to create stock taking session', 500);
        }
    }

    /**
     * Generate unique reference number for stock session
     */
    private function generateReferenceNumber(): string
    {
        $prefix = 'STK';
        $year = date('Y');
        $month = date('m');
        
        // Get the last reference number for this month
        $lastRef = DB::table('stock_taking_sessions')
            ->where('reference_no', 'like', $prefix . '-' . $year . '-' . $month . '-%')
            ->orderBy('reference_no', 'desc')
            ->value('reference_no');

        if ($lastRef) {
            // Extract the number part and increment
            $parts = explode('-', $lastRef);
            $lastNumber = (int) end($parts);
            $newNumber = $lastNumber + 1;
        } else {
            $newNumber = 1;
        }

        return $prefix . '-' . $year . '-' . $month . '-' . str_pad($newNumber, 3, '0', STR_PAD_LEFT);
    }

    /**
     * Close a stock taking session
     */
    public function closeStockSession(Request $request): JsonResponse
    {
        try {
            $validator = Validator::make($request->all(), [
                'session_id' => 'required|integer|exists:stock_taking_sessions,id',
                'closed_by' => 'required|integer|exists:users,id'
            ]);

            if ($validator->fails()) {
                return $this->sendResponse([
                    'status' => 400,
                    'message' => 'Validation failed',
                    'errors' => $validator->errors()
                ], 'Validation failed', 400);
            }

            $session = DB::table('stock_taking_sessions')->where('id', $request->session_id)->first();
            
            if (!$session) {
                return $this->sendResponse([
                    'status' => 404,
                    'message' => 'Stock session not found'
                ], 'Stock session not found', 404);
            }

            if ($session->status === 'Closed') {
                return $this->sendResponse([
                    'status' => 400,
                    'message' => 'Stock session is already closed'
                ], 'Stock session is already closed', 400);
            }

            // Update session status
            DB::table('stock_taking_sessions')
                ->where('id', $request->session_id)
                ->update([
                    'status' => 'Closed',
                    'closed_by' => $request->closed_by,
                    'updated_by' => $request->closed_by,
                    'updated_at' => now()
                ]);

            return $this->sendResponse([
                'status' => 200,
                'message' => 'Stock session closed successfully'
            ], 'Stock session closed successfully', 200);

        } catch (Exception $e) {
            return $this->sendResponse([
                'status' => 500,
                'message' => 'Failed to close stock session'
            ], 'Failed to close stock session', 500);
        }
    }

    /**
     * Get stock session details
     */
    public function getStockSessionDetails($sessionId): JsonResponse
    {
        try {
            $session = DB::table('stock_taking_sessions as sts')
                ->join('service_centers as sc', 'sts.store_id', '=', 'sc.id')
                ->join('users as u', 'sts.created_by', '=', 'u.id')
                ->leftJoin('users as cu', 'sts.closed_by', '=', 'cu.id')
                ->where('sts.id', $sessionId)
                ->select([
                    'sts.id',
                    'sts.store_id',
                    'sc.name as store_name',
                    'sts.reference_no',
                    'sts.stock_date',
                    'sts.status',
                    'sts.description',
                    'sts.start_date',
                    'sts.end_date',
                    'sts.created_by',
                    'u.name as created_by_name',
                    'sts.closed_by',
                    DB::raw("CONCAT(cu.first_name, ' ', cu.last_name) as closed_by_name"),
                    'sts.verified_by',
                    DB::raw("CONCAT(vu.first_name, ' ', vu.last_name) as verified_by_name"),
                    'sts.verified_at',
                    'sts.created_at',
                    'sts.updated_at'
                ])
                ->first();

            if (!$session) {
                return $this->sendResponse([
                    'status' => 404,
                    'message' => 'Stock session not found'
                ], 'Stock session not found', 404);
            }

            return $this->sendResponse([
                'status' => 200,
                'message' => 'Stock session details retrieved successfully',
                'session' => $session
            ], 'Stock session details retrieved successfully', 200);

        } catch (Exception $e) {
            return $this->sendResponse([
                'status' => 500,
                'message' => 'Failed to fetch stock session details'
            ], 'Failed to fetch stock session details', 500);
        }
    }

    /**
     * Get stock taking status for a session
     */
    public function getStockTakingStatus($sessionId): JsonResponse
    {
        try {

            // Update prices by calling the stored procedure sp_set_stock_taking_referred_price
            if ($sessionId) {
                $userId = auth()->id() ?? 1; // Get current user ID or default to 1
                
                try {
                    // Call the stored procedure
                    DB::statement('CALL sp_set_stock_taking_referred_price(?, ?, @msg)', [
                        $sessionId,
                        $userId
                    ]);
                    
                    // Retrieve the OUT message (optional - for logging/debugging)
                    $msgResult = DB::select('SELECT @msg as message');
                    $message = $msgResult[0]->message ?? null;
                    
                    // Log if needed (optional)
                    if ($message) {
                        \Log::info('Stock taking prices updated', [
                            'session_id' => $sessionId,
                            'user_id' => $userId,
                            'message' => $message
                        ]);
                    }
                } catch (\Exception $e) {
                    // Log error but don't fail the summary retrieval
                    \Log::warning('Failed to update stock taking prices', [
                        'session_id' => $sessionId,
                        'error' => $e->getMessage()
                    ]);
                }
            }

            // Check if session exists
            $session = DB::table('stock_taking_sessions')->where('id', $sessionId)->first();
            if (!$session) {
                return $this->sendResponse([
                    'status' => 404,
                    'message' => 'Stock taking session not found'
                ], 'Stock taking session not found', 404);
            }

            // Check if status records already exist for this session
            $existingStatus = DB::table('stock_taking_status')->where('stock_taking_session_id', $sessionId)->first();

            if (!$existingStatus) {
                // Get data from sales_stock_summary
                $query = DB::table('sales_stock_summary')
                    ->where(function($q) use ($session) {
                        $q->where('store_id', '=', $session->store_id)
                          ->orWhere('store_id', '=', 0);
                    })
                    ->whereIn('business_type', ['Products', 'Material']);
                
                // Filter by classification_id if it's not 0
                if (isset($session->classification_id) && $session->classification_id != 0) {
                    $query->where('classification_id', '=', $session->classification_id);
                }
                
                $stockData = $query->get();

                // Insert the data into stock_taking_status table
                $statusData = [];
                foreach ($stockData as $item) {
                    $statusData[] = [
                        'stock_taking_session_id' => $sessionId,
                        'product_id' => $item->product_id,
                        'system_count' => $item->total_quantity,
                        'physical_count' => null, // Will be updated during stock taking
                        'variance' => 0,
                        'created_by' => $session->created_by,
                        'created_at' => now(),
                        'updated_at' => now()
                    ];
                }

                if (!empty($statusData)) {
                    DB::table('stock_taking_status')->insert($statusData);
                }
            }

            // Query and return the response
            $stockData = DB::table('stock_taking_status as sts')
                ->join('products as p', 'sts.product_id', '=', 'p.id')
                ->join('product_categories as c', 'p.category_id', '=', 'c.id')
                ->leftJoin('product_classifications as pc', 'p.classification_id', '=', 'pc.id')
                ->select([
                    DB::raw($session->store_id . ' as store_id'),
                    'sts.product_id',
                    'p.name as product_name',
                    'c.id as category_id',
                    'c.business_type',
                    'c.name as category_name',
                    'sts.system_count as total_quantity',
                    'sts.physical_count as physical_count',
                    DB::raw("'" . $session->store_id . "' as store_name"),
                    'sts.id',
                    'pc.name as classification_name',
                    'p.classification_id'
                ])
                ->where('sts.stock_taking_session_id', $sessionId)
                ->get();

                $stockSession = DB::table('stock_taking_sessions')->where('id', $sessionId)->first();

            // Get approvals for this session
            $approvals = DB::table('vw_approvals')
                ->where('process_id', $sessionId)
                ->where('process_name', 'STOCK TAKING')
                ->orderBy('created_at', 'desc')
                ->get();

            // Get summary statistics for this specific session
            $summary = $this->getStockTakingSummary($sessionId);

            return $this->sendResponse([
                'status' => 100,
                'message' => 'Stock Taking Status Retrieved Successfully',
                'movements' => [
                    'stock' => $stockData
                ],
                'session' => $stockSession,
                'approvals' => $approvals,
                'summary' => $summary
            ], 'Stock Taking Status Retrieved Successfully', 201);

        } catch (Exception $e) {
            return $this->sendResponse([
                'status' => 500,
                'message' => 'Failed to fetch stock taking status: ' . $e->getMessage()
            ], 'Failed to fetch stock taking status', 500);
        }
    }

    /**
     * Update physical count for products in a stock taking session
     */
    public function updatePhysicalCount(Request $request): JsonResponse
    {
        try {
            $request->validate([
                'products' => 'required|array|min:1',
                'products.*.id' => 'required|integer',
                'products.*.physical_count' => 'required|numeric|min:0',
                'products.*.variance' => 'required|numeric',
                'session_id' => 'nullable|integer',
                'status' => 'nullable|string|in:Initiated,In Progress,Completed,Cancelled'
            ]);

            $updatedCount = 0;
            $errors = [];

            // Update physical counts for each product
            foreach ($request->products as $product) {
                $updated = DB::table('stock_taking_status')
                    ->where('id', $product['id'])
                    ->update([
                        'physical_count' => $product['physical_count'],
                        'variance' => $product['variance'],
                        'updated_at' => now()
                    ]);

                if ($updated) {
                    $updatedCount++;
                } else {
                    $errors[] = "Record ID {$product['id']} not found";
                }
            }

            // Update session status if session_id and status are provided
            $sessionUpdated = false;
            if ($request->has('session_id') && $request->has('status')) {
                $sessionUpdated = DB::table('stock_taking_sessions')
                    ->where('id', $request->session_id)
                    ->update([
                        'status' => $request->status,
                        'updated_at' => now()
                    ]);
            } 

            if ($updatedCount > 0) {
                $message = "Updated physical count for {$updatedCount} product(s)";
                if ($sessionUpdated) {
                    $message .= " and session status to '{$request->status}'";
                }
                if (!empty($errors)) {
                    $message .= ". Errors: " . implode(', ', $errors);
                }

                return $this->sendResponse([
                    'status' => 100,
                    'message' => $message,
                    'updated_count' => $updatedCount,
                    'session_updated' => $sessionUpdated,
                    'errors' => $errors
                ], $message, 200);
            } else {
                return $this->sendResponse([
                    'status' => 404,
                    'message' => 'No products were updated. ' . implode(', ', $errors)
                ], 'No products updated', 404);
            }

        } catch (Exception $e) {
            return $this->sendResponse([
                'status' => 500,
                'message' => 'Failed to update physical count: ' . $e->getMessage()
            ], 'Failed to update physical count', 500);
        }
    }

    /**
     * Process stock taking session by updating its status
     */
    public function processStockTaking(Request $request): JsonResponse
    {
        try {
            $request->validate([
                'session_id' => 'required|integer',
                'status' => 'required|string|in:Open,Initiated,Accepted,Verified,Cancelled,Rejected,Approved'
            ]);

            $sessionId = $request->session_id;
            $newStatus = $request->status;

            // Check if session exists
            $session = DB::table('stock_taking_sessions')
                ->where('id', $sessionId)
                ->first();

            if (!$session) {
                return $this->sendResponse([
                    'status' => 404,
                    'message' => 'Stock taking session not found'
                ], 'Stock taking session not found', 404);
            }

            // Store previous status for logging
            $previousStatus = $session->status;
            $storeId = $session->store_id;

            // Update session status
            $updated = DB::table('stock_taking_sessions')
                ->where('id', $sessionId)
                ->update([
                    'status' => $newStatus,
                    'updated_at' => now()
                ]);

            if ($newStatus === 'Completed') {
                // Set closed_at timestamp when completing
                DB::table('stock_taking_sessions')
                    ->where('id', $sessionId)
                    ->update([
                        'closed_at' => now()
                    ]);
            }

            $procMessage = null;
            if ($updated) {
                // Log the approval action in the approval table
                $description = "Stock taking session status changed from '{$previousStatus}' to '{$newStatus}'";
                $approvalDetails = [
                    'store_id' => $storeId,
                    'process_name' => 'STOCK TAKING',
                    'process_id' => $sessionId,
                    'description' => $description,
                    'previous_status' => $previousStatus,
                    'status' => $newStatus,
                    'created_by' => auth()->id(),
                    'updated_by' => auth()->id()
                ];

                $approval = new Approval();
                $approval->fill($approvalDetails);

                if (!$approval->save()) {
                    // Log warning but don't fail the main operation
                    \Log::warning('Failed to log approval for stock taking session', [
                        'session_id' => $sessionId,
                        'status' => $newStatus,
                        'approval_details' => $approvalDetails
                    ]);
                }

                // If status is Accepted, apply stock taking variance to stock statuses only
                if ($newStatus === 'Accepted') {
                    $stockSessionId = StockSession::getActiveStockSession($storeId);
                    $procMessage = $this->applyStockTakingVarianceIntermediate(
                        $sessionId,
                        $stockSessionId,
                        auth()->id()
                    );
                }

                // If status is Approved, call the stock update procedure that also creates sales
                if ($newStatus === 'Approved') {
                    // You may need to adjust how you get these values depending on your schema
                    $stockSessionId = StockSession::getActiveStockSession($storeId);
                    $customerId = $session->customer_id ?? 1;
                    $procMessage = $this->updateStocksFromStockTaking(
                        $sessionId,
                        $stockSessionId,
                        auth()->id(),
                        $customerId
                    );
                }

                return $this->sendResponse([
                    'status' => 100,
                    'message' => "Stock taking session status updated to '{$newStatus}' successfully",
                    'session_id' => $sessionId,
                    'new_status' => $newStatus,
                    'approval_logged' => true,
                    'stock_update_message' => $procMessage
                ], 'Stock taking session processed successfully', 200);
            } else {
                return $this->sendResponse([
                    'status' => 500,
                    'message' => 'Failed to update session status'
                ], 'Failed to update session status', 500);
            }

        } catch (Exception $e) {
            return $this->sendResponse([
                'status' => 500,
                'message' => 'Failed to process stock taking: ' . $e->getMessage()
            ], 'Failed to process stock taking', 500);
        }
    }

    /**
     * Call the stored procedure to process negative variance sales after stock taking approval.
     */
    protected function updateStocksFromStockTaking($stockTakingSessionId, $stockSessionId, $userId, $customerId)
    {
        $message = null;
        // Call the stored procedure using Laravel's DB::statement
        \DB::statement('CALL sp_create_sale_from_stock_taking(?, ?, ?, ?, @msg)', [
            $stockTakingSessionId,
            $stockSessionId,
            $userId,
            $customerId
        ]);
        // Retrieve the OUT message
        $msgResult = \DB::select('SELECT @msg as message');
        $message = $msgResult[0]->message ?? null;
        return $message;
    }

    /**
     * Call the stored procedure to apply stock taking variance to stock statuses only
     * (without creating sales for negative variances).
     *
     * This uses the intermediate procedure:
     *   sp_apply_stock_taking_variance_intermediate(
     *       IN p_stock_taking_session_id BIGINT,
     *       IN p_stock_session_id INT,
     *       IN p_user_id BIGINT,
     *       OUT p_message VARCHAR(255)
     *   )
     */
    protected function applyStockTakingVarianceIntermediate($stockTakingSessionId, $stockSessionId, $userId)
    {
        $message = null;

        // Call the stored procedure
        \DB::statement('CALL sp_apply_stock_taking_variance_intermediate(?, ?, ?, @msg)', [
            $stockTakingSessionId,
            $stockSessionId,
            $userId,
        ]);

        // Retrieve the OUT message
        $msgResult = \DB::select('SELECT @msg as message');
        $message = $msgResult[0]->message ?? null;

        return $message;
    }

    /**
     * Get summary statistics for stock taking session(s)
     */
    protected function getStockTakingSummary($sessionId = null)
    {
        
        $summaryQuery = DB::table('stock_taking_status as sts')
            ->join('stock_taking_sessions as sessions', 'sts.stock_taking_session_id', '=', 'sessions.id')
            ->join('products as p', 'sts.product_id', '=', 'p.id')
            ->leftJoin('service_centers as sc', 'sessions.store_id', '=', 'sc.id')
            ->leftJoin('users as u', 'sessions.created_by', '=', 'u.id');

        // If sessionId is provided, filter for specific session
        if ($sessionId) {
            $summaryQuery->where('sts.stock_taking_session_id', $sessionId);
        }

        return $summaryQuery->select([
            DB::raw('COUNT(DISTINCT sts.stock_taking_session_id) as total_sessions'),
            DB::raw('COUNT(DISTINCT sts.product_id) as total_products'),
            DB::raw('COUNT(CASE WHEN sts.variance > 0 THEN 1 END) as increased_products'),
            DB::raw('COUNT(CASE WHEN sts.variance < 0 THEN 1 END) as decreased_products'),
            DB::raw('COUNT(CASE WHEN sts.variance = 0 THEN 1 END) as matched_products'),
            DB::raw('SUM(CASE WHEN sts.variance > 0 THEN sts.variance * COALESCE(sts.referred_price, 0) ELSE 0 END) as increased_value'),
            DB::raw('SUM(CASE WHEN sts.variance < 0 THEN ABS(sts.variance) * COALESCE(sts.referred_price, 0) ELSE 0 END) as decreased_value'),
            DB::raw('SUM(CASE WHEN sts.variance > 0 THEN sts.variance ELSE 0 END) as total_increased_quantity'),
            DB::raw('SUM(CASE WHEN sts.variance < 0 THEN ABS(sts.variance) ELSE 0 END) as total_decreased_quantity'),
            DB::raw('SUM(sts.physical_count * COALESCE(sts.referred_price, 0)) as total_physical_value'),
            DB::raw('SUM(sts.system_count * COALESCE(sts.referred_price, 0)) as total_system_value'),
            DB::raw('SUM(sts.variance * COALESCE(sts.referred_price, 0)) as net_variance_value'),
            DB::raw('MAX(sessions.created_at) as created_at'),
            DB::raw('MAX(sc.name) as store_name'),
            DB::raw('MAX(CONCAT(u.first_name, \' \', u.last_name)) as created_by_name')
        ])->first();
    }

    /**
     * Get pending stock taking sessions with filters
     */
    public function getPendingStockTaking(Request $request): JsonResponse
    {
        try {
            // Validate request parameters
            $validator = Validator::make($request->all(), [
                'roleId' => 'required|integer|exists:roles,id',
                'store_id' => 'nullable|integer|exists:service_centers,id',
                'status' => 'nullable|string',
                'start_date' => 'nullable|date',
                'end_date' => 'nullable|date|after_or_equal:start_date',
                'created_by' => 'nullable|integer|exists:users,id',
                'limit' => 'nullable|integer|min:1|max:100',
                'page' => 'nullable|integer|min:1'
            ]);

            if ($validator->fails()) {
                return $this->sendResponse([
                    'status' => 400,
                    'message' => 'Validation failed',
                    'errors' => $validator->errors()
                ], 'Validation failed', 400);
            }

            // Validate status values if provided
            $validStatuses = ['Verified', 'Initiated', 'Accepted'];
            if ($request->has('status') && $request->status) {
                $statusArray = explode(',', $request->status);
                $invalidStatuses = array_diff($statusArray, $validStatuses);
                
                if (!empty($invalidStatuses)) {
                    return $this->sendResponse([
                        'status' => 400,
                        'message' => 'Invalid status values provided',
                        'errors' => [
                            'status' => ['The following status values are invalid: ' . implode(', ', $invalidStatuses)]
                        ]
                    ], 'Invalid status values', 400);
                }
            }

            // Build query
            $query = DB::table('stock_taking_sessions as sts')
                ->join('service_centers as sc', 'sts.store_id', '=', 'sc.id')
                ->join('users as u', 'sts.created_by', '=', 'u.id')
                ->leftJoin('users as cu', 'sts.closed_by', '=', 'cu.id')
                ->leftJoin('users as vu', 'sts.verified_by', '=', 'vu.id')
                ->select([
                    'sts.id',
                    'sts.store_id',
                    'sc.name as store_name',
                    'sts.reference_no',
                    'sts.stock_date',
                    'sts.status',
                    'sts.description',
                    'sts.start_date',
                    'sts.end_date',
                    'sts.created_by',
                    DB::raw("CONCAT(u.first_name, ' ', u.last_name) as created_by_name"),
                    'sts.closed_by',
                    DB::raw("CONCAT(cu.first_name, ' ', cu.last_name) as closed_by_name"),
                    'sts.verified_by',
                    DB::raw("CONCAT(vu.first_name, ' ', vu.last_name) as verified_by_name"),
                    'sts.verified_at',
                    'sts.created_at',
                    'sts.updated_at'
                ]);

            // Apply role-based access control
            $roleId = $request->roleId;
            
            switch ($roleId) {
                case 2: // roleId 2: only get data for given store_id and status Initiated
                case 3: // roleId 3: same as roleId 2 and 4
                case 4: // roleId 4: same as roleId 2 - only get data for given store_id and status Initiated
                    if (!$request->has('store_id') || !$request->store_id) {
                        return $this->sendResponse([
                            'status' => 400,
                            'message' => 'store_id is required for roleId ' . $roleId
                        ], 'store_id required', 400);
                    }
                    $query->where('sts.store_id', $request->store_id);
                    $query->where('sts.status', 'Initiated');
                    break;
                    
                case 7: // roleId 7: get all status Accepted (ignore store_id)
                    $query->where('sts.status', 'Accepted');
                    break;
                    
                case 10: // roleId 10: get all status Verified (ignore store_id)
                    $query->where('sts.status', 'Verified');
                    break;
                    
                case 14: // roleId 14: get all status from params (ignore store_id)
                    if ($request->has('status') && $request->status) {
                        $statusArray = explode(',', $request->status);
                        $query->whereIn('sts.status', $statusArray);
                    } else {
                        // If no status provided, get all statuses
                        $query->whereIn('sts.status', $validStatuses);
                    }
                    break;
                    
                default: // Default behavior for other roles
                    if ($request->has('status') && $request->status) {
                        $statusArray = explode(',', $request->status);
                        $query->whereIn('sts.status', $statusArray);
                    } else {
                        // Default: show only pending (Open) sessions
                        $query->where('sts.status', 'Open');
                    }
                    break;
            }

            // Apply additional filters (only for non-restricted roles)
            if ($roleId != 2 && $roleId != 3 && $roleId != 4 && $roleId != 7 && $roleId != 10 && $roleId != 14) { 
                // roleId 2, 3, 4 have store_id restriction, roleId 7, 10, 14 ignore store_id
                if ($request->has('store_id') && $request->store_id) {
                    $query->where('sts.store_id', $request->store_id);
                }
            }

            if ($request->has('start_date') && $request->start_date) {
                $query->where('sts.stock_date', '>=', $request->start_date);
            }

            if ($request->has('end_date') && $request->end_date) {
                $query->where('sts.stock_date', '<=', $request->end_date);
            }

            if ($request->has('created_by') && $request->created_by) {
                $query->where('sts.created_by', $request->created_by);
            }

            // Order by most recent first
            $query->orderBy('sts.created_at', 'desc');

            // Apply pagination
            $limit = $request->get('limit', 20);
            $page = $request->get('page', 1);
            
            $total = $query->count();
            $sessions = $query->skip(($page - 1) * $limit)->take($limit)->get();

            // Get summary statistics for all sessions based on role permissions
            $summaryQuery = DB::table('stock_taking_status as sts')
                ->join('stock_taking_sessions as sessions', 'sts.stock_taking_session_id', '=', 'sessions.id')
                ->join('products as p', 'sts.product_id', '=', 'p.id');

            // Apply role-based restrictions to summary
            switch ($roleId) {
                case 2:
                case 3:
                case 4:
                    $summaryQuery->where('sessions.store_id', $request->store_id)
                                ->where('sessions.status', 'Initiated');
                    break;
                case 7:
                    $summaryQuery->where('sessions.status', 'Accepted');
                    break;
                case 10:
                    $summaryQuery->where('sessions.status', 'Verified');
                    break;
                case 14:
                    if ($request->has('status') && $request->status) {
                        $statusArray = explode(',', $request->status);
                        $summaryQuery->whereIn('sessions.status', $statusArray);
                    } else {
                        $summaryQuery->whereIn('sessions.status', $validStatuses);
                    }
                    break;
                default:
                    if ($request->has('status') && $request->status) {
                        $statusArray = explode(',', $request->status);
                        $summaryQuery->whereIn('sessions.status', $statusArray);
                    } else {
                        $summaryQuery->where('sessions.status', 'Open');
                    }
                    break;
            }
            
            // Apply store filter to summary (except for roleId 2, 4, 7, 10, 14 which have specific restrictions)
            if ($roleId != 2 && $roleId != 3 && $roleId != 4 && $roleId != 7 && $roleId != 10 && $roleId != 14 && $request->has('store_id') && $request->store_id) {
                $summaryQuery->where('sessions.store_id', $request->store_id);
            }

            $summary = $summaryQuery->select([
                DB::raw('COUNT(DISTINCT sts.stock_taking_session_id) as total_sessions'),
                DB::raw('COUNT(DISTINCT sts.product_id) as total_products'),
                DB::raw('COUNT(CASE WHEN sts.variance > 0 THEN 1 END) as increased_products'),
                DB::raw('COUNT(CASE WHEN sts.variance < 0 THEN 1 END) as decreased_products'),
                DB::raw('COUNT(CASE WHEN sts.variance = 0 THEN 1 END) as matched_products'),
                DB::raw('SUM(CASE WHEN sts.variance > 0 THEN sts.variance * COALESCE(sts.referred_price, 0) ELSE 0 END) as increased_value'),
                DB::raw('SUM(CASE WHEN sts.variance < 0 THEN ABS(sts.variance) * COALESCE(sts.referred_price, 0) ELSE 0 END) as decreased_value'),
                DB::raw('SUM(CASE WHEN sts.variance > 0 THEN sts.variance ELSE 0 END) as total_increased_quantity'),
                DB::raw('SUM(CASE WHEN sts.variance < 0 THEN ABS(sts.variance) ELSE 0 END) as total_decreased_quantity'),
                DB::raw('SUM(sts.physical_count * COALESCE(sts.referred_price, 0)) as total_physical_value'),
                DB::raw('SUM(sts.system_count * COALESCE(sts.referred_price, 0)) as total_system_value'),
                DB::raw('SUM(sts.variance * COALESCE(sts.referred_price, 0)) as net_variance_value')
            ])->first();

            return $this->sendResponse([
                'status' => 200,
                'message' => 'Pending stock taking sessions retrieved successfully',
                'sessions' => $sessions,
                'pagination' => [
                    'current_page' => $page,
                    'per_page' => $limit,
                    'total' => $total,
                    'total_pages' => ceil($total / $limit)
                ],
                'summary' => $summary,
                'filters_applied' => [
                    'roleId' => $request->roleId,
                    'store_id' => $request->store_id,
                    'status' => $request->status ?? 'Open',
                    'start_date' => $request->start_date,
                    'end_date' => $request->end_date,
                    'created_by' => $request->created_by
                ],
                'role_permissions' => [
                    'roleId' => $roleId,
                    'description' => $this->getRoleDescription($roleId)
                ]
            ], 'Pending stock taking sessions retrieved successfully', 200);

        } catch (Exception $e) {
            return $this->sendResponse([
                'status' => 500,
                'message' => 'Failed to fetch pending stock taking sessions: ' . $e->getMessage()
            ], 'Failed to fetch pending stock taking sessions', 500);
        }
    }

    /**
     * Get role description for access control
     */
    private function getRoleDescription($roleId): string
    {
        switch ($roleId) {
            case 2:
            case 3:
            case 4:
                return 'Store-specific Initiated sessions only';
            case 7:
                return 'All Accepted sessions (all stores)';
            case 10:
                return 'All Verified sessions (all stores)';
            case 14:
                return 'All statuses from parameters (all stores)';
            default:
                return 'Default access (Open sessions)';
        }
    }
} 