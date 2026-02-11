<?php

namespace App\Http\Controllers\lease;

use App\Http\Controllers\common\BaseController;
use App\Http\Controllers\Controller;
use App\Models\DataValidation;
use App\Models\lease\LeaseServiceType;
use App\Models\lease\LeaseSpace;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class LeaseSpacesController extends BaseController
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        //
    }

    public function storeIndex($storeId,$category): \Illuminate\Http\JsonResponse
    {
        //get all lease types

        $leaseTypes = DB::table('lease_spaces')
            ->join('lease_service_types', 'lease_spaces.lease_service_type_id', '=', 'lease_service_types.id',)
            ->where('lease_spaces.store_id','=',$storeId)
            ->where('lease_service_types.category','=',$category)
            ->select('lease_service_types.name as lease_type','lease_service_types.billing_type', 'lease_spaces.*')
            ->orderBy('lease_spaces.name')
            ->get();

        return $this->sendResponse($leaseTypes, 'Lease spaces retrieved successfully', 100);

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
    public function store(Request $request): \Illuminate\Http\JsonResponse
    {
        //Create function to store Lease type

        //Validate inputs using DataValidation model
        $validation = DataValidation::validate($request->all(), ['name' => 'required', 'rate' => 'required|integer', 'description' => 'required|string', 'created_by' => 'required', 'store_id' => 'required|integer', 'lease_service_type_id' => 'required|integer']);
//        if not valid, return error messages
        if (!$validation['status']) {
            return $this->sendResponse($validation, 'Validation Error', 400);
        } else {

            //Use model Scubscriber to create a new subscriber
            $leaveSpace = new LeaseSpace();

            $types = ['name' => $request->name, 'rate' => $request->rate, 'description' => $request->description, 'store_id' => $request->store_id, 'lease_service_type_id' => $request->lease_service_type_id, 'created_by' => $request->created_by];

            $leaveSpace->fill($types);
            try {
                if ($leaveSpace->save()) {
                    return $this->sendResponse($leaveSpace, 'Lease space created successfully', 100);
                } else {
                    return $this->sendResponse($leaveSpace, 'Lease space creation failed', 400);
                }
            } catch (Exception $e) {
                return $this->sendResponse($e->getMessage(), 'Lease space creation failed', 400);
            }
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id): \Illuminate\Http\JsonResponse
    {
//        $leaseSpace = LeaseSpace::find($id);
        $leaseSpace = DB::table('lease_spaces')
            ->join('lease_service_types','lease_service_types.id','=','lease_spaces.lease_service_type_id')
            ->where('lease_spaces.id','=',$id)
            ->select('lease_spaces.*','lease_service_types.billing_type','lease_service_types.name as lease_type')
            ->first();
        $result = ['lease_space' => $leaseSpace,'message' => 'Lease space retrieved successfully','statusCode' => 100];

        return $this->sendResponse($result, 'Lease space retrieved successfully', 100);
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
    public function update(Request $request, string $id): \Illuminate\Http\JsonResponse
    {
        //Update lease type
        $space = LeaseSpace::find($id);

        if ($space->update($request->except(['created_by', 'created_at']))) {
            $result = ['lease_space' => $space, 'status' => 101, 'message' => 'Lease space updated successfully'];
            return $this::sendResponse($result, 'Lease service type updated successfully', 100);
        } else {
            $result = ['lease_space' => $space, 'status' => 101, 'message' => 'Lease space update failed'];
            return $this::sendResponse($result, 'Lease space update failed', 100);
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        // Delete a single lease space and all related data safely
        try {
            DB::beginTransaction();

            $space = LeaseSpace::find($id);
            if (!$space) {
                DB::rollBack();
                return $this->sendResponse(
                    ['status' => 103, 'message' => 'Lease space not found'],
                    'Lease space not found',
                    100
                );
            }

            // Delete dependent records referencing this space
            DB::table('lease_space_daily_statuses')
                ->where('lease_space_id', $id)
                ->delete();

            DB::table('leases')
                ->where('lease_space_id', $id)
                ->delete();

            DB::table('lease_bookings')
                ->where('lease_space_id', $id)
                ->delete();

            // Finally delete the space itself
            $space->delete();

            DB::commit();

            return $this->sendResponse(
                ['status' => 100, 'message' => 'Lease space and related records deleted successfully'],
                'Lease space and related records deleted successfully',
                100
            );
        } catch (Exception $e) {
            DB::rollBack();

            return $this->sendResponse(
                ['status' => 105, 'message' => $e->getMessage()],
                'Lease space delete failed',
                400
            );
        }
    }
}
