<?php

namespace App\Models\notifications;

use App\Models\notification\SmsLog;
use GuzzleHttp\Exception\TransferException;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

class SMSSender extends Model
{
    use HasFactory;

    /**
     * Send one Mastercodes request per recipient.
     * source_addr is kept as an audit label and is not sent to the gateway.
     */
    public function sendSms(array $postData): array
    {
        $message = (string) ($postData['message'] ?? '');
        $sender = (string) ($postData['source_addr'] ?? config('services.mastercodes.sender', ''));
        $recipients = $postData['recipients'] ?? [];
        $context = $this->sendContext($postData, $sender);

        if (! is_array($recipients) || $recipients === []) {
            return $this->batchResult([], $sender, 'No SMS recipients were provided');
        }

        if (! $this->credentialsConfigured()) {
            $this->audit(null, null, $sender, 'failed', 'SMS gateway credentials are not configured');
            foreach ($recipients as $recipient) {
                $rawPhone = is_array($recipient) ? ($recipient['dest_addr'] ?? '') : (string) $recipient;
                $meta = $context;
                $meta['recipient_name'] = is_array($recipient) ? ($recipient['recipient_name'] ?? null) : null;
                $this->recordLog($meta, $message, (string) $rawPhone, 'failed', null, null, 'SMS gateway credentials are not configured', null);
            }

            return $this->batchResult([], $sender, 'SMS gateway credentials are not configured');
        }

        $results = [];
        foreach ($recipients as $recipient) {
            $rawPhone = is_array($recipient) ? ($recipient['dest_addr'] ?? '') : (string) $recipient;
            $meta = $context;
            $meta['recipient_name'] = is_array($recipient) ? ($recipient['recipient_name'] ?? null) : null;
            $results[] = $this->sendOne((string) $rawPhone, $message, $sender, $meta);
        }

        $failed = count(array_filter($results, fn (array $row) => ! $row['success']));
        $messageText = $failed === 0
            ? 'SMS accepted by gateway'
            : 'SMS gateway did not accept every recipient';

        return $this->batchResult($results, $sender, $messageText);
    }

    public function checkBalance(): array
    {
        if (! $this->credentialsConfigured()) {
            return [
                'error' => 'SMS gateway credentials are not configured',
                'status' => 0,
            ];
        }

        try {
            $response = $this->gatewayRequest()->get($this->endpoint('balance'));
        } catch (ConnectionException|TransferException $exception) {
            return [
                'error' => 'SMS balance lookup failed',
                'status' => 0,
            ];
        }

        $data = $this->responseData($response);
        if (! $response->successful() || ! is_array($data) || ! array_key_exists('available_units', $data)) {
            return [
                'error' => 'SMS balance lookup failed',
                'status' => $response->status(),
            ];
        }

        return $data;
    }

    public function requestPortalAccess(): array
    {
        if (! $this->credentialsConfigured()) {
            return ['error' => 'SMS portal access could not be confirmed'];
        }

        try {
            $response = $this->gatewayRequest()->post($this->endpoint('portal-access'));
        } catch (ConnectionException|TransferException $exception) {
            return ['error' => 'SMS portal access could not be confirmed'];
        }

        $data = $this->responseData($response);
        $url = is_array($data) ? ($data['url'] ?? null) : null;
        $expiresIn = is_array($data) ? ($data['expires_in'] ?? null) : null;

        if (! $response->successful() || ! $this->validPortalUrl($url) || ! is_int($expiresIn) || $expiresIn < 1) {
            return ['error' => 'SMS portal access could not be confirmed'];
        }

        return [
            'url' => $url,
            'expires_in' => $expiresIn,
        ];
    }

    public static function normalizeRecipient(string $phone): ?string
    {
        $phone = trim($phone);
        if ($phone === '') {
            return null;
        }

        if (str_starts_with($phone, '+')) {
            $digits = preg_replace('/\D/', '', $phone);

            return $digits === '' ? null : '+'.$digits;
        }

        if (str_starts_with($phone, '00')) {
            $digits = preg_replace('/\D/', '', substr($phone, 2));

            return $digits === '' ? null : '+'.$digits;
        }

        $digits = preg_replace('/\D/', '', $phone);
        if ($digits === null || $digits === '') {
            return null;
        }

        if (str_starts_with($digits, '0') && strlen($digits) === 10) {
            return '+255'.substr($digits, 1);
        }

        if (strlen($digits) === 9) {
            return '+255'.$digits;
        }

        if (strlen($digits) > 9) {
            return '+'.$digits;
        }

        return null;
    }

