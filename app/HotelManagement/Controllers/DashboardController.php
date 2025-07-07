<?php

namespace App\HotelManagement\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use App\HotelManagement\Models\RoomStatus;

class DashboardController extends Controller
{
    /**
     * Get room status overview for a specific date
     */
    public function getRoomStatusOverview(Request $request)
    {
        $date = $request->query('date');
        
        if (!$date) {
            return response()->json([
                'status' => 102,
                'message' => 'Required parameters are missing'
            ], 400);
        }

        try {
            $date = Carbon::parse($date);
            
            if ($date->isFuture()) {
                return response()->json([
                    'status' => 202,
                    'message' => 'Cannot fetch data for future dates'
                ], 400);
            }

            // Get total rooms
            $totalRooms = DB::table('hm_rooms')->count();

            // Get status counts
            $statusCounts = DB::table('hm_room_status')
                ->where('session_date', $date->format('Y-m-d'))
                ->select('status', DB::raw('count(*) as count'))
                ->groupBy('status')
                ->get()
                ->pluck('count', 'status')
                ->toArray();

            // Initialize all statuses with 0
            $stats = array_fill_keys(RoomStatus::ROOM_STATUSES, 0);
            
            // Merge actual counts with initialized stats
            $stats = array_merge($stats, $statusCounts);

            // Calculate percentages
            $percentages = [];
            foreach ($stats as $status => $count) {
                $percentages[$status] = round(($count / $totalRooms) * 100, 1);
            }

            return response()->json([
                'status' => 100,
                'message' => 'Room status retrieved successfully',
                'data' => [
                    'total' => $totalRooms,
                    'stats' => $stats,
                    'percentages' => $percentages
                ]
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'status' => 201,
                'message' => 'Invalid date format. Use YYYY-MM-DD'
            ], 400);
        }
    }

    /**
     * Get room type statistics for a specific date
     */
    public function getRoomTypeStats(Request $request)
    {
        $date = $request->query('date');
        
        if (!$date) {
            return response()->json([
                'status' => 102,
                'message' => 'Required parameters are missing'
            ], 400);
        }

        try {
            $date = Carbon::parse($date);
            
            if ($date->isFuture()) {
                return response()->json([
                    'status' => 202,
                    'message' => 'Cannot fetch data for future dates'
                ], 400);
            }

            $stats = DB::table('hm_rooms as r')
                ->join('hm_room_types as rt', 'r.room_type_id', '=', 'rt.id')
                ->leftJoin('hm_room_status as rs', function($join) use ($date) {
                    $join->on('r.id', '=', 'rs.room_id')
                        ->where('rs.session_date', $date->format('Y-m-d'));
                })
                ->select(
                    'rt.name as type',
                    DB::raw('count(r.id) as total'),
                    DB::raw('sum(case when rs.status = "occupied" then 1 else 0 end) as occupied'),
                    DB::raw('sum(case when rs.status = "booked" then 1 else 0 end) as booked')
                )
                ->groupBy('rt.id', 'rt.name')
                ->get()
                ->map(function($item) {
                    $item->occupancyPercentage = round(
                        (($item->occupied + $item->booked) / $item->total) * 100, 
                        1
                    );
                    return $item;
                });

            return response()->json([
                'status' => 100,
                'message' => 'Room type statistics retrieved successfully',
                'data' => $stats
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'status' => 201,
                'message' => 'Invalid date format. Use YYYY-MM-DD'
            ], 400);
        }
    }

    /**
     * Get detailed room list with status and cleaning information
     */
    public function getRoomList(Request $request)
    {
        $date = $request->query('date');
        $status = $request->query('status');
        
        if (!$date) {
            return response()->json([
                'status' => 102,
                'message' => 'Required parameters are missing'
            ], 400);
        }

        if ($status && !in_array($status, RoomStatus::ROOM_STATUSES)) {
            return response()->json([
                'status' => 203,
                'message' => 'Invalid status filter'
            ], 400);
        }

        try {
            $date = Carbon::parse($date);
            
            if ($date->isFuture()) {
                return response()->json([
                    'status' => 202,
                    'message' => 'Cannot fetch data for future dates'
                ], 400);
            }

            $query = DB::table('hm_rooms as r')
                ->join('hm_room_types as rt', 'r.room_type_id', '=', 'rt.id')
                ->leftJoin('hm_room_status as rs', function($join) use ($date) {
                    $join->on('r.id', '=', 'rs.room_id')
                        ->where('rs.session_date', $date->format('Y-m-d'));
                })
                ->leftJoin('hm_room_maintenances as rm', function($join) use ($date) {
                    $join->on('r.id', '=', 'rm.room_id')
                        ->where('rm.session_date', $date->format('Y-m-d'));
                })
                ->select(
                    'r.id',
                    'r.room_number as number',
                    'rt.name as type',
                    'r.floor',
                    'rs.status',
                    DB::raw('case when rm.status = "cleaning" then true else false end as cleaningStatus'),
                    'rm.created_at as lastCleaned',
                    'r.notes'
                );

            if ($status) {
                $query->where('rs.status', $status);
            }

            $rooms = $query->get();

            return response()->json([
                'status' => 100,
                'message' => 'Room list retrieved successfully',
                'data' => $rooms
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'status' => 201,
                'message' => 'Invalid date format. Use YYYY-MM-DD'
            ], 400);
        }
    }
} 