<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StorePluggyBridgeTokenRequest;
use App\Models\PluggyBridgeToken;
use App\Models\User;
use Firebase\JWT\JWT;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Log;

class PluggyBridgeTokenController extends Controller
{
    public function store(StorePluggyBridgeTokenRequest $request): JsonResponse
    {
        $user   = $request->attributes->get('bridge_user');
        $bearer = (string) $request->input('bearer');

        $payload = $this->decodePayloadUnsafe($bearer);
        if ($payload === null) {
            return response()->json(['error' => 'Bearer não é um JWT válido.'], 422);
        }

        $expiresAt = isset($payload['exp']) ? Carbon::createFromTimestamp($payload['exp']) : null;
        if ($expiresAt === null || $expiresAt->isPast()) {
            return response()->json(['error' => 'Bearer expirado ou sem campo exp.'], 422);
        }

        $email = (string) ($payload['https://api.pluggy.ai/email'] ?? $payload['email'] ?? '');
        $sub   = (string) ($payload['sub'] ?? '');

        if ($email === '' || $sub === '') {
            return response()->json(['error' => 'Bearer não traz email/sub no payload.'], 422);
        }

        if (! $this->emailMatchesUser($email, $user)) {
            Log::warning('Pluggy bridge: token recusado por cross-check de email.', [
                'user_id'       => $user->id,
                'expected'      => $user->email,
                'received'      => $email,
                'pluggy_sub'    => $sub,
            ]);

            return response()->json([
                'error' => 'Email do JWT não bate com o usuário pareado.',
            ], 403);
        }

        PluggyBridgeToken::updateOrCreate(
            ['user_id' => $user->id],
            [
                'encrypted_token' => Crypt::encryptString($bearer),
                'pluggy_email'    => $email,
                'pluggy_sub'      => $sub,
                'expires_at'      => $expiresAt,
                'captured_at'     => Carbon::parse($request->input('captured_at')),
                'last_used_at'    => null,
            ],
        );

        return response()->json([
            'ok'         => true,
            'expires_at' => $expiresAt->toIso8601String(),
        ]);
    }

    private function decodePayloadUnsafe(string $bearer): ?array
    {
        $parts = explode('.', $bearer);
        if (count($parts) !== 3) {
            return null;
        }

        $decoded = JWT::urlsafeB64Decode($parts[1]);
        $payload = json_decode($decoded, true);

        return is_array($payload) ? $payload : null;
    }

    private function emailMatchesUser(string $jwtEmail, User $user): bool
    {
        // Cross-check tolerante: igual ou ambos pertencendo ao mesmo domínio/local-part normalizado.
        // Estratégia mínima: case-insensitive equality.
        return strcasecmp($jwtEmail, $user->email) === 0
            || strcasecmp($this->normalizeEmail($jwtEmail), $this->normalizeEmail($user->email)) === 0;
    }

    private function normalizeEmail(string $email): string
    {
        [$local, $domain] = array_pad(explode('@', strtolower($email), 2), 2, '');
        $local = explode('+', $local)[0];

        return $local.'@'.$domain;
    }
}
