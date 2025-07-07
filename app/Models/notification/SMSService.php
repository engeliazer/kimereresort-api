<?php

namespace App\Models\notification;

use App\Models\auth\User;
use App\Models\notifications\SMSSender;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SMSService extends Model
{
    use HasFactory;
    protected $primaryKey = 'id';
    protected $fillable = [
        'reference_no',
        'sms',
        'recipient',
        'recipient_count',
        'created_by',
        'updated_by',
        'segments'
    ];

    public static function createReference(): string
    {
        return 'SMS'.date('YmdHis');
    }

    public static function sendMessage($phone,$message,$sentBy): array
    {

        $phoneNo = User::getPhone($phone);
        $postData = [
            'source_addr' => $sentBy,
            'encoding' => 0,
            'schedule_time' => '',
            'message' => $message,
            'recipients' => [
                ['recipient_id' => '1',
                    'dest_addr' => $phoneNo
                ],
            ]
        ];

        $modelSMS = new SMSSender();
        return $modelSMS->sendSms($postData);

    }
}
