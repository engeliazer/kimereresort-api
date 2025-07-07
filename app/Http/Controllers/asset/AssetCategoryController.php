<?php

namespace App\Http\Controllers\asset;

use App\Http\Controllers\common\BaseController;
use App\Models\assets\AssetCategory;
use App\Models\DataValidation;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AssetCategoryController extends BaseController
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        //
    }
    public function storeIndex($storeId): \Illuminate\Http\JsonResponse
    {
        //get all lease types

        $leaseTypes = DB::table('asset_categories')
            ->where('asset_categories.store_id','=',$storeId)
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
        $validation = DataValidation::validate($request->all(), ['name' => 'required', 'description' => 'required|string', 'created_by' => 'required', 'store_id' => 'required|integer','depreciation_rate' => 'required|numeric']);
//        if not valid, return error messages
        if (!$validation['status']) {
            return $this->sendResponse($validation, 'Validation Error', 400);
        } else {

            //Use model Scubscriber to create a new subscriber
            $leaveSpace = new AssetCategory();

            $types = [
                'name' => $request->name,
                'description' => $request->description,
                'depreciation_rate' => $request->depreciation_rate,
                'store_id' => $request->store_id,
                'created_by' => $request->created_by,
                'updated_by' => $request->created_by
            ];

            $leaveSpace->fill($types);
            try {
                if ($leaveSpace->save()) {
                    return $this->sendResponse($leaveSpace, 'Asset Category created successfully', 100);
                } else {
                    return $this->sendResponse($leaveSpace, 'Asset Category creation failed', 400);
                }
            } catch (Exception $e) {
                return $this->sendResponse($e->getMessage(), 'Asset Category creation failed', 400);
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
    public function update(Request $request, string $id): \Illuminate\Http\JsonResponse
    {
        //Update lease type
        $space = AssetCategory::find($id);

        if ($space->update($request->except(['created_by', 'created_at']))) {
            $result = ['asset_category' => $space, 'status' => 101, 'message' => 'Asset Category updated successfully'];
            return $this::sendResponse($result, 'Asset Category type updated successfully', 100);
        } else {
            $result = ['asset_category' => $space, 'status' => 101, 'message' => 'Asset Category update failed'];
            return $this::sendResponse($result, 'Asset Category update failed', 100);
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
