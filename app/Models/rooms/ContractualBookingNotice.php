<?php

namespace App\Models\rooms;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ContractualBookingNotice extends Model
{
    use HasFactory;
    protected $primaryKey = 'id';
    protected $fillable = [
        'contract_id',
        'reference_no',
        'description',
        'notice_date',
        'max_days',
        'start_date',
        'end_date',
        'status',
        'created_by',
        'updated_by'
    ];

    public static function createReferenceNo($contractId): string
    {
//      Count the number of records in the database
        $count = ContractualBookingNotice::where('contract_id', $contractId)->count();

//      Increment the count by 1
        $count++;

//      Format the count to 4 digits
        return 'CB-'.$contractId.'-'.str_pad($count, 4, '0', STR_PAD_LEFT);

    }
}
