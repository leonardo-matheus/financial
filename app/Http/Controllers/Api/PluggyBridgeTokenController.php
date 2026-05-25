<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StorePluggyBridgeTokenRequest;
use App\Models\PluggyBridgeToken;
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

        // Email/sub usados apenas para auditoria mínima. O pairing secret
        // já autentica o usuário; o JWT vem do Auth0 da Pluggy e pode
        // pertencer a um login independente (GitHub no portal Pluggy).
        if ($email !== '' && strcasecmp($email, $user->email) !== 0) {
            Log::info('Pluggy bridge: JWT vem de email diferente do user pareado (esperado em uso pessoal).', [
                'user_id'    => $user->id,
                'user_email' => $user->email,
                'jwt_email'  => $email,
                'pluggy_sub' => $sub,
            ]);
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
}
