<?php

namespace App\Models\notifications;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Http;

class SMSSender extends Model
{
    use HasFactory;


    public function sendSms($postData): array
    {

        $api_key = 'd23fa63bf5686ee1';
        $secret_key = 'M2JhYjFkN2ZhZDFiMjZmYzczMjkwMzMzMTIwZjFkMjcxMzlhZWRhYTYxY2MwYmU4M2ExN2RkNGM5ZTFkYzQ3Nw==';

        $url = 'https://apisms.beem.africa/v1/send';

        $response = Http::withHeaders(['Authorization' => 'Basic ' . base64_encode("$api_key:$secret_key"), 'Content-Type' => 'application/json',])->post($url, $postData);

        if ($response->failed()) {
            // Handle error, log or return response
            return ['message' => $response->body()];
        }

        $result = json_decode($response->body(), true);
        return $result;
    }

    public function checkBalance(): JsonResponse|array
    {
        $api_key = 'd23fa63bf5686ee1';
        $secret_key = 'M2JhYjFkN2ZhZDFiMjZmYzczMjkwMzMzMTIwZjFkMjcxMzlhZWRhYTYxY2MwYmU4M2ExN2RkNGM5ZTFkYzQ3Nw==';

        $url = 'https://apisms.beem.africa/public/v1/vendors/balance';

        $response = Http::withHeaders(['Authorization' => 'Basic ' . base64_encode("$api_key:$secret_key"), 'Content-Type' => 'application/json',])->get($url);

        if ($response->failed()) {
            // Handle error, log or return response
            return ['error' => $response->body(),
                'status' => $response->status()];
        }

        $result = json_decode($response->body(), true);
        return $result['data'];
    }
}
