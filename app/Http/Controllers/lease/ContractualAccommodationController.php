<?php

namespace App\Http\Controllers\lease;

use App\Http\Controllers\common\BaseController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ContractualAccommodationController extends BaseController
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        //
    }

    public function storeIndex($storeId)
    {
        //Get Store Contractual Accommodation
        $subscriber = DB::table('service_centers')->where('id', '=', $storeId)->first();
        $contractualAccommodation = DB::table('contractual_accommodations')
            ->join('service_centers', 'service_centers.id', '=', 'contractual_accommodations.store_id')
            ->join('companies', 'companies.id', '=', 'contractual_accommodations.company_id')
            ->where('service_centers.subscriber_id', '=', $subscriber->subscriber_id)
            ->select('contractual_accommodations.*', 'companies.name as company')
            ->get();

        $result = ['contractual_accommodation' => $contractualAccommodation, 'message' => 'Contractual Accommodation retrieved successfully', 'statusCode' => 100];
        return $this->sendResponse($result, 'Contractual Accommodation retrieved successfully', 100);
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
        //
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
