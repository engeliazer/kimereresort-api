<?php

namespace App\Http\Controllers\common;

use App\Http\Controllers\common\BaseController;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class ApprovalProcessController extends BaseController
{
    /**
     * Get all approval processes.
     *
     * GET /api/approval/processes
     */
    public function listProcesses(): JsonResponse
    {
        try {
            $processes = DB::table('approval_processes')
                ->select('id', 'process_key', 'name', 'is_active', 'created_by', 'updated_by', 'created_at', 'updated_at')
                ->orderBy('process_key')
                ->get();

            if ($processes->isEmpty()) {
                return $this->sendResponse([
                    'status'    => 404,
                    'message'   => 'No approval processes found',
                    'processes' => [],
                    'total'     => 0,
                ], 'No approval processes found', 404);
            }

            return $this->sendResponse([
                'status'    => 100,
                'message'   => 'Approval processes retrieved successfully',
                'processes' => $processes,
                'total'     => $processes->count(),
            ], 'Approval processes retrieved successfully', 200);
        } catch (\Exception $e) {
            return $this->sendResponse([
                'status'  => 500,
                'message' => 'Error retrieving approval processes',
                'error'   => $e->getMessage(),
            ], 'Error retrieving approval processes', 500);
        }
    }

    /**
     * Get approval steps for a given approval process.
     *
     * GET /api/approval/processes/{processId}/steps
     */
    public function getSteps(int $processId): JsonResponse
    {
        try {
            $process = DB::table('approval_processes')
                ->select('id', 'process_key', 'name', 'is_active')
                ->where('id', $processId)
                ->first();

            if (!$process) {
                return $this->sendResponse([
                    'status'  => 404,
                    'message' => 'Approval process not found',
                ], 'Approval process not found', 404);
            }

            $steps = DB::table('approval_steps')
                ->select(
                    'id',
                    'process_id',
                    'level_id',
                    'level_key',
                    'label',
                    'is_final',
                    'required_role_id',
                    'can_reject',
                    'can_send_back',
                    'is_active',
                    'created_at',
                    'updated_at'
                )
                ->where('process_id', $processId)
                ->orderBy('level_id')
                ->get();

            return $this->sendResponse([
                'status'   => 100,
                'message'  => 'Approval steps retrieved successfully',
                'process'  => $process,
                'steps'    => $steps,
                'total'    => $steps->count(),
            ], 'Approval steps retrieved successfully', 200);
        } catch (\Exception $e) {
            return $this->sendResponse([
                'status'  => 500,
                'message' => 'Error retrieving approval steps',
                'error'   => $e->getMessage(),
            ], 'Error retrieving approval steps', 500);
        }
    }

    /**
     * Create or replace approval steps for a given approval process.
     *
     * The frontend sends the full list of steps for one process in a single request.
     * Existing steps for that process are deleted and replaced with the submitted list.
     *
     * POST /api/approval/processes/{processId}/steps
     */
    public function saveSteps(Request $request, int $processId): JsonResponse
    {
        try {
            // Validate request payload
            $validated = $request->validate([
                'steps' => 'required|array|min:1',

                'steps.*.level_id' => 'required|integer|min:1',

                'steps.*.level_key' => [
                    'required',
                    'string',
                    Rule::in(['VERIFIED', 'REVIEWED', 'APPROVED', 'PROCESSED']),
                ],

                'steps.*.label' => 'required|string',

                'steps.*.is_final' => 'boolean',
                'steps.*.required_role_id' => 'nullable|integer|exists:roles,id',
                'steps.*.can_reject' => 'boolean',
                'steps.*.can_send_back' => 'boolean',
                'steps.*.is_active' => 'boolean',
            ]);

            // Ensure the approval process exists
            $process = DB::table('approval_processes')->where('id', $processId)->first();
            if (!$process) {
                return $this->sendResponse([
                    'status' => 404,
                    'message' => 'Approval process not found',
                ], 'Approval process not found', 404);
            }

            $steps = $validated['steps'];

            // Normalize ordering by level_id
            usort($steps, static function (array $a, array $b): int {
                return $a['level_id'] <=> $b['level_id'];
            });

            DB::beginTransaction();

            // Replace existing steps for this process
            DB::table('approval_steps')->where('process_id', $processId)->delete();

            $now = now();
            $rows = [];

            foreach ($steps as $step) {
                $rows[] = [
                    'process_id'       => $processId,
                    'level_id'         => $step['level_id'],
                    'level_key'        => $step['level_key'],
                    'label'            => $step['label'],
                    'is_final'         => $step['is_final'] ?? false,
                    'required_role_id' => $step['required_role_id'] ?? null,
                    'can_reject'       => $step['can_reject'] ?? false,
                    'can_send_back'    => $step['can_send_back'] ?? false,
                    'is_active'        => $step['is_active'] ?? true,
                    'created_at'       => $now,
                    'updated_at'       => $now,
                ];
            }

            DB::table('approval_steps')->insert($rows);

            DB::commit();

            return $this->sendResponse([
                'status'      => 100,
                'message'     => 'Approval steps saved successfully',
                'process_id'  => $processId,
                'steps_count' => count($steps),
                'steps'       => $steps,
            ], 'Approval steps saved successfully', 200);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return $this->sendResponse([
                'status'  => 400,
                'message' => 'Validation failed',
                'errors'  => $e->errors(),
            ], 'Validation failed', 400);
        } catch (\Exception $e) {
            DB::rollBack();

            return $this->sendResponse([
                'status'  => 500,
                'message' => 'Error saving approval steps',
                'error'   => $e->getMessage(),
            ], 'Error saving approval steps', 500);
        }
    }

    /**
     * Reset approval steps for a given process by clearing all steps.
     *
     * After this call, the process will have **no** configured steps and
     * the client is expected to recreate them via the saveSteps endpoint.
     *
     * POST /api/approval/processes/{processId}/steps/reset
     */
    public function resetSteps(int $processId): JsonResponse
    {
        try {
            $process = DB::table('approval_processes')
                ->select('id', 'process_key', 'name')
                ->where('id', $processId)
                ->first();

            if (!$process) {
                return $this->sendResponse([
                    'status'  => 404,
                    'message' => 'Approval process not found',
                ], 'Approval process not found', 404);
            }

            DB::beginTransaction();

            // Delete all existing steps for this process; do NOT reinsert defaults
            DB::table('approval_steps')->where('process_id', $processId)->delete();

            DB::commit();

            return $this->sendResponse([
                'status'      => 100,
                'message'     => 'Approval steps cleared successfully',
                'process'     => $process,
                'steps_count' => 0,
                'steps'       => [],
            ], 'Approval steps cleared successfully', 200);
        } catch (\Exception $e) {
            DB::rollBack();

            return $this->sendResponse([
                'status'  => 500,
                'message' => 'Error resetting approval steps',
                'error'   => $e->getMessage(),
            ], 'Error resetting approval steps', 500);
        }
    }

    /**
     * Determine the current required approval step for a process instance.
     *
     * POST /api/approval/current-step
     *
     * Request:
     *  - process_name (string)      : e.g. 'STOCK REQUISITION', 'PURCHASE REQUEST'
     *  - process_id (int)          : business record id (e.g. stock_requisitions.id)
     *  - approval_process_id (int) : approval_processes.id
     */
    public function currentStep(Request $request): JsonResponse
    {
        try {
            $data = $request->validate([
                'process_name'       => 'required|string|max:50',
                'process_id'         => 'required|integer',
                'approval_process_id'=> 'required|integer|exists:approval_processes,id',
            ]);

            $processName      = $data['process_name'];
            $businessId       = $data['process_id'];
            $approvalProcessId= $data['approval_process_id'];

            // Ensure approval process exists
            $approvalProcess = DB::table('approval_processes')
                ->select('id', 'process_key', 'name', 'is_active')
                ->where('id', $approvalProcessId)
                ->first();

            if (!$approvalProcess) {
                return $this->sendResponse([
                    'status'  => 404,
                    'message' => 'Approval process not found',
                ], 'Approval process not found', 404);
            }

            // Get the latest approval record for this business process
            $lastApproval = DB::table('approvals')
                ->where('process_name', $processName)
                ->where('process_id', $businessId)
                ->orderByDesc('id')
                ->first();

            // If no approvals yet: first active step for this approval_process
            if (!$lastApproval) {
                $nextStep = DB::table('approval_steps')
                    ->where('process_id', $approvalProcessId)
                    ->where('is_active', true)
                    ->orderBy('level_id')
                    ->first();

                if (!$nextStep) {
                    return $this->sendResponse([
                        'status'  => 404,
                        'message' => 'No approval steps configured for this process',
                        'process' => $approvalProcess,
                    ], 'No approval steps configured for this process', 404);
                }

                return $this->sendResponse([
                    'status'          => 100,
                    'message'         => 'Initial approval step resolved successfully',
                    'process'         => $approvalProcess,
                    'has_history'     => false,
                    'last_approval'   => null,
                    'next_step'       => $nextStep,
                    'is_complete'     => false,
                ], 'Initial approval step resolved successfully', 200);
            }

            // There is approval history; use next_level_id to resolve the next step
            $nextLevelId = $lastApproval->next_level_id ?? null;

            // If next_level_id is null or last approval is final, there is no further step
            if ($nextLevelId === null || (!empty($lastApproval->is_final) && $lastApproval->is_final)) {
                return $this->sendResponse([
                    'status'        => 100,
                    'message'       => 'Approval flow is complete for this process instance',
                    'process'       => $approvalProcess,
                    'has_history'   => true,
                    'last_approval' => $lastApproval,
                    'next_step'     => null,
                    'is_complete'   => true,
                ], 'Approval flow is complete for this process instance', 200);
            }

            $nextStep = DB::table('approval_steps')
                ->where('process_id', $approvalProcessId)
                ->where('level_id', $nextLevelId)
                ->where('is_active', true)
                ->first();

            if (!$nextStep) {
                return $this->sendResponse([
                    'status'        => 400,
                    'message'       => 'Next approval level is misconfigured or not found',
                    'process'       => $approvalProcess,
                    'has_history'   => true,
                    'last_approval' => $lastApproval,
                ], 'Next approval level is misconfigured or not found', 400);
            }

            return $this->sendResponse([
                'status'        => 100,
                'message'       => 'Next approval step resolved successfully',
                'process'       => $approvalProcess,
                'has_history'   => true,
                'last_approval' => $lastApproval,
                'next_step'     => $nextStep,
                'is_complete'   => false,
            ], 'Next approval step resolved successfully', 200);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return $this->sendResponse([
                'status'  => 400,
                'message' => 'Validation failed',
                'errors'  => $e->errors(),
            ], 'Validation failed', 400);
        } catch (\Exception $e) {
            return $this->sendResponse([
                'status'  => 500,
                'message' => 'Error resolving current approval step',
                'error'   => $e->getMessage(),
            ], 'Error resolving current approval step', 500);
        }
    }
}

