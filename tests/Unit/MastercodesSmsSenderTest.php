<?php

use App\Http\Controllers\notification\SmsController;
use App\Models\auth\User;
use App\Models\notification\SmsLog;
use App\Models\notification\SMSService;
use App\Models\notifications\SMSSender;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Request;
use Illuminate\Log\Events\MessageLogged;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;

uses(Tests\TestCase::class);

beforeEach(function () {
    config([
        'services.mastercodes.key' => 'test-sender-key',
        'services.mastercodes.secret' => 'test-sender-secret',
        'services.mastercodes.sender' => 'MASTERMAUZO',
        'services.mastercodes.url' => 'https://api.mastercodes.co.tz/api/v1/gateway/sms',
    ]);
    Event::fake([MessageLogged::class]);
});

function acceptedGatewayResponse(string $id = 'gw-1'): array
{
    return [
        'data' => [
            'messages' => [
                ['status' => 'sent', 'id' => $id],
            ],
        ],
    ];
}

it('posts a local number to mastercodes and treats sent as acceptance', function () {
    Http::fake([
        'https://api.mastercodes.co.tz/api/v1/gateway/sms/send' => function ($request, $options) {
            expect($options['timeout'])->toBe(10)
                ->and($options['connect_timeout'])->toBe(5)
                ->and($options['allow_redirects'])->toBeFalse();

            return Http::response(acceptedGatewayResponse(), 200);
        },
    ]);

    $result = (new SMSSender())->sendSms([
        'source_addr' => 'MASTERMAUZO',
        'message' => 'Hello from Kimere',
        'recipients' => [
            ['recipient_id' => '1', 'dest_addr' => '0712345678'],
        ],
    ]);

    expect($result['success'])->toBeTrue()
        ->and($result['provider'])->toBe('mastercodes')
        ->and($result['sender'])->toBe('MASTERMAUZO')
        ->and($result['data']['accepted'])->toBe(1)
        ->and($result['data']['results'][0]['external_id'])->toBe('gw-1')
        ->and($result['data']['results'][0]['recipient'])->toBe('+255712345678');

    Http::assertSent(function ($request) {
        return $request->url() === 'https://api.mastercodes.co.tz/api/v1/gateway/sms/send'
            && $request->hasHeader('X-Sender-Key', 'test-sender-key')
            && $request->hasHeader('X-Sender-Secret', 'test-sender-secret')
            && $request['recipient'] === '+255712345678'
            && $request['message'] === 'Hello from Kimere'
            && ! array_key_exists('source_addr', $request->data())
            && ! array_key_exists('sender', $request->data());
    });

    Event::assertDispatched(MessageLogged::class, function ($log) {
        $encoded = json_encode($log->context);

        return $log->level === 'info'
            && ($log->context['provider'] ?? null) === 'mastercodes'
            && ! str_contains($encoded, 'Hello from Kimere')
            && ! str_contains($encoded, 'test-sender-secret');
    });
});

it('preserves an explicit international number', function () {
    Http::fake([
        '*' => Http::response(acceptedGatewayResponse(), 200),
    ]);

    SMSService::sendMessage('+254712345678', 'International', 'MASTERMAUZO');

    Http::assertSent(fn ($request) => $request['recipient'] === '+254712345678');
});

it('prefixes stored tanzanian numbers with +255', function (string $phone) {
    expect(SMSSender::normalizeRecipient($phone))->toBe('+255712345678');
})->with([
    '0712345678',
    '712345678',
    '255712345678',
    '+255712345678',
]);

it('retries a server error once with the same request id', function () {
    Http::fakeSequence()
        ->push(['error' => 'unavailable'], 500)
        ->push(acceptedGatewayResponse('gw-retry'), 200);

    $result = (new SMSSender())->sendSms([
        'source_addr' => 'MASTERMAUZO',
        'message' => 'Retry me',
        'recipients' => [
            ['dest_addr' => '255712345678'],
        ],
    ]);

    expect($result['success'])->toBeTrue()
        ->and($result['data']['results'][0]['external_id'])->toBe('gw-retry');

    Http::assertSentCount(2);
    $recorded = Http::recorded();
    expect($recorded[0][0]['request_id'])->toBe($recorded[1][0]['request_id']);
});

