<?php

namespace App\Http\Controllers\lease;

use App\Http\Controllers\common\BaseController;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class RoomBookingDepositController extends BaseController
{
    /**
     * Display a listing of deposits for a specific lease booking
     */
    public function getDepositsByBooking($leaseBookingId): JsonResponse
    {
        try {
            // Validate that the lease booking exists
            $booking = DB::table('lease_bookings')
                ->where('id', $leaseBookingId)
                ->first();

            if (!$booking) {
                return $this->sendResponse([
                    'status' => 404,
                    'message' => 'Lease booking not found'
                ], 'Lease booking not found', 404);
            }

            // Get deposits for the booking
            $deposits = DB::table('room_booking_deposits as rbd')
                ->join('lease_bookings as lb', 'rbd.lease_booking_id', '=', 'lb.id')
                ->join('stock_sessions as ss', 'rbd.stock_session_id', '=', 'ss.id')
                ->join('payment_modes as pm', 'rbd.payment_mode_id', '=', 'pm.id')
                ->join('users as creator', 'rbd.created_by', '=', 'creator.id')
                ->leftJoin('users as updater', 'rbd.updated_by', '=', 'updater.id')
                ->select([
                    'rbd.id',
                    'rbd.lease_booking_id',
                    'rbd.stock_session_id',
                    'rbd.payment_mode_id',
                    'rbd.amount',
                    'rbd.description',
                    'rbd.status',
                    'rbd.created_at',
                    'rbd.updated_at',
                    'creator.first_name as created_by_name',
                    'creator.last_name as created_by_last_name',
                    'updater.first_name as updated_by_name',
                    'updater.last_name as updated_by_last_name',
                    'ss.stock_date as session_date',
                    'pm.name as payment_mode_name'
                ])
                ->where('rbd.lease_booking_id', $leaseBookingId)
                ->orderBy('rbd.created_at', 'desc')
                ->get();

            // Calculate totals
            $totalDeposits = $deposits->sum('amount');
            $pendingDeposits = $deposits->where('status', 'pending')->sum('amount');
            $allocatedDeposits = $deposits->where('status', 'allocated')->sum('amount');
            $refundedDeposits = $deposits->where('status', 'refunded')->sum('amount');

            return $this->sendResponse([
                'status' => 100,
                'message' => 'Deposits retrieved successfully',
                'deposits' => $deposits,
                'summary' => [
                    'total_deposits' => $totalDeposits,
                    'pending_deposits' => $pendingDeposits,
                    'allocated_deposits' => $allocatedDeposits,
                    'refunded_deposits' => $refundedDeposits,
                    'total_count' => $deposits->count()
                ],
                'booking_info' => [
                    'id' => $booking->id,
                    'reference' => $booking->reference,
                    'total_price' => $booking->total_price
                ]
            ], 'Deposits retrieved successfully', 100);

        } catch (\Exception $e) {
            return $this->sendResponse([
                'status' => 500,
                'message' => 'Error retrieving deposits',
                'error' => $e->getMessage()
            ], 'Error retrieving deposits', 500);
        }
    }

    /**
     * Store a newly created deposit
     */
    public function store(Request $request): JsonResponse
    {
        try {
            // Validate request
            $request->validate([
                'lease_booking_id' => 'required|integer|exists:lease_bookings,id',
                'stock_session_id' => 'nullable|integer|exists:stock_sessions,id',
                'payment_mode_id' => 'required|integer',
                'amount' => 'required|numeric|min:0.01',
                'description' => 'nullable|string|max:500'
            ]);

            $leaseBookingId = $request->lease_booking_id;
            $paymentModeId = $request->payment_mode_id;
            $amount = $request->amount;
            $description = $request->description ?? '';
            $createdBy = auth()->id();

            // Get stock session ID - use provided one or get current active session
            $stockSessionId = $request->stock_session_id;
            if (!$stockSessionId) {
                // Get the booking to find the store_id
                $booking = DB::table('lease_bookings')
                    ->where('id', $leaseBookingId)
                    ->first();
                
                if ($booking) {
                    // Get current active stock session for the booking's store
                    $currentStockSession = DB::table('stock_sessions')
                        ->where('store_id', $booking->store_id)
                        ->where('status', 'UNVERIFIED')
                        ->first();
                    
                    if ($currentStockSession) {
                        $stockSessionId = $currentStockSession->id;
                    } else {
                        return $this->sendResponse([
                            'status' => 400,
                            'message' => 'No active stock session found for this store'
                        ], 'No active stock session found', 400);
                    }
                } else {
                    return $this->sendResponse([
                        'status' => 404,
                        'message' => 'Lease booking not found'
                    ], 'Lease booking not found', 404);
                }
            }

            // Check if booking exists and is not completed (booking already retrieved above)
            if (!$booking) {
                return $this->sendResponse([
                    'status' => 404,
                    'message' => 'Lease booking not found'
                ], 'Lease booking not found', 404);
            }

            if ($booking->status === 'completed') {
                return $this->sendResponse([
                    'status' => 400,
                    'message' => 'Cannot add deposits to completed bookings'
                ], 'Cannot add deposits to completed bookings', 400);
            }

            // Create the deposit
            $depositId = DB::table('room_booking_deposits')->insertGetId([
                'lease_booking_id' => $leaseBookingId,
                'stock_session_id' => $stockSessionId,
                'payment_mode_id' => $paymentModeId,
                'amount' => $amount,
                'description' => $description,
                'status' => 'pending',
                'created_by' => $createdBy,
                'created_at' => now(),
                'updated_at' => now()
            ]);

            if ($depositId) {
                // Get the created deposit with additional info
                $deposit = DB::table('room_booking_deposits as rbd')
                    ->join('lease_bookings as lb', 'rbd.lease_booking_id', '=', 'lb.id')
                    ->join('stock_sessions as ss', 'rbd.stock_session_id', '=', 'ss.id')
                    ->join('payment_modes as pm', 'rbd.payment_mode_id', '=', 'pm.id')
                    ->join('users as creator', 'rbd.created_by', '=', 'creator.id')
                    ->select([
                        'rbd.id',
                        'rbd.lease_booking_id',
                        'rbd.stock_session_id',
                        'rbd.payment_mode_id',
                        'rbd.amount',
                        'rbd.description',
                        'rbd.status',
                        'rbd.created_at',
                        'creator.first_name as created_by_name',
                        'creator.last_name as created_by_last_name',
                        'lb.reference as booking_reference',
                        'ss.stock_date as session_date',
                        'pm.name as payment_mode_name'
                    ])
                    ->where('rbd.id', $depositId)
                    ->first();

                return $this->sendResponse([
                    'status' => 100,
                    'message' => 'Deposit created successfully',
                    'deposit' => $deposit
                ], 'Deposit created successfully', 100);
            } else {
                return $this->sendResponse([
                    'status' => 500,
                    'message' => 'Failed to create deposit'
                ], 'Failed to create deposit', 500);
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
                'message' => 'Error creating deposit',
                'error' => $e->getMessage()
            ], 'Error creating deposit', 500);
        }
    }

    /**
     * Update deposit status
     */
    public function updateStatus(Request $request): JsonResponse
    {
        try {
            // Validate request
            $request->validate([
                'deposit_id' => 'required|integer|exists:room_booking_deposits,id',
                'status' => 'required|in:pending,allocated,refunded',
                'notes' => 'nullable|string|max:500'
            ]);

            $depositId = $request->deposit_id;
            $newStatus = $request->status;
            $notes = $request->notes ?? '';
            $updatedBy = auth()->id();

            // Get the deposit
            $deposit = DB::table('room_booking_deposits')
                ->where('id', $depositId)
                ->first();

            if (!$deposit) {
                return $this->sendResponse([
                    'status' => 404,
                    'message' => 'Deposit not found'
                ], 'Deposit not found', 404);
            }

            // Check if status change is valid
            if ($deposit->status === $newStatus) {
                return $this->sendResponse([
                    'status' => 400,
                    'message' => 'Deposit is already in the requested status'
                ], 'Status already set', 400);
            }

            // Update the deposit status
            $updated = DB::table('room_booking_deposits')
                ->where('id', $depositId)
                ->update([
                    'status' => $newStatus,
                    'description' => DB::raw("CONCAT(COALESCE(description, ''), ' | Status changed to ', ?, ' on ', NOW(), ' - ', ?)"),
                    'updated_by' => $updatedBy,
                    'updated_at' => now()
                ], [$newStatus, $notes]);

            if ($updated) {
                // Get updated deposit with additional info
                $updatedDeposit = DB::table('room_booking_deposits as rbd')
                    ->join('lease_bookings as lb', 'rbd.lease_booking_id', '=', 'lb.id')
                    ->join('stock_sessions as ss', 'rbd.stock_session_id', '=', 'ss.id')
                    ->join('payment_modes as pm', 'rbd.payment_mode_id', '=', 'pm.id')
                    ->join('users as creator', 'rbd.created_by', '=', 'creator.id')
                    ->leftJoin('users as updater', 'rbd.updated_by', '=', 'updater.id')
                    ->select([
                        'rbd.id',
                        'rbd.lease_booking_id',
                        'rbd.stock_session_id',
                        'rbd.payment_mode_id',
                        'rbd.amount',
                        'rbd.description',
                        'rbd.status',
                        'rbd.created_at',
                        'rbd.updated_at',
                        'creator.first_name as created_by_name',
                        'creator.last_name as created_by_last_name',
                        'updater.first_name as updated_by_name',
                        'updater.last_name as updated_by_last_name',
                        'lb.reference as booking_reference',
                        'ss.stock_date as session_date',
                        'pm.name as payment_mode_name'
                    ])
                    ->where('rbd.id', $depositId)
                    ->first();

                return $this->sendResponse([
                    'status' => 100,
                    'message' => 'Deposit status updated successfully',
                    'deposit' => $updatedDeposit,
                    'previous_status' => $deposit->status,
                    'new_status' => $newStatus
                ], 'Deposit status updated successfully', 100);
            } else {
                return $this->sendResponse([
                    'status' => 500,
                    'message' => 'Failed to update deposit status'
                ], 'Failed to update deposit status', 500);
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
                'message' => 'Error updating deposit status',
                'error' => $e->getMessage()
            ], 'Error updating deposit status', 500);
        }
    }

    /**
     * Delete a deposit
     */
    public function destroy($id): JsonResponse
    {
        try {
            // Get the deposit
            $deposit = DB::table('room_booking_deposits')
                ->where('id', $id)
                ->first();

            if (!$deposit) {
                return $this->sendResponse([
                    'status' => 404,
                    'message' => 'Deposit not found'
                ], 'Deposit not found', 404);
            }

            // Check if deposit can be deleted (only pending deposits)
            if ($deposit->status !== 'pending') {
                return $this->sendResponse([
                    'status' => 400,
                    'message' => 'Only pending deposits can be deleted'
                ], 'Cannot delete non-pending deposit', 400);
            }

            // Delete the deposit
            $deleted = DB::table('room_booking_deposits')
                ->where('id', $id)
                ->delete();

            if ($deleted) {
                return $this->sendResponse([
                    'status' => 100,
                    'message' => 'Deposit deleted successfully',
                    'deleted_deposit_id' => $id
                ], 'Deposit deleted successfully', 100);
            } else {
                return $this->sendResponse([
                    'status' => 500,
                    'message' => 'Failed to delete deposit'
                ], 'Failed to delete deposit', 500);
            }

        } catch (\Exception $e) {
            return $this->sendResponse([
                'status' => 500,
                'message' => 'Error deleting deposit',
                'error' => $e->getMessage()
            ], 'Error deleting deposit', 500);
        }
    }

    /**
     * Get all deposits for a specific stock date with booking details
     */
    public function getDepositsByStockDate(Request $request): JsonResponse
    {
        try {
            // Validate request
            $request->validate([
                'stock_date' => 'required|date'
            ]);

            $stockDate = $request->stock_date;

            // Get stock session for the date (any store)
            $stockSession = DB::table('stock_sessions')
                ->where('stock_date', $stockDate)
                ->first();

            if (!$stockSession) {
                return $this->sendResponse([
                    'status' => 404,
                    'message' => 'No stock session found for the specified date'
                ], 'Stock session not found', 404);
            }

            // Get all deposits for the stock date with booking details
            $deposits = DB::table('room_booking_deposits as rbd')
                ->join('stock_sessions as ss', 'rbd.stock_session_id', '=', 'ss.id')
                ->join('lease_bookings as lb', 'rbd.lease_booking_id', '=', 'lb.id')
                ->join('lease_spaces as ls', 'lb.lease_space_id', '=', 'ls.id')
                ->join('customers as c', 'lb.customer_id', '=', 'c.id')
                ->join('service_centers as sc', 'lb.store_id', '=', 'sc.id')
                ->join('payment_modes as pm', 'rbd.payment_mode_id', '=', 'pm.id')
                ->join('users as creator', 'rbd.created_by', '=', 'creator.id')
                ->leftJoin('users as updater', 'rbd.updated_by', '=', 'updater.id')
                ->select([
                    // Deposit details
                    'rbd.id',
                    'rbd.lease_booking_id',
                    'rbd.stock_session_id',
                    'rbd.payment_mode_id',
                    'rbd.amount',
                    'rbd.description',
                    'rbd.status',
                    'rbd.created_at',
                    'rbd.updated_at',
                    
                    // Booking details
                    'lb.reference as booking_reference',
                    'lb.start_date',
                    'lb.end_date',
                    'lb.quantity',
                    'lb.total_price',
                    'lb.status as booking_status',
                    
                    // Customer details
                    'c.name as customer_name',
                    'c.phone as customer_phone',
                    'c.email as customer_email',
                    
                    // Room/Space details
                    'ls.name as lease_space_name',
                    'ls.description as space_description',
                    
                    // Store details
                    'sc.name as store_name',
                    
                    // Payment mode details
                    'pm.name as payment_mode_name',
                    
                    // User details
                    'creator.first_name as created_by_name',
                    'creator.last_name as created_by_last_name',
                    'updater.first_name as updated_by_name',
                    'updater.last_name as updated_by_last_name',
                    
                    // Session details
                    'ss.stock_date as session_date'
                ])
                ->where('ss.stock_date', $stockDate)
                ->orderBy('rbd.created_at', 'desc')
                ->get();

            // Calculate payment mode summaries
            $paymentModeSummaries = $deposits->groupBy('payment_mode_name')
                ->map(function ($group) {
                    return [
                        'payment_mode_name' => $group->first()->payment_mode_name,
                        'payment_mode_id' => $group->first()->payment_mode_id,
                        'total_amount' => $group->sum('amount'),
                        'count' => $group->count(),
                        'pending_amount' => $group->where('status', 'pending')->sum('amount'),
                        'allocated_amount' => $group->where('status', 'allocated')->sum('amount'),
                        'refunded_amount' => $group->where('status', 'refunded')->sum('amount')
                    ];
                })
                ->values();

            // Calculate overall summary
            $overallSummary = [
                'total_deposits' => $deposits->sum('amount'),
                'total_count' => $deposits->count(),
                'pending_deposits' => $deposits->where('status', 'pending')->sum('amount'),
                'allocated_deposits' => $deposits->where('status', 'allocated')->sum('amount'),
                'refunded_deposits' => $deposits->where('status', 'refunded')->sum('amount'),
                'unique_customers' => $deposits->unique('customer_name')->count(),
                'unique_bookings' => $deposits->unique('lease_booking_id')->count()
            ];

            // Get store information
            $storeInfo = DB::table('service_centers')
                ->where('id', $stockSession->store_id)
                ->select(['id', 'name'])
                ->first();

            return $this->sendResponse([
                'status' => 100,
                'message' => 'Deposits retrieved successfully',
                'stock_session_info' => [
                    'id' => $stockSession->id,
                    'stock_date' => $stockSession->stock_date,
                    'status' => $stockSession->status,
                    'store_id' => $stockSession->store_id
                ],
                'store_info' => $storeInfo,
                'deposits' => $deposits,
                'payment_mode_summaries' => $paymentModeSummaries,
                'overall_summary' => $overallSummary
            ], 'Deposits retrieved successfully', 100);

        } catch (\Illuminate\Validation\ValidationException $e) {
            return $this->sendResponse([
                'status' => 400,
                'message' => 'Validation failed',
                'errors' => $e->errors()
            ], 'Validation failed', 400);

        } catch (\Exception $e) {
            return $this->sendResponse([
                'status' => 500,
                'message' => 'Error retrieving deposits',
                'error' => $e->getMessage()
            ], 'Error retrieving deposits', 500);
        }
    }
} 