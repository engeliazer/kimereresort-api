<?php

namespace App\Http\Controllers\customers;

use App\Http\Controllers\common\BaseController;
use App\Models\customers\Customers;
use App\Models\customers\CustomerServiceCenter;
use App\Models\DataValidation;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CustomersController extends BaseController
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

        $subscriber = DB::table('service_centers')->where('id', '=', $storeId)->first();
        $customers = DB::table('customers')
            ->join('service_centers', 'service_centers.id', '=', 'customers.store_id')
            ->join('companies', 'companies.id', '=', 'customers.company_id', 'left')
            ->where('service_centers.subscriber_id', '=', $subscriber->subscriber_id)
            ->select('customers.*', 'companies.name as company')
            ->get();
        $result = ['customers' => $customers, 'message' => 'Customer retrieved successfully', 'statusCode' => 100];

        return $this->sendResponse($result, 'Customers retrieved successfully', 100);

    }

    public function customerServiceCenters($customerId): JsonResponse
    {
        //get all lease types

        $centers = DB::table('customer_service_centers')
            ->join('customers', 'customers.id', '=', 'customer_service_centers.customer_id')
            ->join('service_centers', 'service_centers.id', '=', 'customer_service_centers.store_id')
            ->select('service_centers.name as center', 'customer_service_centers.*')
            ->where('customer_service_centers.customer_id', '=', $customerId)
            ->get();
        return $this->sendResponse($centers, 'Customers retrieved successfully', 100);

    }

    public function companyCustomers($companyId): JsonResponse
    {
        //get all lease types

        $centers = DB::table('customers')
            ->where('company_id', '=', $companyId)
            ->get();
        $result = ['customers' => $centers, 'message' => 'Customer retrieved successfully', 'statusCode' => 100];
        return $this->sendResponse($result, 'Customers retrieved successfully', 100);

    }
    public function customerPortfolio($id,$type): JsonResponse
    {
        //get all lease types

        if ($type == 'company')
            $portfolio = DB::table('vw_company_portfolio')
                ->where('company_id', '=', $id)
                ->get();
        else {
            $portfolio = DB::table('vw_customer_portfolio')
                ->where('customer_id', '=', $id)
                ->get();
        }

        $result = ['portfolio' => $portfolio, 'message' => 'Customer retrieved successfully', 'statusCode' => 100];
        return $this->sendResponse($result, 'Customers retrieved successfully', 100);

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
        $validation = DataValidation::validate($request->all(), ['name' => 'required', 'phone' => 'required|string', 'created_by' => 'required',]);
//        if not valid, return error messages
        if (!$validation['status']) {
            return $this->sendResponse($validation, 'Validation Error', 400);
        } else {

            //Use model Scubscriber to create a new subscriber
            $customer = new Customers();

            $details = [
                'name' => $request->name,
                'company' => $request->company,
                'address' => $request->address,
                'email' => $request->email,
                'phone' => $request->phone,
                'store_id' => $request->store_id,
                'company_id' => $request->company_id,
                'created_by' => $request->created_by,
                'updated_by' => $request->created_by,
            ];

            $customer->fill($details);
            try {
                if ($customer->save()) {

                    //Keep service center history
                    $center = new CustomerServiceCenter();

                    try {
                        $centers = [
                            'customer_id' => $customer->id,
                            'store_id' => $request->store_id,
                            'description' => $request->description,
                            'created_by' => $request->created_by,
                            'updated_by' => $request->created_by
                        ];

                        $center->fill($centers)->save();
                    } catch (Exception $ex) {
                        $result = ['message' => $ex->getMessage(), 'status' => 105];
                        return $this->sendResponse( $result,'Failed to create customer service center.', 500);

                    } 

                    $result = ['customers' => $customer, 'message' => 'Customer created successfully', 'status' => 101];
                    return $this->sendResponse($result, 'Customer created successfully', 101);
                } else {
                    return $this->sendResponse($customer, 'Customer creation failed', 400);
                }
            } catch (Exception $e) {
                $result = ['message' => $e->getMessage(), 'status' => 105];

                return $this->sendResponse($result,'Failed to create customer service center.', 500);
            }
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id): JsonResponse
    {
        $customers = Customers::find($id);
        $result = ['customer' => $customers, 'message' => 'Customer retrieved successfully', 'statusCode' => 100];

        return $this->sendResponse($result, 'Customers retrieved successfully', 100);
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
        $customer = Customers::find($id);

        if ($customer->update($request->except(['created_by', 'created_at']))) {
            $result = ['customers' => $customer, 'status' => 101, 'message' => 'Customer updated successfully'];
            return $this::sendResponse($result, 'Customer updated successfully', 100);
        } else {
            $result = ['customers' => $customer, 'status' => 101, 'message' => 'Lease service type update failed'];
            return $this::sendResponse($result, 'Customer update failed', 100);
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
