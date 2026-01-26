<?php

namespace App\Models\auth;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Models\notifications\SMSSender;
use Exception;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Http\JsonResponse;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'first_name',
        'middle_name',
        'last_name',
        'mobile',
        'email',
        'password',
        'store_id',
        'updated_by',
        'reset_password'
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
    ];

    public static function saveUser($details): array
    {
        $user = new User();

        try {
            if ($user->fill($details)->save()) {
                $userId = $user->id;
                $sms = [];
                try {
//                    get 5 random numbers
                    $password = self::generatePassword(5);
//                      send initial password
                    $sms = self::sendInitialPassword($details['mobile'],$details['smsPassword'],$details['email']);

                }catch (Exception $err){
                    return ['status' => false, 'message' => $sms];
                }
                return ['status' => true, 'message' => 'User created successfully','id' => $userId];
            } else {
                return ['status' => false, 'message' => 'User creation failed'];
            }
        } catch (Exception $e) {

            return ['status' => false, 'message' => $e->getMessage()];
        }
    }

    public static function getPhone($phone): string
    {
        $phone = preg_replace('/[^0-9]/', '', $phone);
        $phone = substr($phone, -9);

        return $phone;
    }
    public static function sendResetPassword($phone,$passWord,$userName): array
    {
        return self::sendInitialPassword($phone,$passWord,$userName,true);
    }

    protected static function sendInitialPassword($phone,$passWord,$userName,$rest = false): array
    {
//        $postData = [];

        if ($rest){
            $postData = [
                'source_addr' => 'MASTERMAUZO',
                'encoding' => 0,
                'schedule_time' => '',
                'message' => 'Your Password has been reset. Your new Password: '.$passWord.' Login into HMS and change password.',
                'recipients' => [
                    ['recipient_id' => '1',
                        'dest_addr' => $phone
                    ],
                ]
            ];
        }else {
            $postData = [
                'source_addr' => 'MASTERMAUZO',
                'encoding' => 0,
                'schedule_time' => '',
                'message' => 'Your Username: ' . $userName . ' and initial Password: ' . $passWord . ' Login into HMS and change password.',
                'recipients' => [
                    ['recipient_id' => '1',
                        'dest_addr' => $phone
                    ],
                ]
            ];
        }

        $modelSMS = new SMSSender();
        return $modelSMS->sendSms($postData);

    }
    public static function generatePassword($length): string
    {
        $characters = '0123456789';
        $charactersLength = strlen($characters);
        $randomPassword = '';

        for ($i = 0; $i < $length; $i++) {
            $randomPassword .= $characters[rand(0, $charactersLength - 1)];
        }

        return $randomPassword;
    }

    public static function openStockSession($userId): void
    {
//        get user stores from user service center
//        $stores = DB::table('user_service_centers')
//            ->where('user_id', '=', $userId)
//            ->get();

        $stores = DB::table('user_service_centers as usc')
            ->where('usc.user_id', $userId)
            ->whereNotExists(function ($query) {
                $query->select(DB::raw(1))
                    ->from('stock_sessions as ss')
                    ->whereColumn('ss.store_id', 'usc.store_id')
                    ->where('ss.status', 'UNVERIFIED');
            })
            ->get();

        foreach ($stores as $store) {
            $finalValue = '';

            try {
                // Call the stored procedure
                $result = DB::select('CALL sp_stock_verification(?, @finalValue)', [
                    $store->store_id
                ]);
                // Retrieve the OUT parameter
                $finalValueResult = DB::select('SELECT @finalValue AS finalValue');
                $finalValue = $finalValueResult[0]->finalValue;
            }catch (\Exception $ex){

            }
        }



    }
}
