<?php

namespace App\Http\Controllers\asset;

use App\Http\Controllers\common\BaseController;
use App\Models\assets\Asset;
use App\Models\assets\AssetBatch;
use App\Models\assets\AssetDepreciation;
use App\Models\assets\AssetLocation;
use App\Models\DataValidation;
use Carbon\Carbon;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AssetController extends BaseController
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        //
    }

    public function storeIndex($storeId): JsonResponse
    {
        //get all lease types

        $leaseTypes = DB::table('assets')
            ->where('assets.store_id', '=', $storeId)
            ->join('asset_categories', 'asset_categories.id', '=', 'assets.category_id')
            ->join('service_centers', 'service_centers.id', '=', 'assets.store_id')
            ->select('assets.*', 'asset_categories.name as asset_type', 'service_centers.name as location')
            ->get();

        return $this->sendResponse($leaseTypes, 'Assets retrieved successfully', 100);

    }
    public function searchStoreAsset($storeId,$searchItem): JsonResponse
    {
        //get all lease types

        $leaseTypes = DB::table('assets')
            ->where('assets.store_id', '=', $storeId)
            ->where(function ($query) use ($searchItem) {
                $query->where('assets.reference', 'like', '%' . $searchItem . '%')
                    ->orWhere('assets.name', 'like', '%' . $searchItem . '%')
                    ->orWhere('asset_categories.name', 'like', '%' . $searchItem . '%');
            })
            ->join('asset_categories', 'asset_categories.id', '=', 'assets.category_id')
            ->join('service_centers', 'service_centers.id', '=', 'assets.store_id')
            ->select('assets.*', 'asset_categories.name as asset_type', 'service_centers.name as location')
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

    public function assetSummary($id): JsonResponse
    {
        $summary = Asset::assetSummary($id);
        $result = ['asset_summary' => $summary, 'status' => 101, 'message' => 'Asset summary retrieved successfully'];
        return $this::sendResponse($result, 'Asset summary retrieved successfully', 100);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request): JsonResponse
    {
        //Create function to store Lease type

        //Validate inputs using DataValidation model
        $validation = DataValidation::validate($request->all(), [
            'name' => 'required|string',
            'description' => 'required|string',
            'category_id' => 'required|integer',
            'value' => 'required|numeric',
            'purchase_date' => 'required',
            'store_id' => 'required|integer',
            'created_by' => 'required|integer',
            'updated_by' => 'nullable',
        ]);
//        if not valid, return error messages
        if (!$validation['status']) {
            return $this->sendResponse($validation, 'Validation Error', 400);
        } else {

            //Use model Scubscriber to create a new subscriber
            $asset = new Asset();

            $asset_reference = Asset::assetReference($request->category_id, $request->store_id);

            $types = [
                'name' => $request->name,
                'description' => $request->description,
                'reference' => $asset_reference,
                'category_id' => $request->category_id,
                'value' => $request->value,
                'purchase_date' => $request->purchase_date,
                'store_id' => $request->store_id,
                'created_by' => $request->created_by,
                'updated_by' => $request->updated_by,
            ];

            $asset->fill($types);
            try {
                if ($asset->save()) {

                    $batch_reference = AssetBatch::assetBatchReference($asset->id, $request->store_id);

                    $attributes = [
                        'asset_id' => $asset->id,
                        'value' => $request->value,
                        'purchase_date' => $request->purchase_date,
                        'quantity' => $request->quantity,
                        'batch_reference' => $asset_reference . '-' . $batch_reference,
                        'store_id' => $request->store_id,
                        'location' => $request->location,
                        'vendor_id' => 2,//$request->vendor_id,
                        'created_by' => $request->created_by,
                        'updated_by' => $request->updated_by,
                    ];

                    try {
                        $batch_id = AssetBatch::createBatch($attributes);
                        if ($batch_id) {

                            $date = Carbon::now();
                            $parsedDate = Carbon::parse($date);
                            $location_reference = $asset_reference . '-' . $batch_reference . '-' . AssetLocation::assetBatchLocationReference($batch_id, $request->store_id);

                            $details = [
                                'asset_batch_id' => $batch_id,
                                'service_center_id' => $request->location,
                                'from_service_center_id' => $request->location,
                                'store_id' => $request->store_id,
                                'movement_date' => $date,
                                'reference' => $location_reference,
                                'quantity' => $request->quantity,
                                'reason' => 'Initial purchase',
                                'asset_in' => $request->quantity,
                                'asset_out' => 0,
                                'created_by' => $request->created_by,
                                'updated_by' => $request->updated_by,
                            ];

                            try {
                                if (AssetLocation::createLocation($details)) {
                                    return $this->sendResponse([], 'Asset created successfully', 100);
                                } else {
                                    return $this->sendResponse([], 'Asset creation failed', 400);
                                }
                            } catch (Exception $e) {
                                return $this->sendResponse($e->getMessage(), 'Asset Category creation failed', 400);
                            }


                        } else {
                            return $this->sendResponse([], 'Asset Batch creation failed', 400);
                        }
                    } catch (Exception $e) {
                        return $this->sendResponse($e->getMessage(), 'Asset Category creation failed', 400);
                    }

//                    return $this->sendResponse($leaveSpace, 'Asset created successfully', 100);
                } else {
                    return $this->sendResponse($asset, 'Asset creation failed', 400);
                }
            } catch (Exception $e) {
                return $this->sendResponse($e->getMessage(), 'Asset creation failed', 400);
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
        $space = Asset::find($id);

        if ($space->update($request->except(['created_by', 'created_at']))) {
            $result = ['asset' => $space, 'status' => 101, 'message' => 'Asset updated successfully'];
            return $this::sendResponse($result, 'Asset updated successfully', 100);
        } else {
            $result = ['asset' => $space, 'status' => 101, 'message' => 'Asset update failed'];
            return $this::sendResponse($result, 'Asset update failed', 100);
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
