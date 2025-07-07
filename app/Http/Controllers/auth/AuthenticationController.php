<?php

namespace App\Http\Controllers\auth;

use App\Http\Controllers\common\BaseController;
use App\Models\auth\User;
use App\Models\auth\UserRoles;
use App\Models\auth\UserServiceCenter;
use App\Models\auth\UserStore;
use App\Models\DataValidation;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Carbon\Carbon;

class AuthenticationController extends BaseController
{
    /**
     * Display a listing of the resource.
     *
     * @return JsonResponse
     */
    public function index(Request $request, $storeId): JsonResponse
    {
        // Get status from query string
        $status = $request->query('status');

        // Get subscriber using store id
        $subscriberId = DB::table('service_centers')->select('subscriber_id')->where('id', '=', $storeId)->value('subscriber_id');

        $usersQuery = DB::table('users')
            ->join('service_centers', 'service_centers.id', '=', 'users.store_id', 'left')
            ->where('service_centers.subscriber_id', $subscriberId)
            ->where('users.id', '!=', 1)
            ->select('users.*');

        // Apply status filter if provided
        if ($status !== null) {
            $usersQuery->where('users.status', '=', $status);
        }

        $users = $usersQuery->get();

        return $this->sendResponse($users, 'Users List Retrieved', 100);
    }

    /**
     * validate login credentials.
     *
     * @return string
     */
    public function login(Request $request)
    {

        $email = $request->username;
        $password = $request->password;

        $rules = ["username" => 'required|email', "password" => 'required|string|min:5',];

        $requestValidator = DataValidation::validate($request->all(), $rules);

        if ($requestValidator['status'] == 0) {
            return $this->sendResponse($requestValidator, 'Invalid Request', 100);
        } else {

            if (Auth::attempt(['email' => $email, 'password' => $password])) {
                $user = User::where('email', $email)->first();

                $remainedPasswordChangeDays = $this->getRemainedPasswordChangeDays($user->id);
                $lastPasswordChange = $user->last_password_change;

                if($remainedPasswordChangeDays < 1){
                    $user = User::find($user->id);
                    $user->reset_password = 1;
                    $user->save();
                }

                if ($user->status == 0) {
                    $result = ['status' => 104, 'message' => 'This Account is currently locked, Please contact administrator for assistance',];
                    return $this->sendResponse($result, 'This Account is currently locked, Please contact administrator for assistance', 100);
                }

                $token = $user->createToken(Hash::make($email))->plainTextToken;

                $roles = DB::table('vw_user_roles')->select('*')->where('USER_ID', '=', $user->id)->get();
                $stores = DB::table('vw_user_stores')->select('*')->where('USER_ID', '=', $user->id)->get();
                $currentRole = DB::table('vw_user_roles')->select(DB::raw('MAX(ROLE_ID)'))->where('USER_ID', '=', $user->id)->value(DB::raw('MAX(ROLE_ID)'));
                $currentStore = DB::table('vw_user_stores')->select(DB::raw('MAX(STORE_ID)'))->where('USER_ID', '=', $user->id)->value(DB::raw('MAX(STORE_ID)'));

                $success['token'] = $token;
                $success['profile'] = $user;
                $success['auth_status'] = 1;
                $success['current_role'] = $currentRole;
                $success['current_store'] = $currentStore;
                $success['roles'] = $roles;
                $success['roleCodes'] = $this->getRoleCodes($user->id, $currentRole);
                $success['stores'] = $stores;
                $success['system_modules'] = $this->getSystemModules();

                try {
                    User::openStockSession($user->id);

                } catch (Exception $e) {

                }
                $remainedPasswordChangeDays = $this->getRemainedPasswordChangeDays($user->id);
                $success['remained_password_change_days'] = $remainedPasswordChangeDays;
                $success['last_password_change'] = $user->last_password_change;

                $this->updateLastLogin($user->id);

            

                $result = ['status' => 100, 'message' => 'Login Successfully', 'profile' => $success];

                return $this->sendResponse($result, 'Login Successfully', 100);
            } else {
                $result = ['status' => 103, 'message' => 'Username or Password is invalid',];
                return $this->sendResponse($result, 'Username or password is invalid', 100);
            }
        }
    }
    public function resetPassword(Request $request): JsonResponse
    {
        $id = $request->id;
        $password = User::generatePassword(5);
        $user = User::find($id);
        $user->password = Hash::make($password);
        $user->reset_password = 1;
        $user->updated_by = $request->updated_by;
        $user->last_password_change = now();

        if ($user->save()) {
            try {
                $send = User::sendResetPassword($user->mobile, $password, $user->email);
            }catch (Exception $e){
                $result = ['status' => 400, 'message' => 'Password reset failed, '.$e->getMessage()];
                return $this->sendResponse($result, 'Password reset failed', 100);
            }
            $result = ['status' => 100, 'message' => 'Password reset successfully', 'password' => $password];
            return $this->sendResponse($result, 'Password reset successfully', 100);
        } else {
            $result = ['status' => 400, 'message' => 'Password reset failed'];
            return $this->sendResponse($result, 'Password reset failed', 100);
        }
    }

