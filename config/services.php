<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Mailgun, Postmark, AWS and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'mailgun' => [
        'domain' => env('MAILGUN_DOMAIN'),
        'secret' => env('MAILGUN_SECRET'),
        'endpoint' => env('MAILGUN_ENDPOINT', 'api.mailgun.net'),
        'scheme' => 'https',
    ],

    'postmark' => [
        'token' => env('POSTMARK_TOKEN'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    /*
    | Mastercodes determines the actual sender from these credentials.
    | The sender value is only an audit label.
    */
    'mastercodes' => [
        'key' => env('MASTERCODES_SMS_SENDER_KEY'),
        'secret' => env('MASTERCODES_SMS_SENDER_SECRET'),
        'sender' => env('MASTERCODES_SMS_SENDER', 'MASTERMAUZO'),
        'url' => env('MASTERCODES_SMS_API_URL', 'https://api.mastercodes.co.tz/api/v1/gateway/sms'),
    ],

];
