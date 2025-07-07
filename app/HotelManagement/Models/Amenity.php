<?php

namespace App\HotelManagement\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Amenity extends Model
{
    use SoftDeletes;

    protected $table = 'hm_amenities';

    protected $fillable = [
        'name',
        'description',
        'icon',
        'category'
    ];

    public function rooms(): BelongsToMany
    {
        return $this->belongsToMany(Room::class, 'hm_room_amenities')
            ->withTimestamps();
    }
} 