    private function sendOne(string $rawPhone, string $message, string $sender, array $meta): array
    {
        $recipient = self::normalizeRecipient($rawPhone);
        $requestId = (string) Str::uuid();

        if ($recipient === null) {
            $this->audit($requestId, $rawPhone, $sender, 'failed', 'Invalid recipient number');
            $this->recordLog($meta, $message, $rawPhone, 'failed', $requestId, null, 'Invalid recipient number', null);

            return $this->messageResult(false, $rawPhone, $requestId, null, 'failed', 'Invalid recipient number');
        }

        $payload = [
            'request_id' => $requestId,
            'recipient' => $recipient,
            'message' => $message,
        ];

        $response = null;
        $error = null;

        for ($attempt = 1; $attempt <= 2; $attempt++) {
            try {
                $response = $this->gatewayRequest()->post($this->endpoint('send'), $payload);
                $error = null;

                if ($response->serverError() && $attempt === 1) {
                    usleep(200000);
                    continue;
                }

                break;
            } catch (ConnectionException|TransferException $exception) {
                $response = null;
                $error = 'SMS gateway connection failed';

                if ($attempt === 1) {
                    usleep(200000);
                    continue;
                }
            }
        }

        if ($response === null) {
            $this->audit($requestId, $recipient, $sender, 'failed', $error);
            $this->recordLog($meta, $message, $recipient, 'failed', $requestId, null, $error, null);

            return $this->messageResult(false, $recipient, $requestId, null, 'failed', $error);
        }

        $decoded = $this->decodeResponse($response);
        $gatewayMessage = is_array($decoded) ? ($decoded['data']['messages'][0] ?? null) : null;
        $status = is_array($gatewayMessage) ? ($gatewayMessage['status'] ?? null) : null;
        $externalId = $this->externalId($decoded, is_array($gatewayMessage) ? $gatewayMessage : null);
        $accepted = $response->successful() && $status === 'sent';

        if (! $accepted) {
            $error = $this->failureReason($response, $decoded, $status);
        }

        $outcome = $accepted ? 'sent' : 'failed';
        $this->audit($requestId, $recipient, $sender, $outcome, $error, $externalId, $response->status());
        $this->recordLog($meta, $message, $recipient, $outcome, $requestId, $externalId, $error, $response->status());

        return $this->messageResult($accepted, $recipient, $requestId, $externalId, $outcome, $error);
    }

    private function sendContext(array $postData, string $sender): array
    {
        $category = $postData['category'] ?? 'single';

        return [
            'category' => in_array($category, ['single', 'bulk'], true) ? $category : 'single',
            'batch_name' => $this->limitedText($postData['batch_name'] ?? null, 255),
            'process_name' => $this->limitedText($postData['process_name'] ?? null, 255),
            'created_by' => is_numeric($postData['created_by'] ?? null) ? (int) $postData['created_by'] : null,
            'sender' => $this->limitedText($sender, 255),
        ];
    }

    private function recordLog(array $meta, string $message, string $recipient, string $status, ?string $requestId, ?string $externalId, ?string $error, ?int $httpStatus): void
    {
        try {
            SmsLog::query()->create([
                'recipient' => mb_substr($recipient, 0, 32),
                'recipient_name' => $this->limitedText($meta['recipient_name'] ?? null, 255),
                'message' => $message,
                'status' => $status,
                'category' => $meta['category'] ?? 'single',
                'batch_name' => $this->limitedText($meta['batch_name'] ?? null, 255),
                'provider' => 'mastercodes',
                'process_name' => $this->limitedText($meta['process_name'] ?? null, 255),
                'sender' => $this->limitedText($meta['sender'] ?? null, 255),
                'external_id' => $externalId,
                'request_id' => $requestId,
                'api_response_raw' => json_encode([
                    'http_status' => $httpStatus,
                    'status' => $status,
                    'external_id' => $externalId,
                    'error' => $error,
                ]),
                'error_message' => $error,
                'message_length' => mb_strlen($message),
                'sms_count' => max(1, (int) ceil(max(1, mb_strlen($message)) / 160)),
                'created_by' => $meta['created_by'] ?? null,
            ]);
        } catch (Throwable $exception) {
            Log::warning('SMS audit record could not be saved', [
                'error' => $exception->getMessage(),
            ]);
        }
    }