    public function getRoleCodes($pfno, $roleId): array
    {

        $roleCodes = DB::table('roles')->whereIn('id', function ($query) use ($pfno, $roleId) {
            $query->select('role_id')->from('user_roles')->where('user_id', $pfno)->where('role_id', $roleId);
        })->selectRaw("GROUP_CONCAT(code ORDER BY code) AS roles")->value('roles');

        return explode(',', $roleCodes);
    }

    public function getSystemModules()
    {
        $modules = DB::table('system_modules')->select('*')->where('status', 'active')->get();
        return $modules;
    }
    public function updateLastLogin($userId): bool
    {
        $user = User::find($userId);
        $user->last_login = now();
        $user->save();
        return true;
    }
    public function getRemainedPasswordChangeDays($userId): int
    {
        $user = User::find($userId);
        $lastPasswordChange = $user->last_password_change;
        
        // If last_password_change is null, return 0 (force password reset)
        if (!$lastPasswordChange) {
            return 0;
        }
        
        // Convert to Carbon instance if it's a string
        if (is_string($lastPasswordChange)) {
            $lastPasswordChange = Carbon::parse($lastPasswordChange);
        }
        
        // Calculate days since last password change
        $daysSinceLastChange = $lastPasswordChange->diffInDays(now());
        
        // Calculate remaining days until 30-day limit
        $maxDays = 30;
        $remainingDays = $maxDays - $daysSinceLastChange;
        
        // Return 0 if the limit has been exceeded, otherwise return remaining days
        return max(0, $remainingDays);
    }

//    Create function to change password