it('retries a connection failure once', function () {
    $attempts = 0;
    Http::fake(function () use (&$attempts) {
        $attempts++;
        if ($attempts === 1) {
            throw new ConnectionException('timed out');
        }

        return Http::response(acceptedGatewayResponse(), 200);
    });

    $result = (new SMSSender())->sendSms([
        'message' => 'Timeout',
        'recipients' => [
            ['dest_addr' => '+255712345678'],
        ],
    ]);

    expect($result['success'])->toBeTrue()
        ->and($attempts)->toBe(2);
});

it('does not retry a rejected gateway status', function () {
    Http::fake([
        '*' => Http::response([
            'data' => ['messages' => [['status' => 'rejected']]],
        ], 200),
    ]);

    $result = (new SMSSender())->sendSms([
        'message' => 'No',
        'recipients' => [
            ['dest_addr' => '0712345678'],
        ],
    ]);

    expect($result['success'])->toBeFalse()
        ->and($result['data']['failed'])->toBe(1);
    Http::assertSentCount(1);
});

it('fails an invalid gateway payload without treating it as sent', function () {
    Http::fake([
        '*' => Http::response('not-json', 200),
    ]);

    $result = (new SMSSender())->sendSms([
        'message' => 'Broken',
        'recipients' => [
            ['dest_addr' => '0712345678'],
        ],
    ]);

    expect($result['success'])->toBeFalse()
        ->and($result['data']['results'][0]['error'])->toBe('SMS gateway returned an invalid response');
});

it('does not call the gateway when credentials are missing', function () {
    config([
        'services.mastercodes.key' => '',
        'services.mastercodes.secret' => '',
    ]);
    Http::fake();

    $result = (new SMSSender())->sendSms([
        'message' => 'Missing',
        'recipients' => [
            ['dest_addr' => '0712345678'],
        ],
    ]);

    expect($result['success'])->toBeFalse()
        ->and($result['message'])->toBe('SMS gateway credentials are not configured');
    Http::assertNothingSent();
});

it('requires every recipient to be accepted', function () {
    Http::fakeSequence()
        ->push(acceptedGatewayResponse('one'), 200)
        ->push(['data' => ['messages' => [['status' => 'failed']]]], 200);

    $result = (new SMSSender())->sendSms([
        'message' => 'Batch',
        'recipients' => [
            ['dest_addr' => '0712345678'],
            ['dest_addr' => '0787654321'],
        ],
    ]);

    expect($result['success'])->toBeFalse()
        ->and($result['data']['accepted'])->toBe(1)
        ->and($result['data']['failed'])->toBe(1);
    Http::assertSentCount(2);
    expect(Http::recorded()[0][0]['request_id'])->not->toBe(Http::recorded()[1][0]['request_id']);
});

it('sends password reset text through mastercodes', function () {
    Http::fake([
        '*' => Http::response(acceptedGatewayResponse(), 200),
    ]);

    $result = User::sendResetPassword('255712345678', '12345', 'user@example.com');

    expect($result['success'])->toBeTrue();
    Http::assertSent(function ($request) {
        return $request['recipient'] === '+255712345678'
            && str_contains($request['message'], '12345')
            && ! isset($request['source_addr']);
    });
});

it('returns a zero balance when the gateway confirms it', function () {
    Http::fake([
        'https://api.mastercodes.co.tz/api/v1/gateway/sms/balance' => Http::response([
            'data' => [
                'available_units' => 0,
                'reserved_units' => 0,
                'sender_name' => 'MASTERMAUZO',
            ],
        ], 200),
    ]);

    $balance = (new SMSSender())->checkBalance();

    expect($balance['available_units'])->toBe(0);
});

it('reports a balance lookup failure when the gateway response cannot be confirmed', function () {
    Http::fake([
        '*' => Http::response('nope', 502),
    ]);

    $failed = (new SMSSender())->checkBalance();

    expect($failed['error'])->toBe('SMS balance lookup failed')
        ->and($failed)->not->toHaveKey('available_units');
});