    private function limitedText(mixed $value, int $limit): ?string
    {
        if (! is_scalar($value)) {
            return null;
        }

        $text = trim((string) $value);

        return $text === '' ? null : mb_substr($text, 0, $limit);
    }

    private function gatewayRequest()
    {
        return Http::withHeaders([
            'X-Sender-Key' => (string) config('services.mastercodes.key'),
            'X-Sender-Secret' => (string) config('services.mastercodes.secret'),
            'Accept' => 'application/json',
        ])->connectTimeout(5)
            ->timeout(10)
            ->withoutRedirecting();
    }

    private function validPortalUrl(mixed $url): bool
    {
        if (! is_string($url) || $url === '') {
            return false;
        }

        $parts = parse_url($url);
        $host = strtolower((string) ($parts['host'] ?? ''));

        return ($parts['scheme'] ?? '') === 'https'
            && ($host === 'mastercodes.co.tz' || str_ends_with($host, '.mastercodes.co.tz'));
    }

    private function credentialsConfigured(): bool
    {
        return filled(config('services.mastercodes.key')) && filled(config('services.mastercodes.secret'));
    }

    private function endpoint(string $path): string
    {
        $base = rtrim((string) config('services.mastercodes.url'), '/');
        if (str_ends_with($base, '/send')) {
            $base = substr($base, 0, -strlen('/send'));
        }

        return $base.'/'.ltrim($path, '/');
    }

    private function decodeResponse(Response $response): ?array
    {
        try {
            $decoded = $response->json();
        } catch (Throwable) {
            return null;
        }

        return is_array($decoded) ? $decoded : null;
    }

    private function responseData(Response $response): mixed
    {
        $decoded = $this->decodeResponse($response);

        return is_array($decoded) ? ($decoded['data'] ?? null) : null;
    }

    private function externalId(?array $decoded, ?array $gatewayMessage): ?string
    {
        $candidates = [
            $gatewayMessage['id'] ?? null,
            $gatewayMessage['message_id'] ?? null,
            $decoded['data']['id'] ?? null,
            $decoded['data']['message_id'] ?? null,
            $decoded['id'] ?? null,
            $decoded['message_id'] ?? null,
        ];

        foreach ($candidates as $candidate) {
            if (is_scalar($candidate) && (string) $candidate !== '') {
                return (string) $candidate;
            }
        }

        return null;
    }

    private function failureReason(Response $response, ?array $decoded, mixed $status): string
    {
        if ($decoded === null) {
            return 'SMS gateway returned an invalid response';
        }

        if (! $response->successful()) {
            return 'SMS gateway rejected the message';
        }

        if ($status === null || $status === '') {
            return 'SMS gateway did not confirm acceptance';
        }

        return 'SMS gateway status: '.$status;
    }

    private function audit(?string $requestId, ?string $recipient, string $sender, string $status, ?string $error = null, ?string $externalId = null, ?int $httpStatus = null): void
    {
        $context = array_filter([
            'provider' => 'mastercodes',
            'request_id' => $requestId,
            'recipient' => $recipient,
            'sender' => $sender,
            'status' => $status,
            'external_id' => $externalId,
            'http_status' => $httpStatus,
            'error' => $error,
        ], fn ($value) => $value !== null && $value !== '');

        if ($status === 'sent') {
            Log::info('SMS gateway accepted message', $context);

            return;
        }

        Log::warning('SMS gateway did not accept message', $context);
    }

    private function messageResult(bool $success, string $recipient, string $requestId, ?string $externalId, string $status, ?string $error): array
    {
        return [
            'success' => $success,
            'recipient' => $recipient,
            'request_id' => $requestId,
            'external_id' => $externalId,
            'status' => $status,
            'error' => $error,
        ];
    }

    private function batchResult(array $results, string $sender, string $message): array
    {
        $accepted = count(array_filter($results, fn (array $row) => $row['success']));

        return [
            'success' => $results !== [] && $accepted === count($results),
            'message' => $message,
            'provider' => 'mastercodes',
            'sender' => $sender,
            'data' => [
                'results' => $results,
                'accepted' => $accepted,
                'failed' => count($results) - $accepted,
            ],
        ];
    }
}
