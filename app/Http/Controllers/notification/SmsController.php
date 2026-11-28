<?php

namespace App\Http\Controllers\notification;

use App\Http\Controllers\common\BaseController;
use App\Models\DataValidation;
use App\Models\notification\SmsLog;
use App\Models\notification\SMSService;
use App\Models\notifications\SMSSender;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use InvalidArgumentException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

class SmsController extends BaseController
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        //
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        //
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        //
    }

    public function sendSms(Request $request): JsonResponse
    {
        $rules = [
            "message" => 'required|string',
            "recipient" => 'required|string',
            "created_by" => 'required|integer',
        ];

        $requestValidator = DataValidation::validate($request->all(), $rules);

        if ($requestValidator['status'] == 0) {
            $result = [
                'status' => 102,
                'message' => $requestValidator['messages']
            ];
            return $this->sendResponse($result, 'Invalid Request', 100);
        } else {

            $recipient_count = 0;
            $sponsor_count = 0;
            if ($request->recipient == 'staff') {
//                count season participants
                $participants = DB::table('users')
                    ->where('status', '=', '1')
                    ->get();
                $recipient = count($participants);

                $recipient_count = $recipient;
            } else if ($request->recipient == 'all-customers') {
                $participants = DB::table('customers')
                    ->get();
                $recipient_count = count($participants);
            } else if ($request->recipient == 'accommodation-customers') {
                $customers = DB::table('customers')
                    ->whereIn('id', function ($query) {
                        $query->select('customer_id')
                            ->from('leases');
                    })
                    ->get();
                $recipient_count = count($customers);
            } else if ($request->recipient == 'chocha-special') {
                $customers = DB::table('temp_special_sms')
                    ->where(DB::raw('length(phone)'), '>=', 9)
                    ->get();

                $recipient_count = count($customers);

            }

            $model = new SMSService();
            $reference = 'SMS' . date('YmdHis');

            $details = [
                'reference_no' => $reference,
                'sms' => $request->message,
                'recipient' => $request->recipient,
                'recipient_count' => $recipient_count,
                'created_by' => $request->created_by,
                'updated_by' => $request->created_by,
                'segments' => $this->calculateSmsSegments($request->message),
            ];
//            return $this->sendResponse($details, 'Success', 100);

            $model->fill($details);
            if ($model->save()) {
                try {
//                    $sendSms = SMSService::sendMessage('255755344162', $request->message, 'BWAMI HOTEL');
                    if ($request->recipient == 'staff') {
                        $participants = DB::table('users')
                            ->where('status', '=', '1')
                            ->whereNot('id', '=', '1')
                            ->get();
                        foreach ($participants as $participant) {
                            $sms = $request->message;
                            $fullName = $participant->first_name . ' ' . $participant->last_name;
                            $fullName = ucwords(strtolower($fullName));
                            $sms = str_replace('[NAME]', $fullName, $sms);
                            try {
                                $sendSms = SMSService::sendMessage($participant->mobile, $sms, 'MASTERMAUZO', [
                                    'category' => 'bulk',
                                    'process_name' => 'staff',
                                    'recipient_name' => $fullName,
                                    'created_by' => $request->created_by,
                                ]);
                            } catch (Exception $ex) {
                            }
                        }
                        $result = [
                            'status' => 101,
                            'message' => 'SMS sent successfully to ' . $request->recipient . ' recipients',
                        ];
                        return $this->sendResponse($result, 'Success', 100);

                    } else if ($request->recipient == 'all-customers') {
                        $participants = DB::table('customers')
                            ->get();
                        foreach ($participants as $participant) {
                            $sms = $request->message;
                            $fullName = $participant->name;
                            $fullName = ucwords(strtolower($fullName));
                            $sms = str_replace('[NAME]', $fullName, $sms);
                            try {
                                $sendSms = SMSService::sendMessage($participant->phone, $sms, 'MASTERMAUZO', [
                                    'category' => 'bulk',
                                    'process_name' => $request->recipient,
                                    'recipient_name' => $fullName,
                                    'created_by' => $request->created_by,
                                ]);
                            } catch (Exception $ex) {
                            }
                        }
                        $result = [
                            'status' => 101,
                            'message' => 'SMS sent successfully to ' . $request->recipient . ' recipients',
                        ];
                        return $this->sendResponse($result, 'Success', 100);
                    } else if ($request->recipient == 'accommodation-customers') {
                        $customers = DB::table('customers')
                            ->whereIn('id', function ($query) {
                                $query->select('customer_id')
                                    ->from('leases');
                            })
                            ->get();
                        foreach ($customers as $participant) {
                            $sms = $request->message;
                            $fullName = $participant->name;
                            $fullName = ucwords(strtolower($fullName));
                            $sms = str_replace('[NAME]', $fullName, $sms);
                            try {
                                $sendSms = SMSService::sendMessage($participant->phone, $sms, 'MASTERMAUZO', [
                                    'category' => 'bulk',
                                    'process_name' => $request->recipient,
                                    'recipient_name' => $fullName,
                                    'created_by' => $request->created_by,
                                ]);
                            } catch (Exception $ex) {
                                $result = [
                                    'status' => 105,
                                    'message' => 'Error: ' . $ex->getMessage(),
                                ];
                                return $this->sendResponse($result, 'Success', 100);
                            }
                        }
                        $result = [
                            'status' => 101,
                            'message' => 'SMS sent successfully to all' . $request->recipient . ' recipients',
                        ];
                        return $this->sendResponse($result, 'Success', 100);
                    }
                    else if ($request->recipient == 'chocha-special') {
                        $customers = DB::table('temp_special_sms')
                            ->where(DB::raw('length(phone)'), '>=', 9)
                            ->get();

//                        $sendSms = SMSService::sendMessage('255755344162', $request->message, 'BWAMI HOTEL');

                        foreach ($customers as $participant) {
                            $sms = $request->message;
                            $fullName = $participant->name;
                            $fullName = ucwords(strtolower($fullName));
                            $sms = str_replace('[NAME]', $fullName, $sms);
                            try {
                                $sendSms = SMSService::sendMessage($participant->phone, $sms, 'MASTERMAUZO', [
                                    'category' => 'bulk',
                                    'process_name' => $request->recipient,
                                    'recipient_name' => $fullName,
                                    'created_by' => $request->created_by,
                                ]);
                            } catch (Exception $ex) {
                                $result = [
                                    'status' => 105,
                                    'message' => 'Error: ' . $ex->getMessage(),
                                ];
                                return $this->sendResponse($result, 'Success', 100);
                            }
                        }
                        $result = [
                            'status' => 101,
                            'message' => 'SMS sent successfully to all' . $request->recipient . ' recipients',
                        ];
                        return $this->sendResponse($result, 'Success', 100);
                    }
                } catch (Exception $ex) {
                    $result = [
                        'status' => 105,
                        'message' => 'Errors :' . $ex->getMessage(),
                        'id' => 0,
                    ];
                    return $this->sendResponse($result, 'Success', 100);
                }


                $result = [
                    'status' => 101,
                    'message' => 'SMS sent successfully to recipients',
                ];
                return $this->sendResponse($result, 'Success', 100);
            } else {
                $result = [
                    'status' => 0,
                    'message' => 'Failed to send SMS',
                ];
                return $this->sendResponse($result, 'Fail', 100);
            }

        }
    }

    public function sendBulkSms(Request $request): JsonResponse
    {
        $prepared = $this->prepareBulkRecipients($request);
        if (isset($prepared['error'])) {
            return $this->sendError($prepared['error'], [], 400);
        }

        $this->storeBulkBatch($request, $prepared);

        $accepted = 0;
        $failed = 0;
        foreach ($prepared['recipients'] as $recipient) {
            $result = SMSService::sendMessage($recipient['number'], $recipient['message'], 'MASTERMAUZO', [
                'category' => $prepared['category'],
                'batch_name' => $prepared['batch_name'] !== '' ? $prepared['batch_name'] : null,
                'process_name' => $prepared['category'],
                'recipient_name' => $recipient['name'] !== '' ? $recipient['name'] : null,
                'created_by' => $request->user()?->id ?? $request->input('created_by'),
            ]);
            if (! empty($result['success'])) {
                $accepted++;
            } else {
                $failed++;
            }
        }

        if ($failed > 0) {
            return $this->sendError(
                'SMS gateway accepted '.$accepted.' of '.count($prepared['recipients']).' recipients',
                [],
                502
            );
        }

        $label = count($prepared['recipients']) === 1 ? 'recipient' : 'recipients';

        return $this->sendResponse(
            [
                'accepted' => $accepted,
                'failed' => 0,
                'batch_name' => $prepared['batch_name'],
            ],
            'SMS accepted for '.$accepted.' '.$label,
            100
        );
    }

    private function prepareBulkRecipients(Request $request): array
    {
        $template = trim((string) ($request->input('message_template') ?? $request->input('message') ?? ''));
        $batchName = trim((string) $request->input('batch_name', ''));

        if (strlen($batchName) > 255) {
            return ['error' => 'Batch name must be 255 characters or fewer.'];
        }

        $recipients = $request->input('recipients');
        if (! is_array($recipients) || $recipients === []) {
            return ['error' => 'At least one recipient is required.'];
        }

        $prepared = [];
        foreach ($recipients as $index => $recipient) {
            $position = $index + 1;
            if (! is_array($recipient)) {
                return ['error' => 'Recipient '.$position.' is invalid.'];
            }

            $name = trim((string) ($recipient['name'] ?? ''));
            $number = $this->validBulkNumber($recipient['number'] ?? $recipient['phone'] ?? null);
            if ($number === null) {
                return ['error' => 'Invalid phone number for recipient '.$position.'.'];
            }

            if ($template === '') {
                $message = trim((string) ($recipient['message'] ?? ''));
                if ($message === '') {
                    return ['error' => 'A message is required.'];
                }
            } else {
                if ($name === '') {
                    return ['error' => 'Recipient name is missing.'];
                }
                $message = str_replace('[NAME]', $name, $template);
            }

            $prepared[] = [
                'number' => $number,
                'name' => $name,
                'message' => $message,
            ];
        }

        return [
            'batch_name' => $batchName,
            'template' => $template,
            'category' => count($prepared) === 1 && $batchName === 'Single SMS' ? 'single' : 'bulk',
            'recipients' => $prepared,
        ];
    }

    private function validBulkNumber(mixed $value): ?string
    {
        if (! is_scalar($value)) {
            return null;
        }

        $number = trim((string) $value);
        if (str_starts_with($number, '+')) {
            $number = substr($number, 1);
        }
        $number = preg_replace('/\s+/', '', $number) ?? '';

        return preg_match('/^[1-9][0-9]{7,14}$/', $number) === 1 ? $number : null;
    }

    private function storeBulkBatch(Request $request, array $prepared): void
    {
        $userId = $request->user()?->id;
        if (! $userId) {
            return;
        }

        try {
            $reference = trim((string) $request->input('request_id', ''));
            $model = new SMSService();
            $model->fill([
                'reference_no' => $reference !== '' ? $reference : SMSService::createReference(),
                'sms' => $prepared['template'] !== '' ? $prepared['template'] : 'Bulk SMS',
                'recipient' => $prepared['batch_name'] !== '' ? $prepared['batch_name'] : 'bulk',
                'recipient_count' => count($prepared['recipients']),
                'created_by' => $userId,
                'updated_by' => $userId,
            ]);
            $model->save();
        } catch (Throwable $exception) {
            Log::warning('SMS batch record could not be saved', [
                'error' => $exception->getMessage(),
            ]);
        }
    }

    public function smsReports(Request $request): JsonResponse
    {
        try {
            $report = SmsLog::report($this->reportFilters($request));
        } catch (InvalidArgumentException $exception) {
            return $this->reportError($exception->getMessage(), 400);
        } catch (Throwable $exception) {
            Log::warning('SMS report failed', [
                'error' => $exception->getMessage(),
            ]);

            return $this->reportError('The SMS report could not be loaded.', 500);
        }

        return response()->json([
            'status' => 'success',
            'message' => 'SMS report retrieved successfully',
            'data' => $report,
        ])->header('Cache-Control', 'no-store, private');
    }

    private function reportFilters(Request $request): array
    {
        $filters = [];

        foreach (['from_date', 'to_date'] as $key) {
            $value = $request->query($key);
            if ($value === null || $value === '') {
                continue;
            }
            if (! is_string($value) || ! $this->validReportDate($value)) {
                throw new InvalidArgumentException($key.' must be a calendar date in YYYY-MM-DD.');
            }
            $filters[$key] = $value;
        }

        if (isset($filters['from_date'], $filters['to_date']) && $filters['from_date'] > $filters['to_date']) {
            throw new InvalidArgumentException('from_date must be on or before to_date.');
        }

        $category = $request->query('category');
        if ($category !== null && $category !== '') {
            if (! in_array($category, ['single', 'bulk'], true)) {
                throw new InvalidArgumentException('category must be single or bulk.');
            }
            $filters['category'] = $category;
        }

        $status = $request->query('status');
        if ($status !== null && $status !== '') {
            if (! in_array($status, ['sent', 'failed'], true)) {
                throw new InvalidArgumentException('status must be sent or failed.');
            }
            $filters['status'] = $status;
        }

        foreach (['batch_name', 'recipient_name', 'recipient', 'process_name', 'provider'] as $key) {
            $value = $request->query($key);
            if (is_string($value) && trim($value) !== '') {
                $filters[$key] = trim($value);
            }
        }

        $filters['page'] = $this->positiveReportInt($request->query('page'), 1, null, 'page');
        $filters['per_page'] = $this->positiveReportInt($request->query('per_page'), 20, 100, 'per_page');

        return $filters;
    }

    private function positiveReportInt(mixed $value, int $default, ?int $cap, string $name): int
    {
        if ($value === null || $value === '') {
            return $default;
        }

        if (! is_scalar($value) || preg_match('/^[1-9][0-9]*$/', (string) $value) !== 1) {
            throw new InvalidArgumentException($name.' must be a positive integer.');
        }

        $number = (int) $value;

        return $cap !== null && $number > $cap ? $cap : $number;
    }

    private function validReportDate(string $value): bool
    {
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) !== 1) {
            return false;
        }

        [$year, $month, $day] = array_map('intval', explode('-', $value));

        return checkdate($month, $day, $year);
    }

    private function reportError(string $message, int $status): JsonResponse
    {
        return response()->json([
            'status' => 'error',
            'message' => $message,
        ], $status)->header('Cache-Control', 'no-store, private');
    }

    public function smsBalance(): JsonResponse
    {
        $balance = (new SMSSender())->checkBalance();

        if (! array_key_exists('available_units', $balance)) {
            return response()->json([
                'success' => false,
                'message' => 'SMS balance could not be confirmed',
            ], 502);
        }

        return response()->json([
            'success' => true,
            'data' => $balance,
        ]);
    }

    public function portalAccess(): JsonResponse
    {
        $access = (new SMSSender())->requestPortalAccess();

        if (! isset($access['url'], $access['expires_in'])) {
            return response()->json([
                'success' => false,
                'message' => 'SMS portal access could not be confirmed',
            ], 502)->header('Cache-Control', 'no-store, private');
        }

        return response()->json([
            'success' => true,
            'data' => $access,
        ])->header('Cache-Control', 'no-store, private');
    }

    function calculateSmsSegments($message) {
        // Define character limits
        $singleSmsLimit = 160; // Characters per SMS without concatenation
        $concatenatedSmsLimit = 153; // Characters per SMS with concatenation

        // Get the length of the message
        $messageLength = strlen($message);

        // Determine the number of segments
        if ($messageLength <= $singleSmsLimit) {
            return 1; // Fits in one SMS
        } else {
            // Use concatenated SMS limits
            return ceil($messageLength / $concatenatedSmsLimit);
        }
    }
}