function useSmsLogTable(): void
{
    Schema::dropIfExists('sms_logs');
    $migration = require database_path('migrations/2026_11_28_234200_create_sms_logs_table.php');
    $migration->up();
}

it('registers the authenticated sms reports route', function () {
    $this->getJson('/api/sms/reports')->assertUnauthorized();
});

it('rejects an invalid sms report filter', function () {
    $request = Request::create('/api/sms/reports', 'GET', [
        'category' => 'broadcast',
    ]);

    $response = app(SmsController::class)->smsReports($request);

    expect($response->status())->toBe(400)
        ->and($response->headers->get('Cache-Control'))->toBe('no-store, private')
        ->and($response->getData(true)['message'])->toBe('category must be single or bulk.');
});

it('summarizes every matching sms log independently of the page', function () {
    useSmsLogTable();
    SmsLog::query()->create([
        'recipient' => '+255712345678',
        'recipient_name' => 'Hamis',
        'message' => 'Dear Hamis, welcome.',
        'status' => 'sent',
        'category' => 'bulk',
        'batch_name' => 'November welcome messages',
        'provider' => 'mastercodes',
        'process_name' => 'bulk',
        'sms_count' => 2,
        'message_length' => 161,
    ]);
    SmsLog::query()->create([
        'recipient' => '+255787654321',
        'recipient_name' => 'Asha',
        'message' => 'Could not send',
        'status' => 'failed',
        'category' => 'bulk',
        'batch_name' => 'November welcome messages',
        'provider' => 'mastercodes',
        'process_name' => 'bulk',
        'sms_count' => 1,
        'message_length' => 14,
        'error_message' => 'SMS gateway rejected the message',
    ]);

    $request = Request::create('/api/sms/reports', 'GET', [
        'category' => 'bulk',
        'batch_name' => 'November welcome messages',
        'recipient_name' => 'Ham',
        'page' => 1,
        'per_page' => 20,
    ]);

    $response = app(SmsController::class)->smsReports($request);
    $payload = $response->getData(true);

    expect($response->status())->toBe(200)
        ->and($payload['status'])->toBe('success')
        ->and($payload['data']['summary'])->toMatchArray([
            'total_messages' => 1,
            'sent' => 1,
            'failed' => 0,
            'total_sms_count' => 2,
            'sent_sms_count' => 2,
            'failed_sms_count' => 0,
            'unique_recipients' => 1,
        ])
        ->and($payload['data']['logs'][0]['recipient_name'])->toBe('Hamis')
        ->and($payload['data']['logs'][0]['response'])->toBe('Gateway accepted the message');
});

it('returns zero totals when no sms logs match', function () {
    useSmsLogTable();

    $response = app(SmsController::class)->smsReports(Request::create('/api/sms/reports', 'GET'));
    $data = $response->getData(true)['data'];

    expect($data['logs'])->toBe([])
        ->and($data['summary']['total_messages'])->toBe(0)
        ->and($data['pagination'])->toMatchArray([
            'total' => 0,
            'page' => 1,
            'per_page' => 20,
            'total_pages' => 0,
        ]);
});

it('registers the authenticated bulk sms route', function () {
    $this->postJson('/api/send-sms/bulk', [])->assertUnauthorized();
});

it('personalizes each bulk recipient before sending', function () {
    Http::fake([
        '*' => Http::response(acceptedGatewayResponse(), 200),
    ]);

    $request = Request::create('/api/send-sms/bulk', 'POST', [
        'batch_name' => 'November welcome messages',
        'message_template' => 'Dear [NAME], welcome.',
        'recipients' => [
            ['number' => '255712345678', 'name' => 'Hamis'],
            ['number' => '+255787654321', 'name' => 'Asha'],
        ],
    ]);

    $response = app(SmsController::class)->sendBulkSms($request);
    $payload = $response->getData(true);

    expect($response->status())->toBe(200)
        ->and($payload['success'])->toBeTrue()
        ->and($payload['status'])->toBe(100)
        ->and($payload['data']['accepted'])->toBe(2);

    $messages = collect(Http::recorded())->map(fn ($pair) => $pair[0]['message'])->all();
    expect($messages)->toContain('Dear Hamis, welcome.')
        ->and($messages)->toContain('Dear Asha, welcome.');
});

