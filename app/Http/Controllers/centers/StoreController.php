<?php

namespace App\Http\Controllers\centers;

use App\Http\Controllers\common\BaseController;
use App\Models\auth\UserServiceCenter;
use App\Models\auth\UserStore;
use App\Models\DataValidation;
use App\Models\services\ServiceCenter;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;

class StoreController extends BaseController
{
    /**
     * Display a listing of the resource.
     *
     * @return JsonResponse
     */
    public function index(): JsonResponse
    {

        $stores = DB::table('service_centers')
//            join subscribers
            ->join('subscribers', 'subscribers.id', '=', 'service_centers.subscriber_id')
//            select s.*, sb.name as subscriber_name
            ->select('service_centers.*', 'subscribers.name as subscriber_name')
            ->get();

        return $this->sendResponse($stores, 'Stores retrieved successfully', 100);

    }
    public function subscriberStores($storeId): JsonResponse
    {
        $subscriber = DB::table('service_centers')->select('subscriber_id')->where('id','=',$storeId)->value('subscriber_id');

        $stores = DB::table('service_centers')
//            join subscribers
            ->join('subscribers', 'subscribers.id', '=', 'service_centers.subscriber_id')
//            select s.*, sb.name as subscriber_name
            ->select('service_centers.*', 'subscribers.name as subscriber_name')
            ->where('subscriber_id','=',$subscriber)
            ->get();

        return $this->sendResponse($stores, 'Stores retrieved successfully', 100);

    }
    public function storeSubscriber($storeId): JsonResponse
    {
        $subscribers = ServiceCenter::storeSubscriber($storeId);
//        $subscriber = DB::table('service_centers')->select('subscriber_id')->where('id','=',$storeId)->value('subscriber_id');
//
//        $subscribers = DB::table('subscribers')->where('id','=',$subscriber)->get();

        return $this->sendResponse($subscribers, 'Stores retrieved successfully', 100);

    }

    /**
     * Store a newly created resource in storage.
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function store(Request $request): JsonResponse
    {
        //Validate inputs using DataValidation model
        $validation = DataValidation::validate($request->all(), ['name' => 'required', 'physical_address' => 'required', 'postal_address' => 'required', 'phone' => 'required', 'email' => 'email', 'subscriber_id' => 'required', 'created_by' => 'required',]);
        //if not valid, return error messages
        if (!$validation['status']) {
            return $this->sendResponse($validation, 'Validation Error', 400);
        } else {
            //Create new Store using Store model
            $store = new ServiceCenter();
            $store->name = $request->name;
            $store->physical_address = $request->physical_address;
            $store->postal_address = $request->postal_address;
            $store->phone = $request->phone;
            $store->email = $request->email;
            $store->subscriber_id = $request->subscriber_id;

            try {
                if ($store->fill($request->all())->save()) {
                    $storeId = $store->id;
                    //            assign user store using user_store model
                    $userStore = new UserServiceCenter();
//            prepare details into a variable
                    $details = ['user_id' => $request->created_by, 'store_id' => $storeId, 'created_by' => $request->created_by,];
//            create user store record
                    $attempt = $userStore->assignStore($details);

                    return $this->sendResponse($store, 'Store created successfully', 100);
                } else {
                    return $this->sendResponse($store, 'Store creation failed', 400);
                }
            } catch (Exception $e) {
                return $this->sendResponse($e, 'Store creation failed', 400);
            }
        }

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
