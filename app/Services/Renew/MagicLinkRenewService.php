<?php

namespace App\Services\Renew;

use App\Exceptions\PluggyRenewException;
use App\Models\PluggyBridgeToken;
use App\Models\User;
use Firebase\JWT\JWT;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Log;

class MagicLinkRenewService
{
    public function __construct(
        private readonly Auth0PasswordlessClient $auth0,
        private readonly MagicLinkParser $parser,
        private readonly PluggyLoginFlow $login,
    ) {}

    public function renew(User $user): void
    {
        $cfg = config('services.pluggy_renew');
        $email = (string) ($cfg['imap']['user'] ?? '');

        if ($email === '' || ($cfg['imap']['password'] ?? '') === '') {
            throw new PluggyRenewException(
                'Configuração IMAP ausente. Verifique PLUGGY_RENEW_IMAP_USER e PLUGGY_RENEW_IMAP_PASSWORD no .env.',
                stage: 'config',
            );
        }

        $this->auth0->dispatchPasswordlessEmail($email);

        $this->randomHumanDelay();

        $emailMessage = $this->pollForEmail($cfg);

        Log::info('pluggy.renew.imap.found', [
            'user_id' => $user->id,
            'subject_present' => str_contains(strtolower($emailMessage['header']), 'subject:'),
        ]);

        $verifyUrl = $this->parser->extractAuth0VerifyUrl(
            $emailMessage['body'],
            $emailMessage['header'],
        );

        $bearer = $this->login->completeLoginAndFetchAccessToken($verifyUrl);

        $expiresAt = $this->decodeExpFromJwt($bearer);

        PluggyBridgeToken::updateOrCreate(
            ['user_id' => $user->id],
            [
                'encrypted_token'  => Crypt::encryptString($bearer),
                'pluggy_email'     => $email,
                'pluggy_sub'       => 'auto-renew',
                'expires_at'       => $expiresAt,
                'captured_at'      => now(),
                'last_renew_error' => null,
            ],
        );

        Log::info('pluggy.renew.success', [
            'user_id'    => $user->id,
            'expires_at' => $expiresAt->toIso8601String(),
        ]);
    }

    private function pollForEmail(array $cfg): array
    {
        $imap = new ImapClient(
            host: (string) $cfg['imap']['host'],
            port: (int) $cfg['imap']['port'],
            username: (string) $cfg['imap']['user'],
            password: (string) $cfg['imap']['password'],
            useTls: (bool) $cfg['imap']['tls'],
        );

        $timeoutSeconds = (int) $cfg['imap']['timeout_seconds'];
        $startedAt = microtime(true);
        $since = Carbon::now()->subMinutes(2);

        $imap->connect();
        $imap->login();
        $imap->selectInbox();

        try {
            while (true) {
                Log::info('pluggy.renew.imap.searching', [
                    'elapsed_s' => (int) (microtime(true) - $startedAt),
                ]);

                $numbers = $imap->searchUnseenFrom('noreply@meu.pluggy.ai', $since);

                if (! empty($numbers)) {
                    $latest = max($numbers);
                    $message = $imap->fetchBody($latest);
                    $imap->markSeen($latest);

                    return $message;
                }

                $alt = $imap->searchUnseenFrom('no-reply@meu.pluggy.ai', $since);
                if (! empty($alt)) {
                    $latest = max($alt);
                    $message = $imap->fetchBody($latest);
                    $imap->markSeen($latest);

                    return $message;
                }

                if ((microtime(true) - $startedAt) >= $timeoutSeconds) {
                    throw new PluggyRenewException(
                        "Email do magic link não chegou em {$timeoutSeconds}s.",
                        stage: 'imap_timeout',
                    );
                }

                sleep(2);
            }
        } finally {
            $imap->logout();
        }
    }

    private function randomHumanDelay(): void
    {
        usleep(random_int(800_000, 1_800_000));
    }

    private function decodeExpFromJwt(string $jwt): Carbon
    {
        $parts = explode('.', $jwt);
        if (count($parts) !== 3) {
            throw new PluggyRenewException(
                'JWT inválido (não tem 3 partes).',
                stage: 'jwt_decode',
            );
        }

        $payload = json_decode(JWT::urlsafeB64Decode($parts[1]), true);
        if (! is_array($payload) || ! isset($payload['exp'])) {
            throw new PluggyRenewException(
                'JWT sem campo exp.',
                stage: 'jwt_decode',
            );
        }

        return Carbon::createFromTimestamp((int) $payload['exp']);
    }
}
