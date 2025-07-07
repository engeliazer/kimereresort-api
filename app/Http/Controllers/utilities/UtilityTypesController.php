<?php

namespace App\Http\Controllers\utilities;

use App\Http\Controllers\common\BaseController;
use App\Models\utilities\UtilityTypes;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;

class UtilityTypesController extends BaseController
{
    /**
     * Display a listing of the resource.
     *
     * @return Response
     */
    public function index()
    {
        //
    }

//    get store utilities by utility type
    public function storeTypes($id): JsonResponse
    {
//        Get utility types where store_id = $id
        $utilities = UtilityTypes::join('stores', 'utility_types.store_id', '=', 'stores.id')->join('users', 'utility_types.created_by', '=', 'users.id')->where('utility_types.store_id', '=', $id)->select('utility_types.*', 'stores.name as store_name', DB::raw("CONCAT(users.first_name,' ',users.last_name)  AS created_by"))->get();

        return $this->sendResponse($utilities, 'Utilities retrieved successfully.', 100);
    }
    public function utilityTypes($id): JsonResponse
    {
//        Get subscriber id
        $subscriber_id = DB::table('service_centers')->where('id', '=', $id)->value('subscriber_id');
//        Get utility types where store_id = $id
        $utilities = UtilityTypes::join('service_centers as stores', 'utility_types.store_id', '=', 'stores.id')
            ->join('users', 'utility_types.created_by', '=', 'users.id')
            ->where('stores.subscriber_id', '=', $subscriber_id)
            ->select('utility_types.*', 'stores.name as store_name', DB::raw("CONCAT(users.first_name,' ',users.last_name)  AS created_by"))
            ->get();

        return $this->sendResponse($utilities, 'Utilities retrieved successfully.', 100);
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function store(Request $request): JsonResponse
    {
        //create utility type
        $utility_type = UtilityTypes::create(['name' => $request->name, 'store_id' => $request->store_id, 'recurring' => $request->recurring, 'created_by' => $request->created_by, 'updated_by' => $request->updated_by,]);

//        prepare result

        $result = ['status' => 100, 'message' => 'Utility type created successfully.', 'data' => $utility_type];


        return $this->sendResponse($result, 'Utility type created successfully.', 100);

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
     * @return JsonResponse
     */
    public function update(Request $request, $id)
    {
        //update utility type
        $utility_type = UtilityTypes::find($id);

        $utility_type->fill($request->except(['store_id', 'created_by', 'updated_by']));

        if ($utility_type->save()) {
//            prepare result

            $result = ['status' => 100, 'message' => 'Utility type updated successfully.', 'data' => $utility_type];
            return $this->sendResponse($result, 'Utility type updated successfully.', 100);
        }

        return $this->sendError($utility_type->errors(), 'Utility type update failed.', 103);
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param int $id
     * @return JsonResponse
     */
    public function destroy($id): JsonResponse
    {
        //delete utility type if it has no utilities
        $utility_type = UtilityTypes::find($id);

//        check if utility type has utilities

//        count utilities where utility_type_id = $id
        $utilities = DB::table('utilities')->where('utility_id', '=', $id)->get();

        if ($utilities !== null) {
            $result = ['status' => 103, 'message' => 'Utility type has been used for utilities, hence can not be deleted.'];
            return $this->sendError($result, 'Utility type has used for utilities.', 103);
        }

//        delete utility type
        if ($utility_type->delete()) {
            return $this->sendResponse($utility_type, 'Utility type deleted successfully.', 100);
        }

        return $this->sendError($utility_type->errors(), 'Utility type delete failed.', 103);
    }
}
