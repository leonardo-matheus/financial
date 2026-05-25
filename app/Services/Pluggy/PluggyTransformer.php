<?php

namespace App\Services\Pluggy;

use Illuminate\Support\Carbon;

class PluggyTransformer
{
    public function item(array $raw, int $userId): array
    {
        return [
            'user_id'            => $userId,
            'pluggy_item_id'     => (string) $raw['id'],
            'connector_id'       => $raw['connector']['id'] ?? null,
            'connector_name'     => $raw['connector']['name'] ?? 'Desconhecido',
            'connector_logo_url' => $raw['connector']['imageUrl'] ?? null,
            'status'             => $raw['status'] ?? 'UNKNOWN',
            'pluggy_updated_at'  => $this->parseDate($raw['updatedAt'] ?? null),
            'last_synced_at'     => now(),
        ];
    }

    public function account(array $raw, int $userId, int $pluggyItemIdLocal): array
    {
        return [
            'user_id'              => $userId,
            'pluggy_item_id_local' => $pluggyItemIdLocal,
            'pluggy_account_id'    => (string) $raw['id'],
            'name'                 => $raw['name'] ?? ($raw['marketingName'] ?? 'Sem nome'),
            'type'                 => $raw['type'] ?? 'BANK',
            'subtype'              => $raw['subtype'] ?? null,
            'number'               => $this->maskNumber($raw['number'] ?? null),
            'balance'              => (float) ($raw['balance'] ?? 0),
            'currency'             => $raw['currencyCode'] ?? 'BRL',
            'last_synced_at'       => now(),
        ];
    }

    public function transaction(
        array $raw,
        int $userId,
        int $cachedAccountIdLocal,
        string $pluggyAccountId
    ): array {
        $amount = (float) ($raw['amount'] ?? 0);
        $type   = $raw['type'] ?? ($amount < 0 ? 'DEBIT' : 'CREDIT');

        return [
            'user_id'                 => $userId,
            'cached_account_id_local' => $cachedAccountIdLocal,
            'pluggy_transaction_id'   => (string) $raw['id'],
            'pluggy_account_id'       => $pluggyAccountId,
            'description'             => mb_substr((string) ($raw['description'] ?? ''), 0, 500),
            'amount'                  => $amount,
            'date'                    => $this->parseDate($raw['date'] ?? null)?->toDateString() ?? now()->toDateString(),
            'type'                    => $type,
            'category'                => $raw['category'] ?? null,
            'balance_after'           => isset($raw['balance']) ? (float) $raw['balance'] : null,
            'last_synced_at'          => now(),
        ];
    }

    private function parseDate(?string $value): ?Carbon
    {
        if ($value === null) {
            return null;
        }

        try {
            return Carbon::parse($value);
        } catch (\Throwable) {
            return null;
        }
    }

    private function maskNumber(?string $number): ?string
    {
        if ($number === null || $number === '') {
            return null;
        }

        $clean = preg_replace('/[^0-9]/', '', $number);
        if ($clean === null || strlen($clean) <= 4) {
            return $number;
        }

        return '****'.substr($clean, -4);
    }
}
