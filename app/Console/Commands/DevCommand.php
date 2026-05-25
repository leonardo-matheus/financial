<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Symfony\Component\Process\Process;

class DevCommand extends Command
{
    protected $signature = 'finance:dev {--port=8000} {--host=127.0.0.1}';

    protected $description = 'Sobe artisan serve + finance:bridge-watch como subprocessos com output entrelaçado.';

    public function handle(): int
    {
        $port = (string) $this->option('port');
        $host = (string) $this->option('host');

        $phpBinary = PHP_BINARY;

        $serve = new Process(
            [$phpBinary, 'artisan', 'serve', "--host={$host}", "--port={$port}"],
            base_path(),
            null,
            null,
            null,
        );

        $watch = new Process(
            [$phpBinary, 'artisan', 'finance:bridge-watch'],
            base_path(),
            null,
            null,
            null,
        );

        $serve->setTty(false);
        $watch->setTty(false);

        $serve->start(function (string $type, string $data) {
            $this->prefixed('serve', $data);
        });

        $watch->start(function (string $type, string $data) {
            $this->prefixed('watch', $data);
        });

        $this->info("FinanceApp dev rodando em http://{$host}:{$port}");
        $this->info('Pressione Ctrl+C para parar ambos os processos.');
        $this->newLine();

        $shouldStop = false;

        if (function_exists('pcntl_signal') && function_exists('pcntl_async_signals')) {
            pcntl_async_signals(true);
            $handler = function () use (&$shouldStop) {
                $shouldStop = true;
            };
            pcntl_signal(SIGINT, $handler);
            pcntl_signal(SIGTERM, $handler);
        }

        while ($serve->isRunning() || $watch->isRunning()) {
            if ($shouldStop) {
                break;
            }

            usleep(200_000);
        }

        $this->newLine();
        $this->warn('Encerrando subprocessos...');

        if ($serve->isRunning()) {
            $serve->stop(3, defined('SIGTERM') ? SIGTERM : 15);
        }
        if ($watch->isRunning()) {
            $watch->stop(3, defined('SIGTERM') ? SIGTERM : 15);
        }

        $this->info('Finance dev encerrado.');

        return self::SUCCESS;
    }

    private function prefixed(string $tag, string $data): void
    {
        foreach (preg_split("/\r?\n/", rtrim($data, "\r\n")) as $line) {
            if ($line === '') {
                continue;
            }
            $color = $tag === 'serve' ? 'cyan' : 'yellow';
            $this->line("<fg={$color}>[{$tag}]</> {$line}");
        }
    }
}
