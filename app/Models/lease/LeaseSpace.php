<?php

namespace App\Models\lease;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class LeaseSpace extends Model
{
    use HasFactory;
    protected $primaryKey = 'id';
    protected $fillable = [
        'name','description','rate','store_id','lease_service_type_id','created_by','updated_by','status','status_start_date','status_end_date'
    ];

    public static function updateStatus($id,$status,$start_date,$end_date,$userId,$rankId,$reference_id,$stockSessionId): array
    {
        $model = self::find($id);
        if ($model){
            try {
                // Call the stored procedure with input and output parameters
                DB::statement('CALL sp_update_lease_status(?, ?, ?, ?, ?, ?, ?, @finalValue)', [
                    $id,  // p_lease_space_id
                    $status,          // p_status
                    $userId,         // p_user_id
                    $start_date,       // p_from_date
                    $end_date,         // p_to_date
                    $rankId,             // p_rank,
                    $reference_id,
                    $stockSessionId
                ]);

                // Retrieve the OUT parameter value
                $finalValueResult = DB::select('SELECT @finalValue AS finalValue');
                $finalValue = $finalValueResult[0]->finalValue;

                // Prepare the result
                // Return the response
                return [
                    'status' => 100,
                    'message' => $finalValue,
                ];
            } catch (\Exception $ex) {
                // Handle exceptions and return error response
                return [
                    'status' => 105,
                    'message' => $ex->getMessage(),
                ];
            }

        }
        return [
            'status' => 105,
            'message' => 'Failed',
        ];
    }
}
