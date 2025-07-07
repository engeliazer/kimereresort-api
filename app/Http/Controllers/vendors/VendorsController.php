<?php

namespace App\Http\Controllers\vendors;

use App\Http\Controllers\common\BaseController;
use App\Models\services\ServiceCenter;
use App\Models\stores\Store;
use App\Models\subscriber\Subscriber;
use App\Models\vendor\Vendor;
use App\Models\vendors\Vendors;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;

class VendorsController extends BaseController
{
    /**
     * Display a listing of the resource.
     *
     * @return Response
     */
    public function index()
    {
        //Get
    }

//    get vendors per store

    public function vendorsPerStore($id): JsonResponse
    {
        //get vendors using store id
//        get subscriber using store id

        $store = ServiceCenter::find($id)->toArray();

        $vendors = DB::table('vendors')
            ->leftJoin('service_centers', 'service_centers.id', '=', 'vendors.store_id')
            ->leftJoin('subscribers', 'subscribers.id', '=', 'service_centers.subscriber_id')
            ->select('vendors.*')
            ->where(function($query) use ($store) {
                $query->where('subscribers.id', '=', $store['subscriber_id'])
                    ->orWhereNull('vendors.store_id');
            })
            ->get();
        if ($vendors) {
            $result = ['status' => 101, 'message' => 'Vendors Retrieved Successfully', 'vendors' => $vendors];
            return $this->sendResponse($result, 'Vendors Retrieved Successfully', 201);
        }
        $result = ['status' => 103, 'message' => 'Error Retrieving Vendors',];
        return $this->sendResponse($result, 'Error Retrieving Vendors', 201);
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return Response
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function store(Request $request): JsonResponse
    {
        //Create vendor using Vendor model

        $vendor = new Vendor();

//        get subscriber using store id

        $subscriber = ServiceCenter::find($request->store_id)->toArray();
        $subscriber_id = $subscriber['subscriber_id'];

//        prepare details into a variable
        $details = ['name' => $request->name, 'address' => $request->address, 'contact_person_name' => $request->contact_person_name, 'contact_person_phone' => $request->contact_person_phone, 'email' => $request->email, 'subscriber_id' => $subscriber_id, 'created_by' => $request->created_by, 'updated_by' => $request->updated_by,];

        $vendor->fill($details);
        if ($vendor->save()) {
            $result = ['status' => 100, 'message' => 'Vendor created successfully', 'data' => $vendor];
            return $this->sendResponse($result, 'Vendor created successfully',100);
        } else {
            $result = ['status' => 103, 'message' => 'Vendor creation failed', 'data' => null];
            return $this->sendResponse($result, 'Vendor creation failed',103);
        }
    }

    /**
     * Display the specified resource.
     *
     * @param int $id
     * @return Response
     */
    public function show($id)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param int $id
     * @return Response
     */
    public function edit($id)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     *
     * @param Request $request
     * @param int $id
     * @return Response
     */
    public function update(Request $request, $id)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param int $id
     * @return Response
     */
    public function destroy($id)
    {
        //
    }
}
