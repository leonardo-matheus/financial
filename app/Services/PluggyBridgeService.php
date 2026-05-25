<?php

namespace App\Services;

use App\Exceptions\PluggyApiException;
use App\Exceptions\PluggyTokenExpiredException;
use App\Exceptions\PluggyTokenMissingException;
use App\Models\User;
use GuzzleHttp\Client;
use GuzzleHttp\Exception\GuzzleException;
use GuzzleHttp\Exception\RequestException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;

class PluggyBridgeService
{
    private const HEADERS_BASE = [
        'Accept'           => 'application/json, text/plain, */*',
        'Accept-Language'  => 'pt-BR,pt;q=0.9,en-US;q=0.8,en;q=0.7',
        'Origin'           => 'https://meu.pluggy.ai',
        'Referer'          => 'https://meu.pluggy.ai/',
        'User-Agent'       => 'Mozilla/5.0 (compatible; FinanceApp/1.0)',
    ];

    public function __construct(
        private readonly Client $http,
        private readonly User $user,
    ) {}

    public function getCurrentToken(): ?string
    {
        $token = $this->user->pluggyBridgeToken;

        if ($token === null) {
            throw new PluggyTokenMissingException();
        }

        if ($token->isExpired()) {
            throw new PluggyTokenExpiredException();
        }

        return $token->decryptedToken();
    }

    public function listItems(): array
    {
        return $this->get('/items', ['only_my_items' => 'true']);
    }

    public function getItem(string $pluggyItemId): array
    {
        return $this->get("/items/{$pluggyItemId}");
    }

    public function listAccounts(string $pluggyItemId): array
    {
        $response = $this->get('/accounts', ['itemId' => $pluggyItemId]);

        return $response['results'] ?? (is_array($response) ? $response : []);
    }

    public function listTransactions(
        string $pluggyAccountId,
        Carbon $from,
        Carbon $to,
        int $page = 1,
    ): array {
        return $this->get('/transactions', [
            'accountId' => $pluggyAccountId,
            'from'      => $from->toDateString(),
            'to'        => $to->toDateString(),
            'page'      => $page,
            'pageSize'  => 100,
        ]);
    }

    private function get(string $endpoint, array $query = []): array
    {
        $token = $this->getCurrentToken();

        try {
            $response = $this->http->request('GET', $endpoint, [
                'query'   => $query,
                'headers' => array_merge(self::HEADERS_BASE, [
                    'Authorization' => "Bearer {$token}",
                ]),
                'timeout' => (int) config('services.pluggy_bridge.timeout', 15),
            ]);
        } catch (RequestException $e) {
            $this->handleRequestException($e, $endpoint);
        } catch (GuzzleException $e) {
            throw new PluggyApiException(
                "Falha ao chamar a Pluggy: {$e->getMessage()}",
                null,
                $endpoint,
                $e,
            );
        }

        $this->user->pluggyBridgeToken?->update(['last_used_at' => now()]);

        $body = (string) $response->getBody();
        $decoded = json_decode($body, true);

        if (! is_array($decoded)) {
            throw new PluggyApiException(
                'Resposta inválida da Pluggy (JSON malformado).',
                $response->getStatusCode(),
                $endpoint,
            );
        }

        return $decoded;
    }

    private function handleRequestException(RequestException $e, string $endpoint): never
    {
        $status = $e->getResponse()?->getStatusCode();

        if ($status === 401) {
            $this->user->pluggyBridgeToken?->update(['expires_at' => now()->subSecond()]);
            Log::warning('Pluggy bridge: 401 recebido, marcando token como expirado.', [
                'user_id'  => $this->user->id,
                'endpoint' => $endpoint,
            ]);
            throw new PluggyTokenExpiredException();
        }

        Log::error('Pluggy bridge: erro na API interna.', [
            'user_id'  => $this->user->id,
            'endpoint' => $endpoint,
            'status'   => $status,
        ]);

        throw new PluggyApiException(
            "Erro {$status} ao chamar {$endpoint}.",
            $status,
            $endpoint,
            $e,
        );
    }
}
