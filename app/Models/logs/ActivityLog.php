<?php

namespace App\Models\logs;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ActivityLog extends Model
{
    use HasFactory;
    public mixed $activity_id;
    public mixed $activity_name;
    public mixed $process_name;
    public mixed $store_id;
    public mixed $created_by;

    protected $fillable = [
        'activity_id',
        'activity_name',
        'process_name',
        'store_id',
        'created_by',
    ];
    protected $primaryKey = 'id';

//    Create function createActivityLog
    public static function createActivityLog($activity_id, $activity_name, $process_name, $store_id, $created_by): bool
    {
        $activityLog = new ActivityLog();
//        prepare the details into a variable

        $details = [
            'activity_id' => $activity_id,
            'activity_name' => $activity_name,
            'process_name' => $process_name,
            'store_id' => $store_id,
            'created_by' => $created_by,
        ];
        if ($activityLog->create($details)) {
            return true;
        } else {
            return false;
        }
    }
}
