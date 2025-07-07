<?php

namespace App\Http\Controllers\auth;

use App\Http\Controllers\common\BaseController;
use App\Models\auth\User;
use App\Models\DataValidation;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Testing\Fluent\Concerns\Has;

class RegisterController extends BaseController
{
    /**
     * Display a listing of the resource.
     *
     * @return JsonResponse
     */
    public function index()
    {
        $users = User::all();
        return $this->sendResponse($users, 'Users List Retrieved', 100);
    }

    /**
     * validate login credentials.
     *
     * @return string
     */
    public function login(Request $request)
    {
        return $this->sendResponse($request, 'Invalid Request', 100);

        $email = $request->username . '@goldendish.co.tz';
        $password = $request->password;

        $rules = [
            "username" => 'required|string',
            "password" => 'required|string|min:5',
        ];

        $requestValidator = DataValidation::validate($request->all(), $rules);

        if ($requestValidator['status'] == 0) {
            return $this->sendResponse($requestValidator, 'Invalid Request', 100);
        } else {

            if (Auth::attempt(['email' => $email, 'password' => $password])) {
                $user = User::where('email', $email)->first();
                $token = $user->createToken(Hash::make($email))->plainTextToken;

                $login = [
                    'status' => 100,
                    'user' => $user,
                    'accessToken' => $token
                ];
                return $this->sendResponse($login, 'Login Successfully', 100);
            } else {
                $formattedMessages[] = [
                    'label' => 'Error',
                    'value' => 'Username or Password is invalid',
                ];
                $message = [
                    'status' => 0,
                    'messages' => $formattedMessages,
                ];
                return $this->sendResponse($message, 'Username or password is invalid', 103);
            }
        }
    }

//    public function formatValidationMessages($messages)
//    {
//        $formattedMessages = [];
//
//        foreach ($messages->messages() as $field => $errors) {
//            $formattedMessages[$field] = $errors[0];
//        }
//
//        return $formattedMessages;
//    }

    /**
     * Show the form for creating a new resource.
     *
     * @return JsonResponse
     */
    public function create(Request $request)
    {
        $user = new User();
        $user->first_name = $request->first_name;
        $user->middle_name = $request->middle_name;
        $user->last_name = $request->last_name;
        $user->email = $request->email;
        $user->mobile = $request->mobile;

        $user->password = Hash::make($request->password);


        $rules = [
            "first_name" => 'required|string',
            "middle_name" => 'required|string',
            "last_name" => 'required|string',
            "email" => 'required|string',
            "mobile" => 'required|string',
            "password" => 'required|string',
        ];

        $requestValidator = DataValidation::validate($request->all(), $rules);

        if ($requestValidator['status'] == 0) {

            return $this->sendResponse($requestValidator, 'Invalid Request', 100);
        } else {

            if ($user->save()) {
                return $this->sendResponse($user, 'User created successfully', 100);
            }
        }

        return $this->sendResponse(null, 'Failed to create user', 100);
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param Request $request
     * @return Response
     */
    public function store(Request $request)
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
