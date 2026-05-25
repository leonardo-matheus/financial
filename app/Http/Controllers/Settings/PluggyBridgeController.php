<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\View\View;

class PluggyBridgeController extends Controller
{
    public function show(Request $request): View
    {
        $user = Auth::user();
        $token = $user->pluggyBridgeToken;

        return view('settings.pluggy-bridge', [
            'plainSecret' => $request->session()->get('pluggy_bridge_secret_once'),
            'hasSecret'   => $user->pluggy_bridge_secret_hash !== null,
            'token'       => $token,
        ]);
    }

    public function regenerate(Request $request): RedirectResponse
    {
        $secret = Str::random(32);

        Auth::user()->forceFill([
            'pluggy_bridge_secret_hash' => Hash::make($secret),
        ])->save();

        $request->session()->flash('pluggy_bridge_secret_once', $secret);
        $request->session()->flash('success', 'Novo pairing secret gerado. Copie agora — não será mostrado novamente.');

        return redirect()->route('settings.pluggy-bridge.show');
    }

    public function renewNow(Request $request): RedirectResponse
    {
        $exitCode = Artisan::call('finance:bridge-renew', [
            '--user-id' => Auth::id(),
        ]);

        if ($exitCode === 0) {
            $request->session()->flash('success', 'Token renovado com sucesso.');
        } else {
            $output = trim(Artisan::output());
            $request->session()->flash(
                'warning',
                'Falha ao renovar. Veja os logs em storage/logs/. '.
                ($output !== '' ? 'Detalhes: '.substr($output, 0, 200) : ''),
            );
        }

        return redirect()->route('settings.pluggy-bridge.show');
    }
}
