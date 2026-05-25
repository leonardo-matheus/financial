<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\View\View;

class PluggyBridgeController extends Controller
{
    public function show(Request $request): View
    {
        return view('settings.pluggy-bridge', [
            'plainSecret' => $request->session()->get('pluggy_bridge_secret_once'),
            'hasSecret'   => Auth::user()->pluggy_bridge_secret_hash !== null,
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
}
