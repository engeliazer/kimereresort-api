<?php

namespace App\Models\stock;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class StockVerificationSchedules extends Model
{
    use HasFactory;

    public mixed $store_id;
    public mixed $schedule_type;
    public mixed $start_date;
    public mixed $end_date;
    public mixed $created_by;
    public mixed $updated_by;

    protected $fillable = [
        'store_id',
        'schedule_type',
        'start_date',
        'end_date',
        'created_by',
        'updated_by',
    ];
    protected $primaryKey = 'id';
}
