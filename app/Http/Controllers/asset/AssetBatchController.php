<?php

namespace App\Http\Controllers\asset;

use App\Http\Controllers\common\BaseController;
use App\Models\assets\AssetBatch;
use App\Models\assets\AssetCategory;
use App\Models\assets\AssetLocation;
use App\Models\DataValidation;
use Carbon\Carbon;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class AssetBatchController extends BaseController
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
            'asset_id' => 'required|integer',
            'value' => 'required|numeric',
            'purchase_date' => 'required',
            'quantity' => 'required|integer',
            'asset_reference' => 'required|string',
            'store_id' => 'required|integer',
            'location' => 'required|integer',
            'vendor_id' => 'required|integer',
            'created_by' => 'required|integer',
            'updated_by' => 'nullable|integer',
        ]);
//        if not valid, return error messages
        if (!$validation['status']) {
            return $this->sendResponse($validation, 'Validation Error', 400);
        } else {

            //Use model Scubscriber to create a new subscriber

            $batch_reference = $request->asset_reference.'-'.AssetBatch::assetBatchReference($request->asset_id,$request->store_id);
            $attributes = [
                'asset_id' => $request->asset_id,
                'value' => $request->value,
                'purchase_date' => $request->purchase_date,
                'quantity' => $request->quantity,
                'batch_reference' => $batch_reference,
                'store_id' => $request->store_id,
                'location' => $request->location,
                'vendor_id' => $request->vendor_id,
                'created_by' => $request->created_by,
                'updated_by' => $request->updated_by,
            ];

            try {
                $batch = AssetBatch::createBatch($attributes);
                if ($batch) {
                    $date = Carbon::now();
                    $parsedDate = Carbon::parse($date);
                    $location_reference =  $batch_reference . '-' . AssetLocation::assetBatchLocationReference($batch, $request->store_id);

                    $details = [
                        'asset_batch_id' => $batch,
                        'service_center_id' => $request->location,
                        'from_service_center_id' => $request->location,
                        'store_id' => $request->store_id,
                        'movement_date' => $parsedDate,
                        'reference' => $location_reference,
                        'quantity' => $request->quantity,
                        'reason' => 'New purchase',
                        'asset_in' => $request->quantity,
                        'asset_out' => 0,
                        'created_by' => $request->created_by,
                        'updated_by' => $request->updated_by,
                    ];

                    try {
                        if (AssetLocation::createLocation($details)) {
                            return $this->sendResponse([], 'Asset purchase created successfully', 100);
                        } else {
                            return $this->sendResponse([], 'Asset purchase creation failed', 400);
                        }
                    } catch (Exception $e) {
                        return $this->sendResponse($e->getMessage(), 'Asset purchase creation failed', 400);
                    }

                } else {
                    return $this->sendResponse([], 'Asset Batch creation failed', 400);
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
    public function update(Request $request, string $id): JsonResponse
    {
        //Update lease type
        $space = AssetBatch::find($id);

        if ($space->update($request->except(['created_by', 'created_at']))) {
            return $this::sendResponse([], 'Asset batch updated successfully', 100);
        } else {
            return $this::sendResponse([], 'Asset batch update failed', 100);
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
