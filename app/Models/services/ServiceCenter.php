<?php

namespace App\Models\services;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

class ServiceCenter extends Model
{
    use HasFactory;

    public mixed $name;
    public mixed $physical_address;
    public mixed $postal_address;
    public mixed $phone;
    public mixed $email;
    public mixed $subscriber_id;

    protected $primaryKey = 'id';
    protected $fillable = [
        'name',
        'physical_address',
        'postal_address',
        'phone',
        'email',
        'subscriber_id',
    ];

    public static function storeSubscriber($storeId)
    {
        $subscriberId = DB::table('service_centers')->select('subscriber_id')->where('id', '=', $storeId)->value('subscriber_id');

        return DB::table('subscribers')->where('id', '=', $subscriberId)->first();

    }
}
