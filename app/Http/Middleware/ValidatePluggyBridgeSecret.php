<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Symfony\Component\HttpFoundation\Response;

class ValidatePluggyBridgeSecret
{
    public function handle(Request $request, Closure $next): Response
    {
        $secret = $request->header('X-Pluggy-Bridge-Secret');

        if (! is_string($secret) || $secret === '') {
            return response()->json(['error' => 'Pairing secret obrigatório.'], 401);
        }

        $user = User::whereNotNull('pluggy_bridge_secret_hash')
            ->get()
            ->first(fn (User $u) => Hash::check($secret, (string) $u->pluggy_bridge_secret_hash));

        if ($user === null) {
            return response()->json(['error' => 'Pairing secret inválido.'], 401);
        }

        $request->attributes->set('bridge_user', $user);

        return $next($request);
    }
}
