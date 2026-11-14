<?php

namespace App\Http\Controllers\product;

use App\Http\Controllers\common\BaseController;
use App\Models\common\Approval;
use App\Models\product\Product;
use App\Models\stock\StockMovement;
use App\Models\stock\StockRequisition;
use App\Models\stock\StockRequisitionDetail;
use Carbon\Carbon;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class StockRequisitionController extends BaseController
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        //
    }

    public function pendingStockRequisitions($storeId, $myRole): JsonResponse
    {
        // if my role is not in (7,12) select all stock requisitions where from_store_id is equal to storeId

        if ($myRole == 7) {
            $stockRequisitions = DB::table('vw_stock_requisitions')
//                ->where('to_store_id', '=', 2)
                ->whereIn('status', ['REVIEWED','INITIATED'])
                ->orderBy('id', 'desc')
                ->get();
        } else if ($myRole == 14) {
            $stockRequisitions = DB::table('vw_stock_requisitions')
//                ->where('to_store_id', '=', 2)
                ->whereIn('status', ['INITIATED'])
                ->orderBy('id', 'desc')
                ->get(); 
        } else if ($myRole == 12) {
            $stockRequisitions = DB::table('vw_stock_requisitions')
                ->whereNot('to_store_id', '=', 2)
                ->whereIn('status', ['INITIATED'])
                ->orderBy('id', 'desc')
                ->get();
        } else if ($myRole == 3 && $storeId == 2) {
            $stockRequisitions = DB::table('vw_stock_requisitions')
                ->where('to_store_id', '=', $storeId)
                ->whereIn('status', ['APPROVED'])
                ->orderBy('id', 'desc')
                ->get();
        } else {
            $stockRequisitions = DB::table('vw_stock_requisitions')
                ->where(function ($query) use ($storeId) {
                    $query->where(function ($subQuery) use ($storeId) {
                        $subQuery->where('from_store_id', $storeId)
                            ->where('status', '!=', 'APPROVED');
                    })->orWhere(function ($subQuery) use ($storeId) {
                        $subQuery->where('to_store_id', $storeId)
                            ->where('status', 'APPROVED');
                    });
                })
                ->orderBy('id', 'desc')
                ->get();


        }

        return $this->sendResponse(['stockRequisitions' => $stockRequisitions, 'status' => 100, 'message' => 'Success'], 'Stock requisitions retrieved successfully', 100);
    }

    public function processedStockRequisitions($storeId, $myRole): JsonResponse
    {
        // if my role is not in (7,12) select all stock requisitions where from_store_id is equal to storeId

        if ($myRole == 7) {
            $stockRequisitions = DB::table('vw_stock_requisitions')
                ->where('to_store_id', '=', 2)
                ->whereIn('status', ['PROCESSED'])
                ->orderBy('id', 'desc')
                ->get();
        } else if ($myRole == 12) {
            $stockRequisitions = DB::table('vw_stock_requisitions')
                ->whereNot('to_store_id', '=', 2)
                ->whereIn('status', ['PROCESSED'])
                ->orderBy('id', 'desc')
                ->get();
        } else if ($myRole == 3 && $storeId == 2) {
            $stockRequisitions = DB::table('vw_stock_requisitions')
                ->where('to_store_id', '=', $storeId)
                ->whereIn('status', ['PROCESSED'])
                ->orderBy('id', 'desc')
                ->get();
        } else {
            $stockRequisitions = DB::table('vw_stock_requisitions')
                ->where(function ($query) use ($storeId) {
                    $query->where(function ($subQuery) use ($storeId) {
                        $subQuery->where('from_store_id', $storeId)
                            ->where('status', '!=', 'PROCESSED');
                    })->orWhere(function ($subQuery) use ($storeId) {
                        $subQuery->where('to_store_id', $storeId)
                            ->where('status', 'PROCESSED');
                    });
                })
                ->orderBy('id', 'desc')
                ->get();


        }

        return $this->sendResponse(['stockRequisitions' => $stockRequisitions, 'status' => 100, 'message' => 'Success'], 'Stock requisitions retrieved successfully', 100);
    }

    public function approvedStockRequisitions($storeId, $myRole): JsonResponse
    {
        // if my role is not in (7,12) select all stock requisitions where from_store_id is equal to storeId

        if ($myRole == 7) {
            $stockRequisitions = DB::table('vw_stock_requisitions')
                ->where('to_store_id', '=', 2)
                ->whereIn('status', ['APPROVED'])
                ->orderBy('id', 'desc')
                ->get();
        } else if ($myRole == 12) {
            $stockRequisitions = DB::table('vw_stock_requisitions')
                ->whereNot('to_store_id', '=', 2)
                ->whereIn('status', ['APPROVED'])
                ->orderBy('id', 'desc')
                ->get();
        } else if ($myRole == 3 && $storeId == 2) {
            $stockRequisitions = DB::table('vw_stock_requisitions')
                ->where('to_store_id', '=', $storeId)
                ->whereIn('status', ['APPROVED'])
                ->orderBy('id', 'desc')
                ->get();
        } else {
            $stockRequisitions = DB::table('vw_stock_requisitions')
                ->where(function ($query) use ($storeId) {
                    $query->where(function ($subQuery) use ($storeId) {
                        $subQuery->where('from_store_id', $storeId)
                            ->where('status', '!=', 'APPROVED');
                    })->orWhere(function ($subQuery) use ($storeId) {
                        $subQuery->where('to_store_id', $storeId)
                            ->where('status', 'APPROVED');
                    });
                })
                ->orderBy('id', 'desc')
                ->get();


        }

        return $this->sendResponse(['stockRequisitions' => $stockRequisitions, 'status' => 100, 'message' => 'Success'], 'Stock requisitions retrieved successfully', 100);
    }

    public function stockRequisitionDetails($id): JsonResponse
    {
//        Get stock requisition summary using stock requisition id
        $stockRequisition = DB::table('vw_stock_requisitions')->where('id', '=', $id)->first();

//        Get Approvals
        $approvals = DB::table('vw_approvals')->where('process_id', '=', $id)->where('process_name', '=', 'STOCK REQUISITION')->get();

//        Get stock requisition details using stock requisition id
        $stockRequisitionDetails = DB::table('vw_stock_requisition_details')->where('stock_requisition_id', '=', $id)->get();

        return $this->sendResponse(['stockRequisitionSummary' => $stockRequisition, 'stockRequisitionDetails' => $stockRequisitionDetails, 'approvals' => $approvals, 'status' => 100, 'message' => 'Success'], 'Stock requisition details retrieved successfully', 100);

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
    public function store(Request $request)
    {
        //Create new stock requisition using StockRequisition model

//        Begin transaction
        DB::beginTransaction();
        $referenceNo = StockRequisition::getStockRequisitionReference($request->from_store_id, $request->to_store_id);
        $stockRequisition = new StockRequisition();
        $stockRequisition->from_store_id = $request->from_store_id;
        $stockRequisition->to_store_id = $request->to_store_id;
        $stockRequisition->reference_no = $referenceNo;
        $stockRequisition->amount = $request->amount;
        $stockRequisition->description = $request->description;
        $stockRequisition->status = 'INITIATED';
        $stockRequisition->created_by = $request->created_by;
        $stockRequisition->updated_by = $request->created_by;

        if ($stockRequisition->save()) {

            //Create stock requisition details using StockRequisitionDetail model

            $stockRequisitionId = $stockRequisition->id;
            $products = $request->products;
            foreach ($products as $product) {

//                Get pending stock requisitions
                $pending = DB::table('stock_requisition_details as srd')
                    ->join('stock_requisitions as s', 's.id', '=', 'srd.stock_requisition_id')
                    ->where('srd.product_id', '=', $product['product_id'])
                    ->where('s.to_store_id', '=', $request->to_store_id)
                    ->whereExists(function ($query) {
                        $query->select(DB::raw('status'))
                            ->from('stock_requisitions as sr')
                            ->whereColumn('sr.id', 'srd.stock_requisition_id')
                            ->whereNotIn('sr.status', ['PROCESSED', 'REJECTED', 'CANCELLED']);
                    })
                    ->sum('srd.quantity');

//                Get total quantity
                $totalQuantity = $pending + $product['quantity'];

//                Get total stock quantity
                $balance = DB::table('stock_statuses')
                    ->where('product_id', '=', $product['product_id'])
                    ->where('store_id', '=', $request->to_store_id)
                    ->value('quantity');

                if ($totalQuantity > $balance) {
                    $available = $balance - $pending;

//                   Return message
                    DB::rollBack();

                    $productName = DB::table('products')
                        ->where('id', '=', $product['product_id'])
                        ->value('name');

                    return $this->sendResponse(['status' => 103, 'message' => 'Insufficient Balance! You can request for only ' . $available . ' ' . $productName . ' from this store'], 'Stock requisition creation failed', 103);

                }


                $stockRequisitionDetail = new StockRequisitionDetail();
                $stockRequisitionDetail->stock_requisition_id = $stockRequisitionId;
                $stockRequisitionDetail->product_id = $product['product_id'];
                $stockRequisitionDetail->quantity = $product['quantity'];
                $stockRequisitionDetail->price = $product['price'];
                $stockRequisitionDetail->amount = $product['amount'];
                $stockRequisitionDetail->created_by = $request->created_by;
                $stockRequisitionDetail->updated_by = $request->created_by;

                if (!$stockRequisitionDetail->save()) {
                    DB::rollBack();
                    return $this->sendResponse(['status' => 103, 'message' => 'Stock requisition creation failed'], 'Stock requisition creation failed', 103);
                }
            }
            DB::commit();
            return $this->sendResponse(['status' => 101, 'message' => 'Stock requisition created successfully', 'id' => $stockRequisitionId], 'Stock requisition created successfully', 101);

        } else {
            DB::rollBack();
            return $this->sendResponse(['status' => 103, 'message' => 'Stock requisition creation failed'], 'Stock requisition creation failed', 103);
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
        //Edit the
    }

    public function editDetailItem(Request $request): JsonResponse
    {
        // Ensure that the required parameters are passed
        $request->validate([
            'id' => 'required|integer',
            'quantity' => 'required|numeric',
            'price' => 'required|numeric',
            'amount' => 'required|numeric',
            'updated_by' => 'required|integer',
        ]);

        DB::beginTransaction(); // Begin the transaction

        try {
            // Find the targeted row in StockRequisitionDetail by ID
            $itemDetailsModel = StockRequisitionDetail::find($request->id);

            if (!$itemDetailsModel) {
                throw new \Exception('Stock requisition detail not found.');
            }

            // Get the product name from the products table using product_id
            $product = Product::find($itemDetailsModel->product_id);
            $productName = $product ? $product->name : 'Unknown Product';

            // Store the old quantity to use in the description
            $oldQuantity = $itemDetailsModel->quantity;

            // Update the specific row
            $itemDetailsModel->quantity = $request->quantity;
            $itemDetailsModel->price = $request->price;
            $itemDetailsModel->amount = $request->amount;
            $itemDetailsModel->updated_by = $request->updated_by;

            if (!$itemDetailsModel->save()) {
                throw new \Exception('Failed to update StockRequisitionDetail.');
            }

            // After updating, calculate the new total amount
            $totalAmount = StockRequisitionDetail::where('stock_requisition_id', $itemDetailsModel->stock_requisition_id)->sum('amount');

            // Find the corresponding StockRequisition model
            $modelRequisition = StockRequisition::find($itemDetailsModel->stock_requisition_id);

            if (!$modelRequisition) {
                throw new \Exception('Stock requisition not found.');
            }

            // Update the requisition record with the new total amount
            $modelRequisition->amount = $totalAmount;
            $modelRequisition->updated_by = $request->updated_by;

            if (!$modelRequisition->save()) {
                throw new \Exception('Failed to update StockRequisition.');
            }

            // Construct the description for the approval log
            $description = "Product {$productName} was edited from quantity {$oldQuantity} to {$request->quantity}";

            // Log the approval action in the approval table
            $approvalDetails = [
                'store_id' => $modelRequisition->to_store_id,
                'process_name' => 'STOCK REQUISITION',
                'process_id' => $itemDetailsModel->stock_requisition_id,
                'description' => $description,
                'previous_status' => $modelRequisition->status,
                'status' => 'EDITED',
                'created_by' => $request->updated_by,
                'updated_by' => $request->updated_by
            ];

            $approval = new Approval();
            $approval->fill($approvalDetails);

            if (!$approval->save()) {
                throw new Exception('Failed to log approval.');
            }

            DB::commit(); // Commit the transaction

            return $this->sendResponse(['status' => 101, 'message' => 'Stock requisition updated and approval logged successfully'], 'Stock requisition updated and approval logged successfully', 101);

        } catch (Exception $e) {
            DB::rollBack(); // Rollback the transaction if something goes wrong
            return $this->sendResponse(['status' => 105, 'message' => $e->getMessage()], $e->getMessage(), 400);
        }
    }


    public function deleteDetailItem(Request $request): JsonResponse
    {
        // Ensure that the required parameters are passed
        $request->validate([
            'id' => 'required|integer',
            'updated_by' => 'required|integer',
            'status' => 'required|string', // Assuming status is part of the approval logging
        ]);

        DB::beginTransaction(); // Begin the transaction

        try {
            // Find the targeted row in StockRequisitionDetail by ID
            $itemDetailsModel = StockRequisitionDetail::find($request->id);

            if (!$itemDetailsModel) {
                throw new \Exception('Stock requisition detail not found.');
            }

            // Get the product name from the products table using product_id
            $product = Product::find($itemDetailsModel->product_id);
            $productName = $product ? $product->name : 'Unknown Product';

            // Store the old quantity to use in the description
            $oldQuantity = $itemDetailsModel->quantity;

            // Store the requisition ID to use for further queries
            $requisitionId = $itemDetailsModel->requisition_id;

            // Delete the specific row
            if (!$itemDetailsModel->delete()) {
                throw new \Exception('Failed to delete StockRequisitionDetail.');
            }

            // After deletion, calculate the new total amount for the requisition
            $totalAmount = StockRequisitionDetail::where('requisition_id', $requisitionId)->sum('amount');

            // Find the corresponding StockRequisition model
            $modelRequisition = StockRequisition::find($requisitionId);

            if (!$modelRequisition) {
                throw new \Exception('Stock requisition not found.');
            }

            // Update the requisition record with the new total amount after deletion
            $modelRequisition->amount = $totalAmount;
            $modelRequisition->updated_by = $request->updated_by;

            if (!$modelRequisition->save()) {
                throw new \Exception('Failed to update StockRequisition.');
            }

            // Construct the description for the approval log
            $description = "Product {$productName} was deleted, quantity {$oldQuantity}";

            // Log the approval action in the approval table
            $approvalDetails = [
                'store_id' => $modelRequisition->to_store_id,
                'process_name' => 'STOCK REQUISITION DELETED',
                'process_id' => $requisitionId,
                'description' => $description,
                'previous_status' => $modelRequisition->status,
                'status' => $request->status,
                'created_by' => $request->updated_by,
                'updated_by' => $request->updated_by
            ];

            $approval = new Approval();
            $approval->fill($approvalDetails);

            if (!$approval->save()) {
                throw new Exception('Failed to log approval.');
            }

            DB::commit(); // Commit the transaction

            return $this->sendResponse(['status' => 101, 'message' => 'Stock requisition detail deleted and approval logged successfully'], 'Stock requisition detail deleted and approval logged successfully', 101);

        } catch (Exception $e) {
            DB::rollBack(); // Rollback the transaction if something goes wrong
            return $this->sendResponse(['status' => 105, 'message' => $e->getMessage()], $e->getMessage(), 400);
        }
    }




    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id): JsonResponse
    {
        //Update stock requisition status using StockRequisition model

        DB::beginTransaction();
        $stockRequisition = StockRequisition::find($id);

        if (!$stockRequisition) {
            DB::rollBack();
            return $this->sendResponse(['status' => 103, 'message' => 'Stock requisition not found'], 'Stock requisition not found', 100);
        }

        // Determine approval step metadata (level_id, is_final, next_level_id)
        // The frontend sends: level_id and approval_process_id as process_id in the request
        $request->validate([
            'level_id'   => 'required|integer|min:1',
            'process_id' => 'required|integer|exists:approval_processes,id',
        ]);

        $currentStep = DB::table('approval_steps')
            ->where('process_id', $request->process_id)
            ->where('level_id', $request->level_id)
            ->where('is_active', true)
            ->first();

        if (!$currentStep) {
            DB::rollBack();
            return $this->sendResponse(
                [
                    'status'  => 103,
                    'message' => 'Approval step not found for given process and level',
                ],
                'Approval step not found for given process and level',
                400
            );
        }

        $isReturned = strtoupper((string) $request->status) === 'RETURNED';

        // Compute next_level_id: when RETURNED, next step is the *previous* level; otherwise the next level
        $nextLevelId = null;
        if ($isReturned) {
            $previousStep = DB::table('approval_steps')
                ->where('process_id', $request->process_id)
                ->where('is_active', true)
                ->where('level_id', '<', $currentStep->level_id)
                ->orderByDesc('level_id')
                ->first();
            $nextLevelId = $previousStep ? $previousStep->level_id : null;
        } else {
            if (!$currentStep->is_final) {
                $nextStep = DB::table('approval_steps')
                    ->where('process_id', $request->process_id)
                    ->where('is_active', true)
                    ->where('level_id', '>', $currentStep->level_id)
                    ->orderBy('level_id')
                    ->first();
                $nextLevelId = $nextStep ? $nextStep->level_id : null;
            }
        }

        $approvalDetails = [
            'store_id'       => $stockRequisition->to_store_id,
            'process_name'   => 'STOCK REQUISITION',
            // Business record id (stock_requisitions.id)
            'process_id'     => $id,
            'description'    => $request->description,
            'previous_status'=> $stockRequisition->status,
            'status'         => $request->status,
            'created_by'     => $request->updated_by,
            'updated_by'     => $request->updated_by,
            // Approval step tracking: when RETURNED, next_level_id is the previous step we sent back to
            'level_id'       => $currentStep->level_id,
            'is_final'       => $isReturned ? false : (bool) $currentStep->is_final,
            'next_level_id'  => $nextLevelId,
        ];

        $stockSessionId = DB::table('stock_sessions')
            ->whereNot('status', '=', 'VERIFIED')
            ->where('store_id', '=', $stockRequisition->to_store_id)
            ->first()
            ->id;
        $toStockSessionId = DB::table('stock_sessions')
            ->whereNot('status', '=', 'VERIFIED')
            ->where('store_id', '=', $stockRequisition->from_store_id)
            ->first()
            ->id;

        $updates = [
            'status' => $request->status,
            'stock_session_id' => $toStockSessionId,
            'updated_by' => $request->updated_by
        ];


        if ($stockRequisition->update($updates)) {

//            Save approval details using approval model
            $approval = new Approval();
            if ($approval->fill($approvalDetails)) {

                if ($approval->save()) {

                    if ($request->status == 'PROCESSED') {
                        $stockRequisitionDetails = StockRequisitionDetail::where('stock_requisition_id', $id)->get();
                        foreach ($stockRequisitionDetails as $stockRequisitionDetail) {
//                        Update stock movement
                            $date = Carbon::now();
                            $parsedDate = Carbon::parse($date);
//                        get stock session id

                            $details = [
                                'product_id' => $stockRequisitionDetail->product_id,
                                'from_store_id' => $stockRequisition->to_store_id,
                                'to_store_id' => $stockRequisition->from_store_id,
                                'quantity' => $stockRequisitionDetail->quantity,
                                'activity' => 'Stock Movement',
                                'description' => 'Approved stock requisition was issued',
                                'movement_date' => $parsedDate,
                                'created_by' => $request->updated_by,
                                'stock_session_id' => $stockSessionId,
                                'to_stock_session_id' => $toStockSessionId,
                            ];
//                            return $this->sendResponse($details, 'Stock movement Failed', 100);

                            if (!StockMovement::saveMovement($details, false, 'Stock Movement', 'Addition')) {
                                DB::rollBack();
                                return $this->sendResponse(['status' => 103, 'message' => 'Stock movement Failed'], 'Stock movement Failed', 100);
                            }
                        }
                        DB::commit();
                        return $this->sendResponse(['status' => 101, 'message' => 'Stock requisition updated successfully'], 'Stock requisition updated successfully', 101);
                    } else {
                        DB::commit();
                        return $this->sendResponse(['status' => 101, 'message' => 'Stock requisition updated successfully'], 'Stock requisition updated successfully', 101);
                    }
                } else {
                    DB::rollBack();
                    return $this->sendResponse(['status' => 103, 'message' => 'Stock requisition approvals details failed'], 'Stock requisition update failed', 103);
                }
            }
            DB::rollBack();
            return $this->sendResponse(['status' => 103, 'updates' => $updates, 'message' => 'Stock requisition approval details update failed'], 'Stock requisition update failed', 103);

        } else {
            DB::rollBack();
            return $this->sendResponse(['status' => 103, 'updates' => $updates, 'message' => 'Stock requisition approval update failed'], 'Stock requisition update failed', 103);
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
