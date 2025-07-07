<?php

namespace App\Http\Controllers\sales;

use App\Http\Controllers\common\BaseController;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;

class SalesDepositController extends BaseController
{
    /**
     * Create sales deposits
     */
    public function store(Request $request): JsonResponse
    {
        try {
            // Validate request
            $request->validate([
                'store_id' => 'required|integer|exists:service_centers,id',
                'deposits' => 'required|array|min:1',
                'deposits.*.sale_id' => 'required|integer|exists:sales,id',
                'deposits.*.deposit_date' => 'required|date',
                'deposits.*.payment_mode_id' => 'required|integer',
                'deposits.*.amount' => 'required|numeric|min:0.01',
                'deposits.*.reference' => 'nullable|string|max:35'
            ]);

            $storeId = $request->store_id;
            $deposits = $request->deposits;
            $createdBy = Auth::id(); // Get user from access token

            // Get active stock session for the store
            $activeSession = DB::table('stock_sessions')
                ->where('store_id', $storeId)
                ->where('status', '!=', 'VERIFIED')
                ->first();

            if (!$activeSession) {
                return $this->sendResponse([
                    'status' => 404,
                    'message' => 'No active stock session found for this store'
                ], 'No active stock session found', 404);
            }

            $sessionId = $activeSession->id;
            $createdDeposits = [];
            $errors = [];

            DB::beginTransaction();

            try {
                foreach ($deposits as $depositData) {
                    // Validate sale belongs to the store
                    $sale = DB::table('sales')
                        ->where('id', $depositData['sale_id'])
                        ->where('store_id', $storeId)
                        ->first();

                    if (!$sale) {
                        $errors[] = "Sale ID {$depositData['sale_id']} does not belong to store {$storeId}";
                        continue;
                    }

                    // Create deposit record
                    $depositId = DB::table('sales_deposits')->insertGetId([
                        'sales_id' => $depositData['sale_id'],
                        'deposit_date' => $depositData['deposit_date'],
                        'session_id' => $sessionId,
                        'payment_mode_id' => $depositData['payment_mode_id'],
                        'amount' => $depositData['amount'],
                        'cleared_amount' => 0,
                        'status' => 'pending',
                        'reference' => $depositData['reference'] ?? null,
                        'created_by' => $createdBy,
                        'updated_by' => null,
                        'created_at' => now(),
                        'updated_at' => now()
                    ]);

                    $createdDeposits[] = [
                        'id' => $depositId,
                        'sale_id' => $depositData['sale_id'],
                        'amount' => $depositData['amount'],
                        'status' => 'pending'
                    ];
                }

                if (!empty($errors)) {
                    DB::rollBack();
                    return $this->sendResponse([
                        'status' => 400,
                        'message' => 'Some deposits could not be created',
                        'errors' => $errors,
                        'created_deposits' => $createdDeposits
                    ], 'Partial deposit creation failed', 400);
                }

                DB::commit();

                return $this->sendResponse([
                    'status' => 100,
                    'message' => 'Deposits created successfully',
                    'session_id' => $sessionId,
                    'created_deposits' => $createdDeposits,
                    'total_deposits' => count($createdDeposits)
                ], 'Deposits created successfully', 100);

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
                'message' => 'Error creating deposits',
                'error' => $e->getMessage()
            ], 'Error creating deposits', 500);
        }
    }

    /**
     * Get deposits for a sale
     */
    public function getSaleDeposits($saleId): JsonResponse
    {
        try {
            $deposits = DB::table('sales_deposits as sd')
                ->join('sales as s', 'sd.sales_id', '=', 's.id')
                ->join('stock_sessions as ss', 'sd.session_id', '=', 'ss.id')
                ->join('users as c', 'sd.created_by', '=', 'c.id')
                ->leftJoin('users as u', 'sd.updated_by', '=', 'u.id')
                ->where('sd.sales_id', $saleId)
                ->select([
                    'sd.id',
                    'sd.sales_id',
                    'sd.deposit_date',
                    'sd.session_id',
                    'sd.payment_mode_id',
                    'sd.amount',
                    'sd.cleared_amount',
                    'sd.status',
                    'sd.reference',
                    'sd.created_by',
                    'sd.updated_by',
                    'sd.created_at',
                    'sd.updated_at',
                    'ss.stock_date',
                    'c.name as created_by_name',
                    'u.name as updated_by_name'
                ])
                ->orderBy('sd.deposit_date', 'desc')
                ->get();

            $totalDeposited = $deposits->sum('amount');
            $totalCleared = $deposits->sum('cleared_amount');
            $pendingAmount = $totalDeposited - $totalCleared;

            return $this->sendResponse([
                'status' => 100,
                'deposits' => $deposits,
                'summary' => [
                    'total_deposits' => $deposits->count(),
                    'total_deposited' => $totalDeposited,
                    'total_cleared' => $totalCleared,
                    'pending_amount' => $pendingAmount
                ]
            ], 'Sale deposits retrieved successfully', 100);

        } catch (\Exception $e) {
            return $this->sendResponse([
                'status' => 500,
                'message' => 'Error retrieving sale deposits',
                'error' => $e->getMessage()
            ], 'Error retrieving sale deposits', 500);
        }
    }

    /**
     * Update deposit status
     */
    public function updateStatus(Request $request, $depositId): JsonResponse
    {
        try {
            $request->validate([
                'status' => 'required|in:pending,picked,cancelled,cleared',
                'cleared_amount' => 'nullable|numeric|min:0',
                'notes' => 'nullable|string'
            ]);

            $deposit = DB::table('sales_deposits')
                ->where('id', $depositId)
                ->first();

            if (!$deposit) {
                return $this->sendResponse([
                    'status' => 404,
                    'message' => 'Deposit not found'
                ], 'Deposit not found', 404);
            }

            $updatedBy = Auth::id();
            $updateData = [
                'status' => $request->status,
                'updated_by' => $updatedBy,
                'updated_at' => now()
            ];

            if ($request->has('cleared_amount')) {
                $updateData['cleared_amount'] = $request->cleared_amount;
            }

            DB::table('sales_deposits')
                ->where('id', $depositId)
                ->update($updateData);

            return $this->sendResponse([
                'status' => 100,
                'message' => 'Deposit status updated successfully',
                'deposit_id' => $depositId,
                'new_status' => $request->status
            ], 'Deposit status updated successfully', 100);

        } catch (\Illuminate\Validation\ValidationException $e) {
            return $this->sendResponse([
                'status' => 400,
                'message' => 'Validation failed',
                'errors' => $e->errors()
            ], 'Validation failed', 400);

        } catch (\Exception $e) {
            return $this->sendResponse([
                'status' => 500,
                'message' => 'Error updating deposit status',
                'error' => $e->getMessage()
            ], 'Error updating deposit status', 500);
        }
    }
} 