<?php

namespace App\Http\Controllers\asset;

use App\Http\Controllers\common\BaseController;
use App\Models\assets\AssetBatch;
use App\Models\assets\AssetLocation;
use App\Models\DataValidation;
use Carbon\Carbon;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class AssetLocationController extends BaseController
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        //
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
    public function store(Request $request): JsonResponse
    {
        //Create function to store Lease type

        //Validate inputs using DataValidation model
        $validation = DataValidation::validate($request->all(), [
            'asset_batch_id' => 'required|integer',
            'service_center_id' => 'required|integer',
            'from_service_center_id' => 'required|integer',
            'store_id' => 'required|integer',
            'quantity' => 'required|numeric',
            'batch_reference' => 'required|string',
            'reason' => 'required|string',
            'asset_in' => 'required|numeric',
            'asset_out' => 'required|numeric',
            'created_by' => 'required|integer',
        ]);
//        if not valid, return error messages
        if (!$validation['status']) {
            return $this->sendResponse($validation, 'Validation Error', 400);
        } else {

            //Use model Scubscriber to create a new subscriber
            $leaveSpace = new AssetLocation();

            $batch_reference = $request->batch_reference;
            $location_reference = $batch_reference . '-' . AssetLocation::assetBatchLocationReference($request->batch_id, $request->store_id);
            $date = Carbon::now();
            $parsedDate = Carbon::parse($date);

            $attributes = [
                'asset_batch_id' => $request->asset_batch_id,
                'service_center_id' => $request->service_center_id,
                'from_service_center_id' => $request->from_service_center_id,
                'reference' => $location_reference,
                'movement_date' => $parsedDate,
                'store_id' => $request->store_id,
                'user_id' => $request->user_id,
                'quantity' => $request->quantity,
                'batch_reference' => $request->batch_reference,
                'reason' => $request->reason,
                'asset_in' => $request->asset_in,
                'asset_out' => $request->asset_out,
                'created_by' => $request->created_by,
            ];

            try {
                if (AssetLocation::createLocation($attributes)) {

                    $attributes = [
                        'asset_batch_id' => $request->asset_batch_id,
                        'service_center_id' => $request->from_service_center_id,
                        'from_service_center_id' => $request->from_service_center_id,
                        'reference' => $location_reference,
                        'movement_date' => $parsedDate,
                        'store_id' => $request->store_id,
                        'quantity' => $request->quantity,
                        'batch_reference' => $request->batch_reference,
                        'reason' => $request->reason,
                        'asset_in' => $request->asset_out,
                        'asset_out' => $request->asset_in,
                        'created_by' => $request->created_by,
                    ];

                    try {
                        if (AssetLocation::createLocation($attributes)) {
                            return $this->sendResponse([], 'Asset movement created successfully', 100);
                        } else {
                            return $this->sendResponse([], 'Asset movement creation failed', 400);
                        }
                    } catch (Exception $e) {
                        return $this->sendResponse($e->getMessage(), 'Asset movement creation failed', 400);
                    }
                } else {
                    return $this->sendResponse([], 'Asset movement creation failed', 400);
                }
            } catch (Exception $e) {
                return $this->sendResponse($e->getMessage(), 'Asset movement creation failed', 400);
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
        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        //
    }
}
