<?php

use App\Models\lease\BookingStaySms;
use Illuminate\Support\Facades\DB;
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

    Schema::dropIfExists('booking_sms_logs');
    Schema::dropIfExists('room_booking_details');
    Schema::dropIfExists('lease_bookings');
    Schema::dropIfExists('lease_spaces');
    Schema::dropIfExists('customers');
    Schema::dropIfExists('service_centers');
    Schema::dropIfExists('sms_logs');

    Schema::create('service_centers', function ($table) {
        $table->id();
        $table->string('name');
        $table->string('phone')->nullable();
    });
    Schema::create('customers', function ($table) {
        $table->id();
        $table->string('name');
        $table->string('phone')->nullable();
    });
    Schema::create('lease_spaces', function ($table) {
        $table->id();
        $table->string('name');
    });
    Schema::create('lease_bookings', function ($table) {
        $table->id();
        $table->unsignedBigInteger('lease_space_id');
        $table->unsignedBigInteger('customer_id');
        $table->unsignedBigInteger('store_id');
    });
    Schema::create('room_booking_details', function ($table) {
        $table->id();
        $table->unsignedBigInteger('lease_booking_id');
        $table->date('booking_date')->nullable();
        $table->unsignedInteger('night_number')->nullable();
        $table->string('status')->nullable();
    });
    Schema::create('booking_sms_logs', function ($table) {
        $table->id();
        $table->unsignedBigInteger('lease_booking_id');
        $table->unsignedBigInteger('room_booking_detail_id')->nullable();
        $table->string('sms_type', 20);
        $table->string('recipient', 32)->nullable();
        $table->string('recipient_name')->nullable();
        $table->text('message')->nullable();
        $table->string('status', 20);
        $table->text('error_message')->nullable();
        $table->unsignedBigInteger('created_by')->nullable();
        $table->timestamps();
    });
    Schema::create('sms_logs', function ($table) {
        $table->id();
        $table->string('recipient', 32);
        $table->string('recipient_name')->nullable();
        $table->text('message');
        $table->string('status', 20);
        $table->string('category', 20)->nullable();
        $table->string('batch_name')->nullable();
        $table->string('provider', 50)->default('mastercodes');
        $table->string('process_name')->nullable();
        $table->string('sender')->nullable();
        $table->string('external_id')->nullable();
        $table->string('request_id', 64)->nullable();
        $table->text('api_response_raw')->nullable();
        $table->text('error_message')->nullable();
        $table->unsignedInteger('message_length')->default(0);
        $table->unsignedInteger('sms_count')->default(1);
        $table->unsignedBigInteger('created_by')->nullable();
        $table->timestamps();
    });
});

function stayFixture(array $overrides = []): void
{
    DB::table('service_centers')->insert([
        'id' => 1,
        'name' => $overrides['store_name'] ?? 'Kimere Resort Hotel',
        'phone' => $overrides['store_phone'] ?? '255712345678',
    ]);
    DB::table('customers')->insert([
        'id' => 1,
        'name' => $overrides['customer_name'] ?? 'Jane Doe',
        'phone' => array_key_exists('customer_phone', $overrides) ? $overrides['customer_phone'] : '255755000111',
    ]);
    DB::table('lease_spaces')->insert([
        'id' => 1,
        'name' => $overrides['space_name'] ?? '101',
    ]);
    DB::table('lease_bookings')->insert([
        'id' => 120,
        'lease_space_id' => 1,
        'customer_id' => 1,
        'store_id' => 1,
    ]);
}

it('builds the welcome and checkout messages from the store and room', function () {
    expect(BookingStaySms::roomLabel('101'))->toBe('Room 101')
        ->and(BookingStaySms::roomLabel('Room 101'))->toBe('Room 101')
        ->and(BookingStaySms::displayStorePhone('255712345678'))->toBe('0712345678')
        ->and(BookingStaySms::displayStorePhone('12'))->toBeNull();

    expect(BookingStaySms::welcomeMessage('Jane Doe', 'Kimere Resort Hotel', 'Room 101', '0712345678'))
        ->toBe('Dear Jane Doe, welcome to Kimere Resort Hotel, Room 101. We hope you enjoy your stay. If there is anything we can do to make your stay memorable please let us know through 0712345678.');

    expect(BookingStaySms::checkoutMessage('Jane Doe', 'Kimere Resort Hotel', 'Room 101', null))
        ->toBe('Dear Jane Doe, thank you for choosing Kimere Resort Hotel, Room 101. We hope you enjoyed your stay.');
});

it('sends one welcome sms for the first night of a booking', function () {
    stayFixture();
    DB::table('room_booking_details')->insert([
        ['id' => 880, 'lease_booking_id' => 120, 'booking_date' => '2026-11-29', 'night_number' => 1, 'status' => 'booked'],
        ['id' => 881, 'lease_booking_id' => 120, 'booking_date' => '2026-11-30', 'night_number' => 2, 'status' => 'booked'],
    ]);

    Http::fake([
        '*' => Http::response(['data' => ['messages' => [['status' => 'sent', 'id' => 'gw-1']]]], 200),
    ]);

    $bookings = BookingStaySms::firstCheckInBookings([881, 880]);
    BookingStaySms::sendWelcomes($bookings, 7);

    expect($bookings)->toHaveCount(1)
        ->and($bookings[0]['room_booking_detail_id'])->toBe(880);

    Http::assertSentCount(1);
    Http::assertSent(fn ($request) => $request['recipient'] === '+255755000111'
        && str_contains($request['message'], 'welcome to Kimere Resort Hotel, Room 101')
        && str_contains($request['message'], '0678128896'));

    $log = DB::table('booking_sms_logs')->first();
    expect($log->sms_type)->toBe('welcome')
        ->and($log->status)->toBe('sent')
        ->and((int) $log->lease_booking_id)->toBe(120);

    BookingStaySms::sendWelcomes($bookings, 7);
    Http::assertSentCount(1);
});

it('does not send a welcome when a later night is checked in after the first', function () {
    stayFixture();
    DB::table('room_booking_details')->insert([
        ['id' => 880, 'lease_booking_id' => 120, 'booking_date' => '2026-11-29', 'night_number' => 1, 'status' => 'checked-in'],
        ['id' => 881, 'lease_booking_id' => 120, 'booking_date' => '2026-11-30', 'night_number' => 2, 'status' => 'booked'],
    ]);

    expect(BookingStaySms::firstCheckInBookings([881]))->toBe([]);
});

it('logs a missing guest number without calling the gateway', function () {
    stayFixture(['customer_phone' => '']);
    Http::fake();

    BookingStaySms::sendCheckout(120, 7);

    Http::assertNothingSent();
    $log = DB::table('booking_sms_logs')->where('sms_type', 'checkout')->first();
    expect($log->status)->toBe('failed')
        ->and($log->error_message)->toBe('Guest phone number is missing');
});

it('logs a checkout gateway failure without throwing', function () {
    stayFixture(['store_phone' => '']);
    Http::fake([
        '*' => Http::response(['data' => ['messages' => [['status' => 'rejected']]]], 200),
    ]);

    BookingStaySms::sendCheckout(120, 7);

    $log = DB::table('booking_sms_logs')->where('sms_type', 'checkout')->first();
    expect($log->status)->toBe('failed')
        ->and($log->message)->toBe('Dear Jane Doe, thank you for choosing Kimere Resort Hotel, Room 101. We hope you enjoyed your stay. If there is anything we could have done better, please call 0678128896.');
});
