<?php

namespace App\Http\Controllers\stock;

use App\Http\Controllers\common\BaseController;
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
                ->join('users as u', 'sts.created_by', '=', 'u.id')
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
                'updated_by' => $request->created_by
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
                    'cu.name as closed_by_name',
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
                $stockData = DB::table('sales_stock_summary')
                    ->where('store_id', '=', $session->store_id)
                    ->orWhere('store_id', '=', 0)
                    ->whereIn('business_type', ['Products', 'Material'])
                    ->get();

                // Insert the data into stock_taking_status table
                $statusData = [];
                foreach ($stockData as $item) {
                    $statusData[] = [
                        'stock_taking_session_id' => $sessionId,
                        'product_id' => $item->product_id,
                        'system_count' => $item->total_quantity,
                        'physical_count' => 0, // Will be updated during stock taking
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

            return $this->sendResponse([
                'status' => 100,
                'message' => 'Stock Taking Status Retrieved Successfully',
                'movements' => [
                    'stock' => $stockData
                ],
                'session' => $stockSession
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
                'status' => 'required|string|in:Initiated,In Progress,Completed,Cancelled'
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

            if ($updated) {
                return $this->sendResponse([
                    'status' => 100,
                    'message' => "Stock taking session status updated to '{$newStatus}' successfully",
                    'session_id' => $sessionId,
                    'new_status' => $newStatus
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
} 