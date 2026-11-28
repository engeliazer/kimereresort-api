<?php

namespace App\Models\notification;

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

    public static function sendMessage($phone, $message, $sentBy, array $audit = []): array
    {
        $postData = [
            'source_addr' => $sentBy,
            'message' => $message,
            'category' => $audit['category'] ?? 'single',
            'batch_name' => $audit['batch_name'] ?? null,
            'process_name' => $audit['process_name'] ?? null,
            'created_by' => $audit['created_by'] ?? null,
            'recipients' => [
                [
                    'recipient_id' => '1',
                    'dest_addr' => $phone,
                    'recipient_name' => $audit['recipient_name'] ?? null,
                ],
            ],
        ];

        $modelSMS = new SMSSender();
        return $modelSMS->sendSms($postData);
    }
}