    public function changePassword(Request $request): JsonResponse
    {
        $email = $request->email;
        $oldPassword = $request->oldPassword;
        $newPassword = $request->newPassword;

        $rules = ["email" => 'required', "oldPassword" => 'required|string|min:5', "newPassword" => 'required|string|min:5',];

        $requestValidator = DataValidation::validate($request->all(), $rules);

        if ($requestValidator['status'] == 0) {
            return $this->sendResponse($requestValidator, 'Invalid Request', 100);
        } else {

            $user = User::where('email', $email)->first();

            if (!$user) {
                $formattedMessages[] = ['label' => 'Error', 'value' => 'User not found',];
                $message = ['status' => 0, 'messages' => $formattedMessages,];
                return $this->sendResponse($message, 'User not found', 404);
            }

            if (Hash::check($oldPassword, $user->password)) {
                $user->password = Hash::make($newPassword);
                $user->reset_password = 0;
                $user->last_password_change = now();
                $user->save();

                $result = ['status' => 101, 'message' => 'Password changed successfully'];

                return $this->sendResponse($result, 'Password changed successfully', 100);
            } else {
                $formattedMessages[] = ['label' => 'Error', 'value' => 'Old password is invalid',];
                $message = ['status' => 0, 'messages' => $formattedMessages,];
                return $this->sendResponse($message, 'Old password is invalid', 103);
            }
        }
    }

//    Create function to assign store to user using user_stores table
    public function assignStore(Request $request): JsonResponse
    {
        $userId = $request->userId;
        $storeId = $request->storeId;
        $createdBy = $request->createdBy;
        $endDate = $request->endDate;

        $rules = ["userId" => 'required', "storeId" => 'required', "createdBy" => 'required',];

        $requestValidator = DataValidation::validate($request->all(), $rules);

        if ($requestValidator['status'] == 0) {
            return $this->sendResponse($requestValidator, 'Invalid Request', 100);
        } else {
//            assign user store using user_store model
            $userStore = new UserServiceCenter();
//            prepare details into a variable
            $details = ['user_id' => $userId, 'store_id' => $storeId, 'created_by' => $createdBy, 'end_date' => $endDate,];
//            create user store record
            $attempt = $userStore->assignStore($details);
            if ($attempt['status']) {
                return $this->sendResponse($userStore, 'Store assigned successfully', 100);
            } else {
                return $this->sendResponse($userStore, 'Store assignment failed', 400);
            }

        }
    }

//Delete User Store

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

//        if (!str_contains($request->email, '@goldendish.co.tz')) {
//            $user->email = $request->email . '@goldendish.co.tz';
//        }

        $pass = $this->getPhone($request->mobile);

        $user->password = Hash::make($pass);

        $rules = ["first_name" => 'required|string', "middle_name" => 'required|string', "last_name" => 'required|string', "email" => 'required|string', "mobile" => 'required|string', "password" => 'required|string',];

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

    public function lockUser(Request $request): JsonResponse
    {
        $user = User::find($request->user_id);
        $user->status = $request->status;
        $user->updated_by = $request->updated_by;


        if ($user->save()) {
            return $this->sendResponse($user, 'User locked successfully', 100);
        }

        return $this->sendResponse(null, 'Failed to lock user', 100);
    }

//    Create function to assign user role using user_role model

    public function deleteUserStore(Request $request): JsonResponse
    {
        $userId = $request->userId;
        $storeId = $request->userStoreId;

        $rules = ["userStoreId" => 'required',];

        $requestValidator = DataValidation::validate($request->all(), $rules);

        if ($requestValidator['status'] == 0) {
            return $this->sendResponse($requestValidator, 'Invalid Request', 100);
        } else {
//            delete user service center using user id and store id
            if (UserServiceCenter::find($storeId)->delete()) {
                $result = ['status' => 100, 'message' => 'Store deleted successfully',];
                return $this->sendResponse($result, 'Store deleted successfully', 100);
            } else {
                return $this->sendResponse([], 'Store deletion failed', 400);
            }



        }
    }

//    Delete User Role
    public function deleteUserRole(Request $request): JsonResponse
    {
        $roleId = $request->userRoleId;

        $rules = ["userRoleId" => 'required',];

        $requestValidator = DataValidation::validate($request->all(), $rules);

        if ($requestValidator['status'] == 0) {
            return $this->sendResponse($requestValidator, 'Invalid Request', 100);
        } else {
//            delete user store using user_store model
            if (UserRoles::find($roleId)->delete()) {
                $result = ['status' => 100, 'message' => 'Role deleted successfully',];
                return $this->sendResponse($result, 'Role deleted successfully', 100);
            } else {
                return $this->sendResponse([], 'Role deletion failed', 400);
            }
        }
    }


    //    Get user profile details from table hrpd.vw_employee_details

