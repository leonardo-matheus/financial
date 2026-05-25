<?php

namespace App\Services;

use App\Models\User;
use GuzzleHttp\Client;

class PluggyBridgeFactory
{
    public function for(User $user): PluggyBridgeService
    {
        $client = new Client([
            'base_uri'    => (string) config('services.pluggy_bridge.api_base'),
            'timeout'     => (int) config('services.pluggy_bridge.timeout', 15),
            'http_errors' => true,
            'verify'      => storage_path('app/certs/cacert.pem'),
        ]);

        return new PluggyBridgeService($client, $user);
    }
}
