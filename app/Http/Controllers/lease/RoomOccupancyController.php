<?php

namespace App\Http\Controllers\lease;

use App\Http\Controllers\common\BaseController;
use App\Models\lease\RoomOccupancy;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class RoomOccupancyController extends BaseController
{
    private function syncFromRoomStatusUpdates(
        ?int $bookingId = null,
        ?int $leaseSpaceId = null,
        ?string $fromDate = null,
        ?string $toDate = null
    ): int {
        $actorId = auth()->id();

        $source = DB::table('room_status_updates as rsu')
            ->selectRaw(
                'DISTINCT rsu.lease_booking_id as booking_id,
                rsu.lease_space_id,
                DATE(rsu.status_date) as occupancy_date,
                1 as occupied_individuals,
                ? as created_by,
                ? as updated_by,
                NOW() as created_at,
                NOW() as updated_at',
                [$actorId, $actorId]
            )
            ->where('rsu.status', 'occupied')
            ->whereNotNull('rsu.lease_booking_id')
            ->whereNotNull('rsu.lease_space_id');

        if ($bookingId) {
            $source->where('rsu.lease_booking_id', $bookingId);
        }

        if ($leaseSpaceId) {
            $source->where('rsu.lease_space_id', $leaseSpaceId);
        }

        if ($fromDate) {
            $source->whereDate('rsu.status_date', '>=', $fromDate);
        }

        if ($toDate) {
            $source->whereDate('rsu.status_date', '<=', $toDate);
        }

        $source->whereNotExists(function ($query) {
            $query->select(DB::raw(1))
                ->from('room_occupancies as ro')
                ->whereColumn('ro.booking_id', 'rsu.lease_booking_id')
                ->whereColumn('ro.lease_space_id', 'rsu.lease_space_id')
                ->whereRaw('ro.occupancy_date = DATE(rsu.status_date)');
        });

        return DB::table('room_occupancies')->insertUsing([
            'booking_id',
            'lease_space_id',
            'occupancy_date',
            'occupied_individuals',
            'created_by',
            'updated_by',
            'created_at',
            'updated_at',
        ], $source);
    }

    public function sync(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'booking_id' => 'nullable|integer|exists:lease_bookings,id',
            'lease_space_id' => 'nullable|integer|exists:lease_spaces,id',
            'date' => 'nullable|date',
            'from_date' => 'nullable|date',
            'to_date' => 'nullable|date',
        ]);

        if (! empty($validated['date'])) {
            $validated['from_date'] = $validated['date'];
            $validated['to_date'] = $validated['date'];
        }

        if (! empty($validated['from_date']) && ! empty($validated['to_date']) && $validated['from_date'] > $validated['to_date']) {
            return $this->sendError('from_date cannot be greater than to_date', [], 422);
        }

        $inserted = $this->syncFromRoomStatusUpdates(
            $validated['booking_id'] ?? null,
            $validated['lease_space_id'] ?? null,
            $validated['from_date'] ?? null,
            $validated['to_date'] ?? null
        );

        return $this->sendResponse([
            'status' => 100,
            'inserted_records' => $inserted,
            'message' => 'Room occupancy sync completed successfully',
        ], 'Room occupancy sync completed successfully', 100);
    }

    public function index(Request $request): JsonResponse
    {
        $fromDate = $request->filled('date') ? $request->date : ($request->filled('from_date') ? $request->from_date : null);
        $toDate = $request->filled('date') ? $request->date : ($request->filled('to_date') ? $request->to_date : null);

        $this->syncFromRoomStatusUpdates(
            $request->filled('booking_id') ? (int) $request->booking_id : null,
            $request->filled('lease_space_id') ? (int) $request->lease_space_id : null,
            $fromDate,
            $toDate
        );

        $query = DB::table('room_occupancies as ro')
            ->join('lease_bookings as lb', 'ro.booking_id', '=', 'lb.id')
            ->join('lease_spaces as ls', 'ro.lease_space_id', '=', 'ls.id')
            ->leftJoin('customers as c', 'lb.customer_id', '=', 'c.id')
            ->select(
                'ro.*',
                'lb.reference as booking_reference',
                'lb.store_id',
                'ls.name as lease_space_name',
                'c.name as customer_name'
            )
            ->orderBy('ro.occupancy_date', 'desc')
            ->orderBy('ro.id', 'desc');

        if ($request->filled('booking_id')) {
            $query->where('ro.booking_id', $request->booking_id);
        }

        if ($request->filled('lease_space_id')) {
            $query->where('ro.lease_space_id', $request->lease_space_id);
        }

        if ($request->filled('date')) {
            $query->whereDate('ro.occupancy_date', $request->date);
        } elseif ($request->filled('from_date')) {
            $query->whereDate('ro.occupancy_date', '>=', $request->from_date);
        }

        if (! $request->filled('date') && $request->filled('to_date')) {
            $query->whereDate('ro.occupancy_date', '<=', $request->to_date);
        }

        $occupancies = $query->get();

        return $this->sendResponse([
            'status' => 100,
            'occupancies' => $occupancies,
            'message' => 'Room occupancies retrieved successfully',
        ], 'Room occupancies retrieved successfully', 100);
    }

    public function byBookingAndSpace($bookingId, $leaseSpaceId): JsonResponse
    {
        $this->syncFromRoomStatusUpdates((int) $bookingId, (int) $leaseSpaceId);

        $occupancies = DB::table('room_occupancies')
            ->where('booking_id', $bookingId)
            ->where('lease_space_id', $leaseSpaceId)
            ->orderBy('occupancy_date', 'asc')
            ->get();

        return $this->sendResponse([
            'status' => 100,
            'occupancies' => $occupancies,
            'message' => 'Room occupancies retrieved successfully',
        ], 'Room occupancies retrieved successfully', 100);
    }

    public function show($id): JsonResponse
    {
        $occupancy = RoomOccupancy::find($id);
        if (! $occupancy) {
            return $this->sendError('Room occupancy not found', [], 404);
        }

        return $this->sendResponse([
            'status' => 100,
            'occupancy' => $occupancy,
            'message' => 'Room occupancy retrieved successfully',
        ], 'Room occupancy retrieved successfully', 100);
    }

    public function storeOrUpdate(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'booking_id' => 'required|integer|exists:lease_bookings,id',
            'lease_space_id' => 'required|integer|exists:lease_spaces,id',
            'occupancy_date' => 'required|date',
            'occupied_individuals' => 'required|integer|min:1|max:2',
            'notes' => 'nullable|string|max:500',
        ]);

        $booking = DB::table('lease_bookings')
            ->where('id', $validated['booking_id'])
            ->first();

        if (! $booking) {
            return $this->sendError('Lease booking not found', [], 404);
        }

        if ((int) $booking->lease_space_id !== (int) $validated['lease_space_id']) {
            return $this->sendError('The selected lease space does not match the booking.', [], 422);
        }

        $this->syncFromRoomStatusUpdates(
            (int) $validated['booking_id'],
            (int) $validated['lease_space_id'],
            $validated['occupancy_date'],
            $validated['occupancy_date']
        );

        DB::beginTransaction();
        try {
            $existing = RoomOccupancy::query()
                ->where('booking_id', $validated['booking_id'])
                ->where('lease_space_id', $validated['lease_space_id'])
                ->whereDate('occupancy_date', $validated['occupancy_date'])
                ->first();

            if (! $existing) {
                DB::rollBack();

                return $this->sendError(
                    'No occupied room_status_updates record was found for this booking, lease space, and date.',
                    [],
                    422
                );
            }

            $existing->update([
                'occupied_individuals' => $validated['occupied_individuals'],
                'notes' => $validated['notes'] ?? null,
                'updated_by' => auth()->id(),
            ]);

            $occupancy = $existing->fresh();
            $message = 'Room occupancy updated successfully';

            DB::commit();

            return $this->sendResponse([
                'status' => 100,
                'occupancy' => $occupancy,
                'message' => $message,
            ], $message, 100);
        } catch (\Throwable $exception) {
            DB::rollBack();

            return $this->sendError('Failed to save room occupancy', [
                ['label' => 'error', 'value' => $exception->getMessage()],
            ], 500);
        }
    }

    public function destroy($id): JsonResponse
    {
        $occupancy = RoomOccupancy::find($id);
        if (! $occupancy) {
            return $this->sendError('Room occupancy not found', [], 404);
        }

        $occupancy->delete();

        return $this->sendResponse([
            'status' => 100,
            'message' => 'Room occupancy deleted successfully',
        ], 'Room occupancy deleted successfully', 100);
    }
}
