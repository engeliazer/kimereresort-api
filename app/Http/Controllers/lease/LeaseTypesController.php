<?php

namespace App\Http\Controllers\lease;

use App\Http\Controllers\common\BaseController;
use App\Models\DataValidation;
use App\Models\lease\LeaseServiceType;
use Exception;
use Illuminate\Http\Request;

class LeaseTypesController extends BaseController
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        //get all lease types

        $leaseTypes = LeaseServiceType::all();

        return $this->sendResponse($leaseTypes, 'Lease types retrieved successfully', 100);

    }

    public function storeIndex($storeId,$category): \Illuminate\Http\JsonResponse
    {
        //get all lease types

        $leaseTypes = LeaseServiceType::where('store_id', $storeId)
            ->where('category',$category)
            ->get();

        return $this->sendResponse($leaseTypes, 'Lease types retrieved successfully', 100);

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
        $validation = DataValidation::validate($request->all(), ['name' => 'required', 'billing_type' => 'required|string', 'created_by' => 'required',]);
//        if not valid, return error messages
        if (!$validation['status']) {
            return $this->sendResponse($validation, 'Validation Error', 400);
        } else {

            //Use model Scubscriber to create a new subscriber
            $leaveTypes = new LeaseServiceType();

            $types = ['name' => $request->name, 'billing_type' => $request->billing_type, 'store_id' => $request->store_id, 'created_by' => $request->created_by,'category' => $request->category];

            $leaveTypes->fill($types);
            try {
                if ($leaveTypes->save()) {
                    return $this->sendResponse($leaveTypes, 'Lease type created successfully', 100);
                } else {
                    return $this->sendResponse($leaveTypes, 'Lease type creation failed', 400);
                }
            } catch (Exception $e) {
                return $this->sendResponse($e->getMessage(), 'Lease type creation failed', 400);
            }
        }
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

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        //Update lease type
        $cashFlow = LeaseServiceType::find($id);

        if ($cashFlow->update($request->except(['created_by', 'created_at']))) {
            $result = ['lease_serve_type' => $cashFlow, 'status' => 101, 'message' => 'Lease service type updated successfully'];
            return $this::sendResponse($result, 'Lease service type updated successfully', 100);
        } else {
            $result = ['lease_serve_type' => $cashFlow, 'status' => 101, 'message' => 'Lease service type update failed'];
            return $this::sendResponse($result, 'Lease service type update failed', 100);
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        //
    }
}
