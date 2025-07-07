<?php

namespace App\Models\auth;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Mockery\Exception;

class UserRoles extends Model
{
    use HasFactory;

    protected $primaryKey = 'id';
    protected $fillable = [
        'user_id', 'role_id', 'from_date', 'to_date', 'created_by', 'updated_by'
    ];

    public function assignRole($details): array
    {
        try {
            if (self::create($details)) {
                return ['status' => true, 'message' =>'Role assigned successfully'];
            } else {
                return ['status' => false, 'message' =>'Role was not assigned'];
            }
        }catch (Exception $ex){
            return ['status' => false, 'message' =>$ex->getMessage()];
        }
    }
}
