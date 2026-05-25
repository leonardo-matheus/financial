<?php

namespace App\Services\Renew;

use App\Exceptions\PluggyRenewException;
use GuzzleHttp\Client;
use GuzzleHttp\Exception\GuzzleException;
use Illuminate\Support\Facades\Log;

class Auth0PasswordlessClient
{
    private const USER_AGENT = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/148.0.0.0 Safari/537.36';

    public function dispatchPasswordlessEmail(string $email): void
    {
        $tenant     = (string) config('services.pluggy_renew.auth0.tenant');
        $clientId   = (string) config('services.pluggy_renew.auth0.client_id');
        $connection = (string) config('services.pluggy_renew.auth0.connection', 'email');

        $url = "https://{$tenant}/passwordless/start";

        Log::info('pluggy.renew.dispatched', [
            'auth0_tenant' => $tenant,
            'email'        => $email,
        ]);

        $client = new Client([
            'timeout' => 15,
            'verify'  => storage_path('app/certs/cacert.pem'),
        ]);

        try {
            $response = $client->request('POST', $url, [
                'headers' => [
                    'Accept'       => 'application/json',
                    'Content-Type' => 'application/json',
                    'Origin'       => (string) config('services.pluggy_renew.portal_base'),
                    'Referer'      => (string) config('services.pluggy_renew.portal_base').'/',
                    'User-Agent'   => self::USER_AGENT,
                ],
                'json' => [
                    'client_id'  => $clientId,
                    'connection' => $connection,
                    'email'      => $email,
                    'send'       => 'link',
                ],
            ]);
        } catch (GuzzleException $e) {
            throw new PluggyRenewException(
                "Auth0 recusou o dispatch: {$e->getMessage()}",
                stage: 'auth0_dispatch',
                previous: $e,
            );
        }

        if ($response->getStatusCode() !== 200) {
            throw new PluggyRenewException(
                "Auth0 retornou HTTP {$response->getStatusCode()} no passwordless/start.",
                stage: 'auth0_dispatch',
            );
        }
    }
}
