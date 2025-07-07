<?php

namespace App\Models\auth;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Mockery\Exception;

class UserServiceCenter extends Model
{
    use HasFactory;

    public mixed $user_id;
    public mixed $store_id;
    public mixed $created_by;
    public mixed $updated_by;
    public mixed $end_reason;
    public mixed $end_date;

    use HasFactory;

    protected $primaryKey = 'id';
    protected $fillable = ['user_id', 'store_id', 'created_by', 'updated_by', 'end_reason', 'end_date',];

    public function assignStore($details): array
    {
//            create user store record
        try {
            if (self::create($details)) {

                return ['status' => true, 'message' => 'Store has been assigned'];
            } else {
                return ['status' => false, 'message' => 'Store has been assigned'];
            }
        } catch (Exception $ex) {
            return ['status' => false, 'message' => $ex->getMessage()];
        }

    }


}
