<?php

namespace App\Console\Commands;

use App\Models\PluggyBridgeToken;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;
use Throwable;

class BridgeWatchCommand extends Command
{
    protected $signature = 'finance:bridge-watch';

    protected $description = 'Watcher que renova proativamente tokens Pluggy próximos da expiração.';

    /** @var array<int, array{count:int, until:Carbon}> */
    private array $cooldowns = [];

    public function handle(): int
    {
        $intervalSeconds  = (int) config('services.pluggy_renew.watch.interval_seconds', 300);
        $thresholdMinutes = (int) config('services.pluggy_renew.watch.threshold_minutes', 120);
        $minIntervalSec   = (int) config('services.pluggy_renew.watch.min_interval_seconds', 180);

        $this->info("bridge-watch iniciado. intervalo={$intervalSeconds}s, threshold={$thresholdMinutes}min, min_interval={$minIntervalSec}s.");

        while (true) {
            try {
                $this->tick($thresholdMinutes, $minIntervalSec);
            } catch (Throwable $e) {
                Log::error('pluggy.renew.watcher.tick_failed', [
                    'message' => $e->getMessage(),
                ]);
                $this->error('Tick falhou: '.$e->getMessage());
            }

            sleep($intervalSeconds);
        }
    }

    private function tick(int $thresholdMinutes, int $minIntervalSec): void
    {
        $tokens = PluggyBridgeToken::query()
            ->whereNotNull('expires_at')
            ->get();

        $now = Carbon::now();

        foreach ($tokens as $token) {
            $userId = (int) $token->user_id;

            if ($this->inCooldown($userId, $now)) {
                continue;
            }

            $minutesToExpire = $now->diffInMinutes($token->expires_at, false);
            if ($minutesToExpire > $thresholdMinutes) {
                continue;
            }

            if ($token->last_renew_attempt_at
                && $token->last_renew_attempt_at->diffInSeconds($now) < $minIntervalSec) {
                continue;
            }

            $this->info("[watch] renew user {$userId} (expira em {$minutesToExpire} min)");

            $exitCode = $this->call('finance:bridge-renew', ['--user-id' => $userId]);

            if ($exitCode !== self::SUCCESS) {
                $this->registerFailure($userId, $now);
            } else {
                unset($this->cooldowns[$userId]);
            }
        }
    }

    private function inCooldown(int $userId, Carbon $now): bool
    {
        if (! isset($this->cooldowns[$userId])) {
            return false;
        }

        if ($this->cooldowns[$userId]['until']->isFuture()) {
            return true;
        }

        unset($this->cooldowns[$userId]);
        return false;
    }

    private function registerFailure(int $userId, Carbon $now): void
    {
        $entry = $this->cooldowns[$userId] ?? ['count' => 0, 'until' => $now->copy()->addMinutes(15)];

        if ($entry['until']->isPast()) {
            $entry = ['count' => 0, 'until' => $now->copy()->addMinutes(15)];
        }

        $entry['count']++;

        if ($entry['count'] >= 3) {
            $entry['until'] = $now->copy()->addMinutes(30);
            Log::warning('pluggy.renew.cooldown.activated', [
                'user_id'  => $userId,
                'until'    => $entry['until']->toIso8601String(),
            ]);
            $this->warn("[watch] user {$userId} entrou em cooldown até {$entry['until']->format('H:i')}.");
        }

        $this->cooldowns[$userId] = $entry;
    }
}
