<?php

namespace App\HotelManagement\Controllers;

use App\Http\Controllers\Controller;
use App\HotelManagement\Models\BookingModification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class BookingApprovalController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = BookingModification::with([
            'booking.room.roomType',
            'booking.details.room.roomType',
            'requester'
        ]);

        // Apply filters
        if ($request->has('status')) {
            $query->where('status', $request->status);
        } else {
            $query->where('status', 'requested');
        }

        if ($request->has('type')) {
            $query->where('modification_type', $request->type);
        }

        if ($request->has('from_date')) {
            $query->whereDate('requested_at', '>=', $request->from_date);
        }

        if ($request->has('to_date')) {
            $query->whereDate('requested_at', '<=', $request->to_date);
        }

        $approvals = $query->get();

        // Check if no approvals found
        if ($approvals->isEmpty()) {
            return response()->json([
                'status' => 100,
                'message' => 'No approval requests found',
                'data' => [],
                'debug' => [
                    'total_booking_modifications' => BookingModification::count(),
                    'requested_status_count' => BookingModification::where('status', 'requested')->count(),
                    'all_statuses' => BookingModification::select('status')->distinct()->pluck('status')
                ]
            ]);
        }

        $formattedApprovals = $approvals->map(function ($approval) {
            return [
                'id' => $approval->id,
                'booking_id' => $approval->booking_id,
                'modification_type' => $approval->modification_type,
                'old_room_id' => $approval->old_room_id,
                'new_room_id' => $approval->new_room_id,
                'old_rate' => $approval->old_rate,
                'new_rate' => $approval->new_rate,
                'base_rate' => $approval->base_rate,
                'price_difference' => $approval->price_difference,
                'rate_difference' => $approval->rate_difference,
                'discount_rate' => $approval->discount_rate,
                'requested_by' => [
                    'id' => $approval->requester->id,
                    'name' => trim($approval->requester->first_name . ' ' . $approval->requester->last_name)
                ],
                'requested_at' => $approval->requested_at,
                'status' => $approval->status,
                'comments' => $approval->comments,
                'booking' => $approval->booking ? [
                    'id' => $approval->booking->id,
                    'guest_name' => $approval->booking->guest_name,
                    'phone' => $approval->booking->phone,
                    'check_in' => $approval->booking->check_in->format('Y-m-d'),
                    'check_out' => $approval->booking->check_out->format('Y-m-d'),
                    'room' => $approval->booking->room ? [
                        'id' => $approval->booking->room->id,
                        'room_number' => $approval->booking->room->room_number,
                        'room_type' => $approval->booking->room->roomType ? $approval->booking->room->roomType->name : null
                    ] : null
                ] : null,
                'booking_details' => $approval->booking->details->map(function ($detail) {
                    return [
                        'id' => $detail->id,
                        'booking_date' => $detail->booking_date->format('Y-m-d'),
                        'status' => $detail->status,
                        'rate' => $detail->rate,
                        'base_rate' => $detail->base_rate
                    ];
                })
            ];
        });

        return response()->json([
            'status' => 100,
            'message' => 'Approvals retrieved successfully',
            'data' => $formattedApprovals
        ]);
    }

    public function show($id): JsonResponse
    {
        $approval = BookingModification::with([
            'booking.room.roomType',
            'booking.details.room.roomType',
            'requester'
        ])->find($id);

        if (!$approval) {
            return response()->json([
                'status' => 404,
                'message' => 'Approval request not found'
            ], 404);
        }

        $data = [
            'id' => $approval->id,
            'booking_id' => $approval->booking_id,
            'modification_type' => $approval->modification_type,
            'old_room_id' => $approval->old_room_id,
            'new_room_id' => $approval->new_room_id,
            'old_rate' => $approval->old_rate,
            'new_rate' => $approval->new_rate,
            'base_rate' => $approval->base_rate,
            'price_difference' => $approval->price_difference,
            'rate_difference' => $approval->rate_difference,
            'discount_rate' => $approval->discount_rate,
            'requested_by' => [
                'id' => $approval->requester->id,
                'name' => trim($approval->requester->first_name . ' ' . $approval->requester->last_name)
            ],
            'requested_at' => $approval->requested_at,
            'status' => $approval->status,
            'comments' => $approval->comments,
            'booking' => $approval->booking ? [
                'id' => $approval->booking->id,
                'guest_name' => $approval->booking->guest_name,
                'phone' => $approval->booking->phone,
                'check_in' => $approval->booking->check_in->format('Y-m-d'),
                'check_out' => $approval->booking->check_out->format('Y-m-d'),
                'room' => $approval->booking->room ? [
                    'id' => $approval->booking->room->id,
                    'room_number' => $approval->booking->room->room_number,
                    'room_type' => $approval->booking->room->roomType ? $approval->booking->room->roomType->name : null
                ] : null
            ] : null,
            'booking_details' => $approval->booking->details->map(function ($detail) {
                return [
                    'id' => $detail->id,
                    'booking_date' => $detail->booking_date->format('Y-m-d'),
                    'status' => $detail->status,
                    'rate' => $detail->rate,
                    'base_rate' => $detail->base_rate
                ];
            })
        ];

        return response()->json([
            'status' => 100,
            'message' => 'Approval details retrieved successfully',
            'data' => $data
        ]);
    }

    public function process(Request $request, $id): JsonResponse
    {
        $validated = $request->validate([
            'status' => 'required|in:approved,rejected,verified',
            'comments' => 'required_if:status,rejected|nullable|string'
        ]);

        $approval = BookingModification::with(['booking.details'])->find($id);

        if (!$approval) {
            return response()->json([
                'status' => 404,
                'message' => 'Approval request not found'
            ], 404);
        }

        if (!in_array($approval->status, ['requested', 'verified'])) {
            return response()->json([
                'status' => 422,
                'message' => 'This approval request has already been processed'
            ], 422);
        }

        DB::beginTransaction();
        try {
            // Update approval status
            $approval->update([
                'status' => $validated['status'],
                'comments' => $validated['comments']
            ]);

            if ($validated['status'] === 'approved' || $validated['status'] === 'verified') {
                // Handle different modification types
                switch ($approval->modification_type) {
                    case 'room_change':
                        // For room changes, only update room assignment and rate, preserve status
                        $approval->booking->details()
                            ->whereIn('id', $approval->booking_detail_ids)
                            ->update([
                                'room_id' => $approval->new_room_id,
                                'rate' => $approval->new_rate,
                                'base_rate' => $approval->base_rate,
                                'applied' => '1',
                                'applied_status' => $validated['status'],
                                'updated_by' => auth()->id()
                            ]);

                        // Update booking with new room and rate
                        $approval->booking->update([
                            'room_id' => $approval->new_room_id,
                            'rate' => $approval->new_rate,
                            'updated_by' => auth()->id()
                        ]);
                        break;

                    case 'checkin_cancellation':
                        // For check-in cancellations, update status to cancelled
                        $approval->booking->details()
                            ->whereIn('id', $approval->booking_detail_ids)
                            ->update([
                                'status' => 'cancelled',
                                'applied' => '1',
                                'applied_status' => $validated['status'],
                                'updated_by' => auth()->id()
                            ]);

                        // Check if all booking details are now cancelled
                        $remainingActiveDetails = $approval->booking->details()
                            ->whereNotIn('status', ['cancelled'])
                            ->count();

                        // Update booking status only if all details are cancelled
                        if ($remainingActiveDetails === 0) {
                            $approval->booking->update([
                                'status' => 'cancelled',
                                'cancelled_at' => now(),
                                'cancel_reason' => $approval->comments,
                                'updated_by' => auth()->id()
                            ]);
                        }
                        break;

                    case 'discounted_booking':
                        // For discounted bookings, update status to confirmed
                        $approval->booking->details()
                            ->whereIn('id', $approval->booking_detail_ids)
                            ->update([
                                'status' => 'confirmed',
                                'rate' => $approval->new_rate,
                                'base_rate' => $approval->base_rate,
                                'applied' => '1',
                                'applied_status' => $validated['status'],
                                'updated_by' => auth()->id()
                            ]);

                        // Update booking status
                        $approval->booking->update([
                            'status' => 'confirmed',
                            'rate' => $approval->new_rate,
                            'updated_by' => auth()->id()
                        ]);
                        break;

                    default:
                        // For other modification types, update status to confirmed
                $approval->booking->details()
                    ->whereIn('id', $approval->booking_detail_ids)
                    ->update([
                        'status' => 'confirmed',
                        'applied' => '1',
                        'applied_status' => $validated['status'],
                        'updated_by' => auth()->id()
                    ]);

                // Update booking status
                $approval->booking->update([
                    'status' => 'confirmed',
                    'updated_by' => auth()->id()
                ]);
                        break;
                }
            } else {
                // Handle rejection for all modification types
                $approval->booking->details()
                    ->whereIn('id', $approval->booking_detail_ids)
                    ->update([
                        'status' => 'cancelled',
                        'applied' => '0',
                        'applied_status' => 'rejected',
                        'comments' => $validated['comments'],
                        'updated_by' => auth()->id()
                    ]);

                // Update booking status
                $approval->booking->update([
                    'status' => 'cancelled',
                    'updated_by' => auth()->id()
                ]);
            }

            DB::commit();

            return response()->json([
                'status' => 100,
                'message' => 'Approval processed successfully',
                'data' => [
                    'id' => $approval->id,
                    'status' => $validated['status'],
                    'comments' => $validated['comments'],
                    'modification_type' => $approval->modification_type
                ]
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'status' => 500,
                'message' => 'An error occurred while processing the request',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function bulkProcess(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'ids' => 'required|array|min:1',
            'ids.*' => 'required|integer|exists:hm_booking_modifications,id',
            'status' => 'required|in:approved,rejected,verified',
            'comments' => 'required_if:status,rejected|nullable|string'
        ]);

        $successful = [];
        $failed = [];
        $errors = [];

        foreach ($validated['ids'] as $id) {
            try {
                $approval = BookingModification::with(['booking.details'])->find($id);

                if (!in_array($approval->status, ['requested', 'verified'])) {
                    $failed[] = $id;
                    $errors[$id] = 'Already processed';
                    continue;
                }

                DB::beginTransaction();

                // Update approval status
                $approval->update([
                    'status' => $validated['status'],
                    'comments' => $validated['comments']
                ]);

                if ($validated['status'] === 'approved' || $validated['status'] === 'verified') {
                    // Handle different modification types
                    switch ($approval->modification_type) {
                        case 'room_change':
                            // For room changes, only update room assignment and rate, preserve status
                            $approval->booking->details()
                                ->whereIn('id', $approval->booking_detail_ids)
                                ->update([
                                    'room_id' => $approval->new_room_id,
                                    'rate' => $approval->new_rate,
                                    'base_rate' => $approval->base_rate,
                                    'applied' => '1',
                                    'applied_status' => $validated['status'],
                                    'updated_by' => auth()->id()
                                ]);

                            // Update booking with new room and rate
                            $approval->booking->update([
                                'room_id' => $approval->new_room_id,
                                'rate' => $approval->new_rate,
                                'updated_by' => auth()->id()
                            ]);
                            break;

                        case 'checkin_cancellation':
                            // For check-in cancellations, update status to cancelled
                            $approval->booking->details()
                                ->whereIn('id', $approval->booking_detail_ids)
                                ->update([
                                    'status' => 'cancelled',
                                    'applied' => '1',
                                    'applied_status' => $validated['status'],
                                    'updated_by' => auth()->id()
                                ]);

                            // Check if all booking details are now cancelled
                            $remainingActiveDetails = $approval->booking->details()
                                ->whereNotIn('status', ['cancelled'])
                                ->count();

                            // Update booking status only if all details are cancelled
                            if ($remainingActiveDetails === 0) {
                                $approval->booking->update([
                                    'status' => 'cancelled',
                                    'cancelled_at' => now(),
                                    'cancel_reason' => $approval->comments,
                                    'updated_by' => auth()->id()
                                ]);
                            }
                            break;

                        case 'discounted_booking':
                            // For discounted bookings, update status to confirmed
                            $approval->booking->details()
                                ->whereIn('id', $approval->booking_detail_ids)
                                ->update([
                                    'status' => 'confirmed',
                                    'rate' => $approval->new_rate,
                                    'base_rate' => $approval->base_rate,
                                    'applied' => '1',
                                    'applied_status' => $validated['status'],
                                    'updated_by' => auth()->id()
                                ]);

                            // Update booking status
                            $approval->booking->update([
                                'status' => 'confirmed',
                                'rate' => $approval->new_rate,
                                'updated_by' => auth()->id()
                            ]);
                            break;

                        default:
                            // For other modification types, update status to confirmed
                    $approval->booking->details()
                        ->whereIn('id', $approval->booking_detail_ids)
                        ->update([
                            'status' => 'confirmed',
                            'applied' => '1',
                            'applied_status' => $validated['status'],
                            'updated_by' => auth()->id()
                        ]);

                    // Update booking status
                    $approval->booking->update([
                        'status' => 'confirmed',
                        'updated_by' => auth()->id()
                    ]);
                            break;
                    }
                } else {
                    // Handle rejection for all modification types
                    $approval->booking->details()
                        ->whereIn('id', $approval->booking_detail_ids)
                        ->update([
                            'status' => 'cancelled',
                            'applied' => '0',
                            'applied_status' => 'rejected',
                            'comments' => $validated['comments'],
                            'updated_by' => auth()->id()
                        ]);

                    // Update booking status
                    $approval->booking->update([
                        'status' => 'cancelled',
                        'updated_by' => auth()->id()
                    ]);
                }

                DB::commit();
                $successful[] = $id;
            } catch (\Exception $e) {
                DB::rollBack();
                $failed[] = $id;
                $errors[$id] = $e->getMessage();
            }
        }

        return response()->json([
            'status' => 100,
            'message' => 'Bulk processing completed',
            'data' => [
                'successful' => $successful,
                'failed' => $failed,
                'errors' => $errors,
                'summary' => [
                    'total' => count($validated['ids']),
                    'successful' => count($successful),
                    'failed' => count($failed)
                ]
            ]
        ]);
    }
} 