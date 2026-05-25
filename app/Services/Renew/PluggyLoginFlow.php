<?php

namespace App\Services\Renew;

use App\Exceptions\PluggyRenewException;
use GuzzleHttp\Client;
use GuzzleHttp\Cookie\CookieJar;
use GuzzleHttp\Exception\GuzzleException;
use Illuminate\Support\Facades\Log;

class PluggyLoginFlow
{
    private const USER_AGENT = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/148.0.0.0 Safari/537.36';

    public function completeLoginAndFetchAccessToken(string $verifyUrl): string
    {
        $portalBase = (string) config('services.pluggy_renew.portal_base');

        $jar = new CookieJar();

        $client = new Client([
            'cookies'         => $jar,
            'allow_redirects' => [
                'max'             => 10,
                'strict'          => false,
                'referer'         => true,
                'track_redirects' => true,
            ],
            'verify' => storage_path('app/certs/cacert.pem'),
            'headers' => [
                'User-Agent'      => self::USER_AGENT,
                'Accept'          => 'text/html,application/xhtml+xml,application/xml;q=0.9,*/*;q=0.8',
                'Accept-Language' => 'pt-BR,pt;q=0.9,en-US;q=0.8,en;q=0.7',
            ],
            'timeout' => 30,
        ]);

        try {
            $client->get($verifyUrl);
        } catch (GuzzleException $e) {
            throw new PluggyRenewException(
                "Falha ao completar magic link: {$e->getMessage()}",
                stage: 'auth0_callback',
                previous: $e,
            );
        }

        try {
            $sessionResponse = $client->get($portalBase.'/api/auth/session', [
                'headers' => [
                    'Accept' => 'application/json',
                ],
            ]);
        } catch (GuzzleException $e) {
            throw new PluggyRenewException(
                "Falha ao obter session do portal: {$e->getMessage()}",
                stage: 'portal_session',
                previous: $e,
            );
        }

        $payload = json_decode((string) $sessionResponse->getBody(), true);
        if (! is_array($payload)) {
            throw new PluggyRenewException(
                'Resposta /api/auth/session sem JSON válido.',
                stage: 'portal_session',
            );
        }

        $bearer = $payload['accessToken'] ?? $payload['access_token'] ?? null;
        if (! is_string($bearer) || strlen($bearer) < 50) {
            Log::warning('pluggy.renew.session.no_access_token', [
                'keys' => array_keys($payload),
            ]);
            throw new PluggyRenewException(
                'Session retornada sem accessToken.',
                stage: 'portal_session',
            );
        }

        return $bearer;
    }
}
