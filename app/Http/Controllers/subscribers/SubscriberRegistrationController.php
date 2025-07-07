<?php

namespace App\Http\Controllers\subscribers;

use App\Http\Controllers\common\BaseController;
use App\Models\auth\User;
use App\Models\auth\UserRoles;
use App\Models\auth\UserServiceCenter;
use App\Models\auth\UserStore;
use App\Models\services\ServiceCenter;
use App\Models\subscribers\Subscriber;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class SubscriberRegistrationController extends BaseController
{
    /**
     * Display a listing of the resource.
     *
     * @return JsonResponse
     */
    public function index(): JsonResponse
    {
        //get all subscribers using subscriber model
        $subscribers = Subscriber::all();
        //return response
        return $this->sendResponse($subscribers, 'Subscribers retrieved successfully', 100);
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function store(Request $request): JsonResponse
    {
//        Valide inputs using DataValidation model

        $subscriberDetails = $request->subscriberDetails;
        $storeDetails = $request->storeDetails;
        $userDetails = $request->userDetails;

//        begin transaction
        DB::beginTransaction();
        //Use model Subscriber to create a new subscriber
        $subscriber = new Subscriber();

        $valuesSubscriber = ['name' => $subscriberDetails['name'], 'email' => $subscriberDetails['email'], 'phone' => $subscriberDetails['phone'], 'contact_person_name' => $subscriberDetails['contact_person_name'], 'contact_person_phone' => $subscriberDetails['contact_person_phone'], 'contact_person_email' => $subscriberDetails['contact_person_email'], 'created_by' => 1, 'updated_by' => 1,];

        $subscriber->fill($valuesSubscriber);


        try {
            if ($subscriber->save()) {
                $subscriberId = $subscriber->id;

                $store = new ServiceCenter();
                $store->name = $request->name;
                $store->physical_address = $request->physical_address;
                $store->postal_address = $request->postal_address;
                $store->phone = $request->phone;
                $store->email = $request->email;
                $store->subscriber_id = $subscriberId;

                $valuesStore = ['name' => $storeDetails['name'], 'physical_address' => $storeDetails['physical_address'], 'postal_address' => $storeDetails['postal_address'], 'phone' => $storeDetails['phone'], 'email' => $storeDetails['email'], 'subscriber_id' => $subscriberId, 'created_by' => 1,];

                $store->fill($valuesStore);

                if ($store->save()) {
                    $storeId = $store->id;
                    $user = new User();
                    $user->name = $request->name;
                    $user->email = $request->email;
                    $user->phone = $request->phone;
                    $user->store_id = $storeId;
                    $user->subscriber_id = $subscriberId;
                    $user->password = Hash::make($request->password);
                    $user->created_by = $request->created_by;
                    $user->updated_by = $request->updated_by;

                    $password = User::generatePassword(5);
                    $details = ['first_name' => $userDetails['first_name'], 'middle_name' => $userDetails['middle_name'], 'last_name' => $userDetails['last_name'], 'mobile' => '255' . User::getPhone($userDetails['mobile']), 'email' => $userDetails['email'], 'store_id' => $storeId, 'password' => Hash::make($password), 'created_by' => 1, 'role_id' => 1, 'reset_password' => 1,'smsPassword'=>$password];

                    try {
                        $attempt = User::saveUser($details);
                        if ($attempt['status']) {
                            $userId = $attempt['id'];

                            $result = ['status' => 100, 'message' => $attempt['message'],];

                            $details = ['user_id' => $userId, 'store_id' => $storeId, 'created_by' => 1,];

                            $userStore = new UserServiceCenter();
                            $attempt = $userStore->assignStore($details);
                            if ($attempt['status']) {

                                $userRole = new UserRoles();

                                $details = ['user_id' => $userId, 'role_id' => 1, 'created_by' => 1, 'from_date' => date('Y-m-d')];

                                $attempt = $userRole->assignRole($details);
                                if ($attempt['status']) {
                                    DB::commit();
                                    $result = ['status' => 100, 'message' => 'Registration completed successfully. You should receive your initial password via SMS shortly',];
                                    return $this->sendResponse($result, 'Registration completed successfully', 100);
                                } else {
                                    DB::rollBack();
                                    return $this->sendResponse($userRole, $attempt['message'], 400);
                                }
                            } else {
                                DB::rollBack();
                                return $this->sendResponse($userStore, 'Store assignment failed', 400);
                            }

                        } else {
                            DB::rollBack();
                            return $this->sendResponse($attempt['message'], 'User creation failed', 400);
                        }
                    } catch (Exception $e) {
                        DB::rollBack();
                        return $this->sendResponse($e->getMessage(), 'User creation failed', 400);
                    }

                } else {
                    DB::rollBack();
                    return $this->sendResponse($store, 'Subscriber creation failed', 100);
                }

            } else {
                DB::rollBack();
            }
        } catch (Exception $e) {
            return $this->sendResponse($e->getMessage(), 'Subscriber creation failed', 100);
        }

        return $this->sendResponse($subscriber, 'Subscriber creation failed', 100);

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
     * @return JsonResponse
     */
    public function show($id): JsonResponse
    {
        //Get subscriber by id
        $subscriber = Subscriber::find($id);
        //return response
        return $this->sendResponse($subscriber, 'Subscriber retrieved successfully', 100);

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
