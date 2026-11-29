<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

class WeeksApi
{
    public static function get($path = '')
    {
        $request = Http::acceptJson();

        if (config('sdclient.ssl_verify_peer') === 'no') {
            $request = $request->withOptions(['curl' => [CURLOPT_SSL_VERIFYPEER => false]]);
        }

        $response = $request->get(weeks_api_url($path))->throw();

        return collect($response->json());
    }
}
