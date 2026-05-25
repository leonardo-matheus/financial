<?php

namespace App\Console\Commands;

use App\Exceptions\PluggyRenewException;
use App\Models\PluggyBridgeToken;
use App\Models\User;
use App\Services\Renew\MagicLinkRenewService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Throwable;

class BridgeRenewCommand extends Command
{
    protected $signature = 'finance:bridge-renew {--user-id= : Id do usuário a renovar}';

    protected $description = 'Dispara magic link e atualiza o Bearer Pluggy do usuário.';

    public function handle(MagicLinkRenewService $service): int
    {
        $userId = (int) $this->option('user-id');

        $user = $userId > 0
            ? User::find($userId)
            : User::query()->whereHas('pluggyBridgeToken')->first();

        if ($user === null) {
            $this->error('Usuário não encontrado. Use --user-id=N.');
            return self::FAILURE;
        }

        $token = $user->pluggyBridgeToken;
        if ($token === null) {
            $this->warn("Usuário {$user->id} ainda não tem token. Renovação só faz sentido após o primeiro pareamento (extensão Chrome ou primeiro login manual).");
            return self::FAILURE;
        }

        $token->forceFill(['last_renew_attempt_at' => now()])->save();

        try {
            $service->renew($user);
            $this->info("Token renovado para user {$user->id}.");
            return self::SUCCESS;
        } catch (PluggyRenewException $e) {
            $this->reportFailure($token, $e);
            return self::FAILURE;
        } catch (Throwable $e) {
            $this->reportFailure($token, $e);
            return self::FAILURE;
        }
    }

    private function reportFailure(PluggyBridgeToken $token, Throwable $e): void
    {
        $message = $e->getMessage();
        $token->forceFill([
            'last_renew_error' => substr($message, 0, 1000),
        ])->save();

        Log::warning('pluggy.renew.failed', [
            'user_id' => $token->user_id,
            'stage'   => $e instanceof PluggyRenewException ? $e->stage : null,
            'message' => $message,
        ]);

        $this->error("Renovação falhou: {$message}");
    }
}
