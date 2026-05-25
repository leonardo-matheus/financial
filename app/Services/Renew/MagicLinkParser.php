<?php

namespace App\Services\Renew;

use App\Exceptions\PluggyRenewException;

class MagicLinkParser
{
    private const URL_PATTERN = '#https?://[^/\s"\'<>]*auth0\.com/passwordless/verify_redirect\?[^\s"\'<>]+#i';

    public function extractAuth0VerifyUrl(string $body, string $headers = ''): string
    {
        $encoding = $this->detectTransferEncoding($headers);
        $decoded  = $this->decode($body, $encoding);

        if (preg_match(self::URL_PATTERN, $decoded, $matches)) {
            return html_entity_decode(trim($matches[0], "\"'<>) "));
        }

        $unescaped = stripslashes(str_replace(['&amp;', '=3D'], ['&', '='], $decoded));
        if (preg_match(self::URL_PATTERN, $unescaped, $matches)) {
            return html_entity_decode(trim($matches[0], "\"'<>) "));
        }

        throw new PluggyRenewException(
            'Email recebido mas sem link Auth0 reconhecível.',
            stage: 'parse_link',
        );
    }

    private function detectTransferEncoding(string $headers): string
    {
        if (preg_match('/content-transfer-encoding:\s*([a-z0-9-]+)/i', $headers, $m)) {
            return strtolower(trim($m[1]));
        }

        return '7bit';
    }

    private function decode(string $body, string $encoding): string
    {
        return match ($encoding) {
            'quoted-printable' => quoted_printable_decode($body),
            'base64'           => base64_decode($body, true) ?: $body,
            default            => $body,
        };
    }
}
