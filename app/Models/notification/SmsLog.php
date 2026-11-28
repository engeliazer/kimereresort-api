<?php

namespace App\Models\notification;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

class SmsLog extends Model
{
    protected $table = 'sms_logs';

    protected $guarded = [];

    public static function report(array $filters): array
    {
        $query = static::query();

        if (isset($filters['from_date'])) {
            $query->where('created_at', '>=', $filters['from_date'].' 00:00:00');
        }

        if (isset($filters['to_date'])) {
            $nextDay = Carbon::createFromFormat('Y-m-d', $filters['to_date'], 'UTC')
                ->addDay()
                ->format('Y-m-d');
            $query->where('created_at', '<', $nextDay.' 00:00:00');
        }

        foreach (['category', 'status', 'batch_name', 'process_name', 'provider'] as $column) {
            if (isset($filters[$column])) {
                $query->where($column, $filters[$column]);
            }
        }

        if (isset($filters['recipient_name'])) {
            $query->where('recipient_name', 'like', static::like($filters['recipient_name']));
        }

        if (isset($filters['recipient'])) {
            $query->where('recipient', 'like', static::like($filters['recipient']));
        }

        $summaryRow = (clone $query)->selectRaw('
            COUNT(*) as total_messages,
            COALESCE(SUM(sms_count), 0) as total_sms_count,
            COALESCE(SUM(CASE WHEN status = ? THEN 1 ELSE 0 END), 0) as sent,
            COALESCE(SUM(CASE WHEN status = ? THEN 1 ELSE 0 END), 0) as failed,
            COUNT(DISTINCT recipient) as unique_recipients,
            COALESCE(SUM(CASE WHEN status = ? THEN sms_count ELSE 0 END), 0) as sent_sms_count,
            COALESCE(SUM(CASE WHEN status = ? THEN sms_count ELSE 0 END), 0) as failed_sms_count
        ', ['sent', 'failed', 'sent', 'failed'])->first();

        $total = (int) ($summaryRow->total_messages ?? 0);
        $perPage = $filters['per_page'];
        $page = $filters['page'];
        $totalPages = $total === 0 ? 0 : (int) ceil($total / $perPage);

        $logs = (clone $query)
            ->orderByDesc('id')
            ->forPage($page, $perPage)
            ->get()
            ->map(function (SmsLog $log) {
                return [
                    'id' => $log->id,
                    'created_at' => optional($log->created_at)->toIso8601String(),
                    'recipient' => $log->recipient,
                    'recipient_name' => $log->recipient_name,
                    'message' => $log->message,
                    'status' => $log->status,
                    'category' => $log->category,
                    'batch_name' => $log->batch_name,
                    'provider' => $log->provider,
                    'process_name' => $log->process_name,
                    'sms_count' => (int) $log->sms_count,
                    'message_length' => (int) $log->message_length,
                    'external_id' => $log->external_id,
                    'error_message' => $log->error_message,
                    'response' => $log->error_message ?: 'Gateway accepted the message',
                ];
            })
            ->values()
            ->all();

        return [
            'summary' => [
                'total_messages' => $total,
                'total_sms_count' => (int) ($summaryRow->total_sms_count ?? 0),
                'sent' => (int) ($summaryRow->sent ?? 0),
                'failed' => (int) ($summaryRow->failed ?? 0),
                'unique_recipients' => (int) ($summaryRow->unique_recipients ?? 0),
                'sent_sms_count' => (int) ($summaryRow->sent_sms_count ?? 0),
                'failed_sms_count' => (int) ($summaryRow->failed_sms_count ?? 0),
            ],
            'logs' => $logs,
            'pagination' => [
                'total' => $total,
                'page' => $page,
                'per_page' => $perPage,
                'total_pages' => $totalPages,
            ],
        ];
    }

    private static function like(string $value): string
    {
        return '%'.addcslashes($value, '%_\\').'%';
    }
}
