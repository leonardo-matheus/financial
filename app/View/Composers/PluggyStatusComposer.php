<?php

namespace App\View\Composers;

use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class PluggyStatusComposer
{
    public function compose(View $view): void
    {
        $user = Auth::user();

        if ($user === null) {
            $view->with('pluggyTokenStatus', null);

            return;
        }

        $token = $user->pluggyBridgeToken;

        $status = match (true) {
            $token === null                => 'missing',
            $token->expires_at->isPast()   => 'expired',
            default                        => 'valid',
        };

        $view->with('pluggyTokenStatus', $status);
    }
}
