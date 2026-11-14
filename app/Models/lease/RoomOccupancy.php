<?php

namespace App\Models\lease;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use App\Models\Model;

class RoomOccupancy extends Model
{
    use HasFactory;

    protected $table = 'room_occupancies';

    protected $primaryKey = 'id';

    protected $fillable = [
        'booking_id',
        'lease_space_id',
        'occupancy_date',
        'occupied_individuals',
        'notes',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'occupancy_date' => 'date',
        'occupied_individuals' => 'integer',
    ];
}
