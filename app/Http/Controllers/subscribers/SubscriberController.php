<?php

namespace App\Http\Controllers\subscribers;

use App\Http\Controllers\common\BaseController;
use App\Models\DataValidation;
use App\Models\subscribers\Subscriber;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class SubscriberController extends BaseController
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
        $validation = DataValidation::validate($request->all(), ['name' => 'required', 'email' => 'required|email', 'phone' => 'required', 'contact_person_name' => 'required', 'contact_person_phone' => 'required', 'contact_person_email' => 'email', 'created_by' => 'required',]);
//        if not valid, return error messages
        if (!$validation['status']) {
            return $this->sendResponse($validation, 'Validation Error', 400);
        } else {

            //Use model Scubscriber to create a new subscriber
            $subscriber = new Subscriber();
            $subscriber->name = $request->name;
            $subscriber->email = $request->email;
            $subscriber->phone = $request->phone;
            $subscriber->contact_person_name = $request->contact_person_name;
            $subscriber->contact_person_phone = $request->contact_person_phone;
            $subscriber->contact_person_email = $request->contact_person_email;
            $subscriber->created_by = $request->created_by;
            $subscriber->updated_by = $request->updated_by;

            try {
                if ($subscriber->create($request->all())) {
                    return $this->sendResponse($subscriber, 'Subscriber created successfully', 100);
                } else {
                    return $this->sendResponse($subscriber, 'Subscriber creation failed', 400);
                }
            } catch (Exception $e) {
                return $this->sendResponse($e->getMessage(), 'Subscriber creation failed', 400);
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
     * Display the specified resource by reference number.
     *
     * @param string $referenceNo
     * @return JsonResponse
     */
    public function showByReferenceNo(string $referenceNo): JsonResponse
    {
        // Get subscriber by reference_no
        $subscriber = Subscriber::where('reference_no', $referenceNo)->first();

        if (!$subscriber) {
            return $this->sendResponse(null, 'Subscriber not found', 404);
        }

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