    public function assignRole(Request $request): JsonResponse
    {
        $userId = $request->userId;
        $roleId = $request->roleId;
        $createdBy = $request->createdBy;
        $startDate = $request->startDate;
        $endDate = $request->endDate;

        $rules = ["userId" => 'required', "roleId" => 'required', "createdBy" => 'required', "startDate" => 'required', "endDate" => 'required',];

        $requestValidator = DataValidation::validate($request->all(), $rules);

        if ($requestValidator['status'] == 0) {
            return $this->sendResponse($requestValidator, 'Invalid Request', 100);
        } else {
//            assign user role using user_role model
            $userRole = new UserRoles();
//            prepare details into a variable
            $details = ['user_id' => $userId, 'role_id' => $roleId, 'created_by' => $createdBy, 'to_date' => $endDate, 'from_date' => $startDate];
//            create user role record
            $attempt = $userRole->assignRole($details);
            if ($attempt['status']) {
                return $this->sendResponse($userRole, 'Role assigned successfully', 100);
            } else {
                return $this->sendResponse($userRole, $attempt['message'], 400);
            }
        }
    }

//    Create function to get all roles using roles model
    public function getRoles(): JsonResponse
    {
        $roles = DB::table('roles')->select('*')->get();

        return $this->sendResponse($roles, 'Roles retrieved successfully', 100);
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

    public function switchUserRoles(Request $request): JsonResponse
    {
        $pfno = $request->pfno;
        $roleId = $request->roleId;

        $result = ['status' => 101, 'currentRole' => $roleId, 'roleCodes' => $this->getRoleCodes($pfno, $roleId)];

        return $this->sendResponse($result, 'User created successfully.', 100);
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function store(Request $request): JsonResponse
    {
//        validate inputs using DataValidation model
        $validation = DataValidation::validate($request->all(), ['first_name' => 'required', 'middle_name' => 'required', 'last_name' => 'required', 'mobile' => 'required', 'email' => 'required|email', 'store_id' => 'required', 'created_by' => 'required',]);
//        if not valid, return error messages
        if (!$validation['status']) {
            return $this->sendResponse($validation, 'Validation Error', 400);
        } else {
            //create new user using User model and saveUser function


            $password = User::generatePassword(5);
            $details = ['first_name' => $request->first_name, 'middle_name' => $request->middle_name, 'last_name' => $request->last_name, 'mobile' => '255' . $this->getPhone($request->mobile), 'email' => $request->email, 'store_id' => $request->store_id, 'password' => Hash::make($password), 'created_by' => $request->created_by, 'role_id' => 1, 'reset_password' => 1, 'smsPassword' => $password];

            try {
                $attempt = User::saveUser($details);

                if ($attempt['status']) {

                    $result = ['status' => 100, 'message' => 'User created successfully',];
                    $userId = $attempt['id'];
//                assign user store using user_store model
                    $userStore = new UserServiceCenter();
//            prepare details into a variable
                    $details = ['user_id' => $userId, 'store_id' => $request->store_id, 'created_by' => $request->created_by,];
//            create user store record
                    $attempt = $userStore->assignStore($details);
                    return $this->sendResponse($result, 'User created successfully', 100);
                } else {
                    return $this->sendResponse($attempt['message'], 'User creation failed', 400);
                }
            } catch (Exception $e) {
                return $this->sendResponse($e->getMessage(), 'User creation failed', 400);
            }
        }

    }

//    send initial password


//    Function to get last 9 digits of phone number and remove all not numeric characters

    public function getPhone($phone): string
    {
        $phone = preg_replace('/[^0-9]/', '', $phone);
        $phone = substr($phone, -9);

        return $phone;
    }

    /**
     * Display the specified resource.
     *
     * @param int $id
     * @return JsonResponse
     */
    public function show($id): JsonResponse
    {
        //get user details using User model
        $user = User::find($id);
//        get store_id and store name assigned to a user using UserStore model
        $store = DB::table('vw_user_stores')->select('*')->where('USER_ID', '=', $id)->get();
//        get roles assigned to user
        $roles = DB::table('vw_user_roles')->select('*')->where('USER_ID', '=', $id)->get();
        $result = ['user' => $user, 'store' => $store, 'roles' => $roles];

        return $this->sendResponse($result, 'User details retrieved successfully', 100);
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
