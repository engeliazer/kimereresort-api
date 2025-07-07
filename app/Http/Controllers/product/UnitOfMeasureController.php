<?php

namespace App\Http\Controllers\product;

use App\Http\Controllers\common\BaseController;
use App\Models\product\UnitOfMeasure;
use Illuminate\Http\Request;

class UnitOfMeasureController extends BaseController
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        //get categories using store id
        $units = UnitOfMeasure::all();
        if ($units) {
            $result = ['status' => 101, 'message' => 'Units of Measure Retrieved Successfully', 'units' => $units];
            return $this->sendResponse($result, 'Units of Measure Retrieved Successfully', 201);
        }
        $result = ['status' => 103, 'message' => 'Error Retrieving Categories',];
        return $this->sendResponse($result, 'Error Retrieving Categories', 201);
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
