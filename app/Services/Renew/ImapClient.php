<?php

namespace App\Services\Renew;

use App\Exceptions\PluggyRenewException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;

class ImapClient
{
    /** @var resource|null */
    private $socket = null;

    private int $tagCounter = 0;

    public function __construct(
        private readonly string $host,
        private readonly int $port,
        private readonly string $username,
        private readonly string $password,
        private readonly bool $useTls = true,
        private readonly int $connectTimeoutSeconds = 10,
    ) {}

    public function connect(): void
    {
        $scheme = $this->useTls ? 'tls' : 'tcp';
        $target = "{$scheme}://{$this->host}:{$this->port}";

        $errno = 0;
        $errstr = '';
        $socket = @stream_socket_client(
            $target,
            $errno,
            $errstr,
            $this->connectTimeoutSeconds,
            STREAM_CLIENT_CONNECT,
        );

        if ($socket === false) {
            throw new PluggyRenewException(
                "Falha ao conectar IMAP {$this->host}:{$this->port} - {$errstr} (#{$errno})",
                stage: 'imap_connect',
            );
        }

        stream_set_timeout($socket, $this->connectTimeoutSeconds);
        $this->socket = $socket;

        $greeting = $this->readLine();
        if (! str_starts_with($greeting, '* OK')) {
            throw new PluggyRenewException(
                "Greeting IMAP inesperado: ".substr($greeting, 0, 80),
                stage: 'imap_connect',
            );
        }
    }

    public function login(): void
    {
        $escapedPassword = $this->escapeQuoted($this->password);
        $this->command("LOGIN {$this->username} \"{$escapedPassword}\"");
    }

    public function selectInbox(): void
    {
        $this->command('SELECT INBOX');
    }

    /**
     * Busca mensagens não-lidas de um remetente desde uma data.
     *
     * @return int[] sequence numbers
     */
    public function searchUnseenFrom(string $from, Carbon $since): array
    {
        $sinceFormatted = $since->format('d-M-Y');
        $tag = $this->nextTag();

        $this->writeLine("{$tag} SEARCH UNSEEN FROM \"{$from}\" SINCE {$sinceFormatted}");

        $numbers = [];
        while (true) {
            $line = $this->readLine();

            if (str_starts_with($line, '* SEARCH')) {
                $rest = trim(substr($line, 8));
                if ($rest !== '') {
                    foreach (preg_split('/\s+/', $rest) as $n) {
                        if (ctype_digit($n)) {
                            $numbers[] = (int) $n;
                        }
                    }
                }
            }

            if (str_starts_with($line, "{$tag} ")) {
                if (! str_contains($line, ' OK ')) {
                    throw new PluggyRenewException(
                        "SEARCH retornou: ".substr($line, 0, 200),
                        stage: 'imap_search',
                    );
                }
                break;
            }
        }

        return $numbers;
    }

    /**
     * Faz FETCH de cabeçalhos + corpo da mensagem.
     */
    public function fetchBody(int $sequenceNumber): array
    {
        $tag = $this->nextTag();
        $this->writeLine(
            "{$tag} FETCH {$sequenceNumber} (BODY.PEEK[HEADER.FIELDS (SUBJECT FROM DATE CONTENT-TRANSFER-ENCODING)] BODY.PEEK[TEXT])"
        );

        $header = '';
        $body   = '';
        $section = null;

        while (true) {
            $line = $this->readLine(rtrim: false);

            // Início de uma section com literal {NNN}
            if (preg_match('/BODY\[HEADER\.FIELDS [^\]]+\] \{(\d+)\}/', $line, $m)) {
                $header = $this->readBytes((int) $m[1]);
                $this->readLine();
                continue;
            }

            if (preg_match('/BODY\[TEXT\] \{(\d+)\}/', $line, $m)) {
                $body = $this->readBytes((int) $m[1]);
                $this->readLine();
                continue;
            }

            $trimmed = rtrim($line, "\r\n");
            if (str_starts_with($trimmed, "{$tag} ")) {
                if (! str_contains($trimmed, ' OK ')) {
                    throw new PluggyRenewException(
                        "FETCH retornou: ".substr($trimmed, 0, 200),
                        stage: 'imap_fetch',
                    );
                }
                break;
            }
        }

        return [
            'header' => $header,
            'body'   => $body,
        ];
    }

    public function markSeen(int $sequenceNumber): void
    {
        $this->command("STORE {$sequenceNumber} +FLAGS (\\Seen)");
    }

    public function logout(): void
    {
        if ($this->socket === null) {
            return;
        }

        try {
            $this->command('LOGOUT');
        } catch (PluggyRenewException) {
            // já desconectou
        }

        @fclose($this->socket);
        $this->socket = null;
    }

    public function isConnected(): bool
    {
        return $this->socket !== null && ! feof($this->socket);
    }

    private function command(string $cmd): array
    {
        $tag = $this->nextTag();
        $this->writeLine("{$tag} {$cmd}");

        $lines = [];
        while (true) {
            $line = $this->readLine();
            $lines[] = $line;

            if (str_starts_with($line, "{$tag} ")) {
                if (! str_contains($line, ' OK ')) {
                    throw new PluggyRenewException(
                        "IMAP cmd falhou: ".substr($line, 0, 200),
                        stage: 'imap_command',
                    );
                }
                break;
            }
        }

        return $lines;
    }

    private function writeLine(string $line): void
    {
        if ($this->socket === null) {
            throw new PluggyRenewException('IMAP não conectado.', stage: 'imap_write');
        }

        $written = @fwrite($this->socket, $line."\r\n");
        if ($written === false) {
            throw new PluggyRenewException('Falha ao escrever no socket IMAP.', stage: 'imap_write');
        }
    }

    private function readLine(bool $rtrim = true): string
    {
        if ($this->socket === null) {
            throw new PluggyRenewException('IMAP não conectado.', stage: 'imap_read');
        }

        $line = @fgets($this->socket, 8192);
        if ($line === false) {
            throw new PluggyRenewException('Falha ao ler do socket IMAP.', stage: 'imap_read');
        }

        return $rtrim ? rtrim($line, "\r\n") : $line;
    }

    private function readBytes(int $count): string
    {
        if ($this->socket === null) {
            throw new PluggyRenewException('IMAP não conectado.', stage: 'imap_read');
        }

        $buffer = '';
        $remaining = $count;
        while ($remaining > 0) {
            $chunk = @fread($this->socket, $remaining);
            if ($chunk === false || $chunk === '') {
                throw new PluggyRenewException('Falha ao ler literal IMAP.', stage: 'imap_read');
            }
            $buffer .= $chunk;
            $remaining -= strlen($chunk);
        }

        return $buffer;
    }

    private function nextTag(): string
    {
        return 'a'.(++$this->tagCounter);
    }

    private function escapeQuoted(string $value): string
    {
        return str_replace(['\\', '"'], ['\\\\', '\\"'], $value);
    }
}
