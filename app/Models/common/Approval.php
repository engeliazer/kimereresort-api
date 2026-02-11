<?php

namespace App\Models\common;

use App\Models\lease\Lease;
use App\Models\lease\LeaseStatusChangeRequest;
use App\Models\purchase\PurchaseRequest;
use Exception;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class Approval extends Model
{
    use HasFactory;

    protected $primaryKey = 'id';
    protected $fillable = [
        'store_id',
        'process_name',
        'process_id',
        'description',
        'previous_status',
        'status',
        'created_by',
        'updated_by',
        // Approval workflow metadata
        'level_id',
        'is_final',
        'next_level_id',
    ];

    public static function saveApproval($details, $type): bool|int
    {
        $model = new Approval();
        DB::beginTransaction();
        if ($model->fill($details)->save()) {

            if ($type == 'PURCHASE REQUEST') {
                $modelRequest = PurchaseRequest::find($details['process_id']);
                $modelRequest->status = self::nextStatus($details['decision'], $details['status']);
                $modelRequest->updated_by = $details['created_by'];

                if ($modelRequest->update()) {
                    DB::commit();
                    return true;
                }
            } else if ($type == 'CHECK IN CANCELLATION') {
                $modelRequest = LeaseStatusChangeRequest::find($details['process_id']);
                $modelRequest->status = self::nextStatus($details['decision'], $details['status']) ?? $details['status'];
                $modelRequest->updated_by = $details['created_by'];

                if ($modelRequest->update()) {

                    if (self::nextStatus($details['decision'], $details['status']) == 'APPROVED') {
                        $request = DB::table('lease_status_change_requests')->where('id', '=', $details['process_id'])->first();
                        $leaseModel = Lease::find($request->lease_id);
                        $leaseModel->status = 'CANCELLED';


                        if ($leaseModel->update()) {

                            try {
//                            Using lease id, check other records with similar booking id and start date > start date of the cancelled lease and update them as cancelled
                                $leaseDetails = DB::table('leases')->where('id', '=', $request->lease_id)->first();
                                $leases = DB::table('leases')->where('booking_id', '=', $leaseDetails->booking_id)->where('start_date', '>', $leaseDetails->start_date)->get();
                                if ($leases) {
                                    foreach ($leases as $lease) {
                                        $leaseModel = Lease::find($lease->id);
                                        $leaseModel->status = 'CANCELLED';
                                        $leaseModel->update();
                                    }
                                }

//                                update lease bookings status as cancelled
                                $bookingModel = DB::table('lease_bookings')->where('id', '=', $leaseDetails->booking_id)->update(['status' => 'cancelled']);

                            } catch (Exception $e) {
//                                DB::rollBack();
//                                return false;
                            }

//
                            DB::commit();
                            return true;
                        }
                    } else {
                        DB::commit();
                        return true;
                    }

                }
            } else if ($type == 'FOOD TYPES') {
                $foodType = DB::table('food_types')->where('id', $details['process_id'])->first();
                if ($foodType) {
                    $newStatus = $details['status'];
                    $newStage = isset($details['approval_stage']) ? $details['approval_stage'] : ($foodType->approval_stage + 1);
                    
                    $updateData = [
                        'approval_status' => $newStatus,
                        'approval_stage' => $newStage,
                        'updated_by' => $details['created_by'],
                        'updated_at' => now(),
                    ];
                    
                    if (DB::table('food_types')->where('id', $details['process_id'])->update($updateData)) {
                        DB::commit();
                        return true;
                    }
                }
            } else if ($type == 'MENU TYPES') {
                $menuType = DB::table('menu_types')->where('id', $details['process_id'])->first();
                if ($menuType) {
                    $newStatus = $details['status'];
                    $newStage = isset($details['approval_stage']) ? $details['approval_stage'] : (($menuType->approval_stage ?? 0) + 1);
                    
                    $updateData = [
                        'approval_status' => $newStatus,
                        'approval_stage' => $newStage,
                        'updated_by' => $details['created_by'],
                        'updated_at' => now(),
                    ];
                    
                    if (DB::table('menu_types')->where('id', $details['process_id'])->update($updateData)) {
                        DB::commit();
                        return true;
                    }
                }
            }
            DB::rollBack();
        }
        return false;
    }

    public static function nextStatus($decision, $status): ?string
    {
        if ($decision == 'REJECT') {
            if ($status == 'APPROVE') {
                return 'REVIEWED';
            } else if ($status == 'VERIFY') {
                return 'INITIATED';
            } else if ($status == 'INITIATE') {
                return 'CANCELLED';
            }else if ($status == 'REJECTED') {
                return 'REJECTED';
            }
        } else {
            return $status;
        }
        return null;

    }
}
