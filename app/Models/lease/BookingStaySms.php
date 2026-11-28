<?php

namespace App\Models\lease;

use App\Models\notification\SMSService;
use App\Models\notifications\SMSSender;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

class BookingStaySms
{
    public static function firstCheckInBookings(array $detailIds): array
    {
        $detailIds = array_values(array_filter($detailIds, fn ($id) => is_numeric($id)));
        if ($detailIds === []) {
            return [];
        }

        $details = DB::table('room_booking_details')
            ->whereIn('id', $detailIds)
            ->orderBy('booking_date')
            ->orderBy('night_number')
            ->orderBy('id')
            ->get(['id', 'lease_booking_id']);

        $bookingIds = $details->pluck('lease_booking_id')->unique()->filter()->values();
        if ($bookingIds->isEmpty()) {
            return [];
        }

        $alreadyCheckedIn = DB::table('room_booking_details')
            ->whereIn('lease_booking_id', $bookingIds)
            ->where('status', 'checked-in')
            ->whereNotIn('id', $detailIds)
            ->pluck('lease_booking_id');

        $alreadyWelcomed = DB::table('booking_sms_logs')
            ->whereIn('lease_booking_id', $bookingIds)
            ->where('sms_type', 'welcome')
            ->pluck('lease_booking_id');

        $skip = $alreadyCheckedIn->merge($alreadyWelcomed)->unique();
        $selected = [];

        foreach ($details as $detail) {
            $bookingId = (int) $detail->lease_booking_id;
            if ($bookingId < 1 || isset($selected[$bookingId]) || $skip->contains($detail->lease_booking_id)) {
                continue;
            }
            $selected[$bookingId] = [
                'lease_booking_id' => $bookingId,
                'room_booking_detail_id' => (int) $detail->id,
            ];
        }

        return array_values($selected);
    }

    public static function sendWelcomes(array $bookings, ?int $createdBy): void
    {
        foreach ($bookings as $booking) {
            try {
                self::sendStaySms(
                    (int) $booking['lease_booking_id'],
                    isset($booking['room_booking_detail_id']) ? (int) $booking['room_booking_detail_id'] : null,
                    'welcome',
                    $createdBy
                );
            } catch (Throwable $exception) {
                Log::warning('Welcome SMS could not be sent', [
                    'lease_booking_id' => $booking['lease_booking_id'] ?? null,
                    'error' => $exception->getMessage(),
                ]);
            }
        }
    }

    public static function sendCheckout(int $leaseBookingId, ?int $createdBy): void
    {
        try {
            self::sendStaySms($leaseBookingId, null, 'checkout', $createdBy);
        } catch (Throwable $exception) {
            Log::warning('Checkout SMS could not be sent', [
                'lease_booking_id' => $leaseBookingId,
                'error' => $exception->getMessage(),
            ]);
        }
    }

    public static function roomLabel(?string $spaceName): string
    {
        $name = trim((string) $spaceName);
        if ($name === '') {
            return 'your room';
        }

        if (preg_match('/^room(\b|\d)/i', $name) === 1) {
            return $name;
        }

        return 'Room '.$name;
    }

    public static function displayStorePhone(?string $phone): ?string
    {
        $digits = preg_replace('/\D/', '', (string) $phone) ?? '';
        if (strlen($digits) < 9) {
            return null;
        }

        return '0'.substr($digits, -9);
    }

    public static function welcomeMessage(string $guest, string $hotel, string $room, ?string $storePhone): string
    {
        $message = "Dear {$guest}, welcome to {$hotel}, {$room}. We hope you enjoy your stay.";
        if ($storePhone) {
            $message .= " If there is anything we can do to make your stay memorable please let us know through {$storePhone}.";
        }

        return $message;
    }

    public static function checkoutMessage(string $guest, string $hotel, string $room, ?string $storePhone): string
    {
        $message = "Dear {$guest}, thank you for choosing {$hotel}, {$room}. We hope you enjoyed your stay.";
        if ($storePhone) {
            $message .= " If there is anything we could have done better, please call {$storePhone}.";
        }

        return $message;
    }

    private static function sendStaySms(int $leaseBookingId, ?int $detailId, string $smsType, ?int $createdBy): void
    {
        if (DB::table('booking_sms_logs')->where('lease_booking_id', $leaseBookingId)->where('sms_type', $smsType)->exists()) {
            return;
        }

        $stay = DB::table('lease_bookings as lb')
            ->join('customers as c', 'lb.customer_id', '=', 'c.id')
            ->join('lease_spaces as ls', 'lb.lease_space_id', '=', 'ls.id')
            ->join('service_centers as sc', 'lb.store_id', '=', 'sc.id')
            ->where('lb.id', $leaseBookingId)
            ->select([
                'c.name as customer_name',
                'c.phone as customer_phone',
                'ls.name as space_name',
                'sc.name as store_name',
                'sc.phone as store_phone',
            ])
            ->first();

        if (! $stay) {
            self::writeLog($leaseBookingId, $detailId, $smsType, null, null, null, 'failed', 'Booking details could not be loaded', $createdBy);

            return;
        }

        $guest = trim((string) $stay->customer_name) !== '' ? trim((string) $stay->customer_name) : 'Guest';
        $hotel = trim((string) $stay->store_name) !== '' ? trim((string) $stay->store_name) : 'the hotel';
        $room = self::roomLabel($stay->space_name);
        $storePhone = self::displayStorePhone($stay->store_phone);
        $message = $smsType === 'checkout'
            ? self::checkoutMessage($guest, $hotel, $room, $storePhone)
            : self::welcomeMessage($guest, $hotel, $room, $storePhone);
        $phone = trim((string) $stay->customer_phone);

        if ($phone === '' || SMSSender::normalizeRecipient($phone) === null) {
            self::writeLog($leaseBookingId, $detailId, $smsType, null, $guest, $message, 'failed', 'Guest phone number is missing', $createdBy);

            return;
        }

        $result = SMSService::sendMessage($phone, $message, 'MASTERMAUZO', [
            'category' => 'single',
            'process_name' => $smsType,
            'recipient_name' => $guest,
            'created_by' => $createdBy,
        ]);

        $accepted = ! empty($result['success']);
        self::writeLog(
            $leaseBookingId,
            $detailId,
            $smsType,
            SMSSender::normalizeRecipient($phone),
            $guest,
            $message,
            $accepted ? 'sent' : 'failed',
            $accepted ? null : ($result['data']['results'][0]['error'] ?? $result['message'] ?? 'SMS gateway did not accept the message'),
            $createdBy
        );
    }

    private static function writeLog(int $leaseBookingId, ?int $detailId, string $smsType, ?string $recipient, ?string $recipientName, ?string $message, string $status, ?string $error, ?int $createdBy): void
    {
        DB::table('booking_sms_logs')->insert([
            'lease_booking_id' => $leaseBookingId,
            'room_booking_detail_id' => $detailId,
            'sms_type' => $smsType,
            'recipient' => $recipient,
            'recipient_name' => $recipientName,
            'message' => $message,
            'status' => $status,
            'error_message' => $error,
            'created_by' => $createdBy,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