it('rejects an invalid bulk number before calling the gateway', function () {
    Http::fake();

    $request = Request::create('/api/send-sms/bulk', 'POST', [
        'message_template' => 'Hello [NAME]',
        'recipients' => [
            ['number' => '0700000001', 'name' => 'Hamis'],
        ],
    ]);

    $response = app(SmsController::class)->sendBulkSms($request);

    expect($response->status())->toBe(400)
        ->and($response->getData(true)['message'])->toBe('Invalid phone number for recipient 1.');
    Http::assertNothingSent();
});

it('rejects a bulk recipient with no name before calling the gateway', function () {
    Http::fake();

    $request = Request::create('/api/send-sms/bulk', 'POST', [
        'message' => 'Hello [NAME]',
        'recipients' => [
            ['number' => '255712345678', 'name' => '   '],
        ],
    ]);

    $response = app(SmsController::class)->sendBulkSms($request);

    expect($response->status())->toBe(400)
        ->and($response->getData(true)['message'])->toBe('Recipient name is missing.');
    Http::assertNothingSent();
});

it('sends a legacy per-recipient message when no shared template is present', function () {
    Http::fake([
        '*' => Http::response(acceptedGatewayResponse(), 200),
    ]);

    $request = Request::create('/api/send-sms/bulk', 'POST', [
        'recipients' => [
            ['phone' => '255712345678', 'message' => 'Hello Hamis'],
        ],
    ]);

    $response = app(SmsController::class)->sendBulkSms($request);

    expect($response->getData(true)['success'])->toBeTrue();
    Http::assertSent(fn ($request) => $request['recipient'] === '+255712345678'
        && $request['message'] === 'Hello Hamis');
});

it('registers the authenticated sms balance route', function () {
    $this->getJson('/api/sms/sms-balance')->assertUnauthorized();
});

it('returns confirmed balance units from the sms balance route handler', function () {
    Http::fake([
        'https://api.mastercodes.co.tz/api/v1/gateway/sms/balance' => Http::response([
            'data' => [
                'available_units' => 1500,
                'reserved_units' => 0,
                'sender_name' => 'MASTERMAUZO',
                'top_up_url' => 'https://mastercodes.co.tz/account/home/sms?tab=purchase',
            ],
        ], 200),
    ]);

    $response = app(SmsController::class)->smsBalance();
    $payload = $response->getData(true);

    expect($response->status())->toBe(200)
        ->and($payload['success'])->toBeTrue()
        ->and($payload['data']['available_units'])->toBe(1500);
});

it('returns http 502 when the sms balance cannot be confirmed', function () {
    Http::fake([
        '*' => Http::response('nope', 500),
    ]);

    $response = app(SmsController::class)->smsBalance();

    expect($response->status())->toBe(502)
        ->and($response->getData(true)['success'])->toBeFalse()
        ->and($response->getData(true)['message'])->toBe('SMS balance could not be confirmed');
});

it('returns a validated mastercodes portal link without storing it', function () {
    Http::fake([
        'https://api.mastercodes.co.tz/api/v1/gateway/sms/portal-access' => Http::response([
            'data' => [
                'url' => 'https://www.mastercodes.co.tz/sms/access#ticket=ONE_TIME_TICKET',
                'expires_in' => 60,
            ],
        ], 200),
    ]);

    $response = app(SmsController::class)->portalAccess();
    $payload = $response->getData(true);

    expect($response->status())->toBe(200)
        ->and($response->headers->get('Cache-Control'))->toBe('no-store, private')
        ->and($payload['data']['expires_in'])->toBe(60)
        ->and($payload['data']['url'])->toStartWith('https://www.mastercodes.co.tz/');
});

it('rejects a portal link that is not an https mastercodes url', function () {
    Http::fake([
        '*' => Http::response([
            'data' => [
                'url' => 'http://evil.example/sms/access#ticket=ONE_TIME_TICKET',
                'expires_in' => 60,
            ],
        ], 200),
    ]);

    $response = app(SmsController::class)->portalAccess();

    expect($response->status())->toBe(502)
        ->and($response->getData(true))->not->toHaveKey('data');
});
