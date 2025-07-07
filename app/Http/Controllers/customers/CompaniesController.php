<?php

namespace App\Http\Controllers\customers;

use App\Http\Controllers\common\BaseController;
use App\Models\customers\Companies;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CompaniesController extends BaseController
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
//get subscriber id
        $subscriber = DB::table('service_centers')->where('id', '=', $storeId)->first();
        $companies = DB::table('companies')
            ->join('service_centers', 'service_centers.id', '=', 'companies.store_id')
            ->where('service_centers.subscriber_id', '=', $subscriber->subscriber_id)
            ->select('companies.*')
            ->get();
        $result = ['companies' => $companies, 'message' => 'Customer retrieved successfully', 'statusCode' => 100];

        return $this->sendResponse($result, 'Customers retrieved successfully', 100);

    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request): JsonResponse
    {
        //Create a new company using the request data and Companies model
        $model = new Companies();
        $details = [
            'store_id' => $request->storeId,
            'name' => $request->name,
            'address' => $request->address,
            'phone' => $request->phone,
            'email' => $request->email,
            'contact_person_name' => $request->contactPersonName,
            'contact_person_phone' => $request->contactPersonPhone,
            'contact_person_email' => $request->contactPersonEmail,
            'created_by' => $request->created_by
        ];

        if ($model->create($details)) {
            return $this->sendResponse(['status' => 100, 'message' => 'Company created successfully'], 'Company created successfully', 100);
        } else {
            return $this->sendError('Company creation failed', [], 101);
        }

    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        //
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        //get company details using the id and Companies model
        $company = Companies::find($id);
        if ($company) {
            return $this->sendResponse(['status' => 100, 'message' => 'Company retrieved successfully', 'company' => $company], 'Company retrieved successfully', 100);
        } else {
            return $this->sendError('Company not found', [], 101);
        }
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
        //Update companies using the request data and Companies model

        $model = Companies::find($id);
        $details = $request->all();

//        update except store_id and created_by
        unset($details['store_id']);
        unset($details['created_by']);

        if ($model->update($details)) {
            return $this->sendResponse(['status' => 100, 'message' => 'Company updated successfully'], 'Company updated successfully', 100);
        } else {
            return $this->sendError('Company update failed', [], 101);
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
