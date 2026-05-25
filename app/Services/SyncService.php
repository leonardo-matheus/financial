<?php

namespace App\Services;

use App\Exceptions\PluggyApiException;
use App\Exceptions\PluggyTokenExpiredException;
use App\Models\CachedAccount;
use App\Models\CachedTransaction;
use App\Models\PluggyItem;
use App\Models\User;
use App\Services\Pluggy\PluggyTransformer;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;

class SyncService
{
    public function __construct(
        private readonly PluggyTransformer $transformer,
    ) {}

    public function syncAll(User $user, PluggyBridgeService $bridge): array
    {
        $startedAt = microtime(true);
        $errors    = [];
        $counters  = ['items' => 0, 'accounts' => 0, 'transactions' => 0];

        try {
            $itemsResponse = $bridge->listItems();
            $items = $itemsResponse['results'] ?? (is_array($itemsResponse) ? $itemsResponse : []);
        } catch (PluggyTokenExpiredException $e) {
            return $this->result(0, 0, 0, [$e->getMessage()], $startedAt);
        }

        foreach ($items as $rawItem) {
            try {
                $itemData = $this->transformer->item($rawItem, $user->id);
                $item = PluggyItem::updateOrCreate(
                    ['pluggy_item_id' => $itemData['pluggy_item_id']],
                    $itemData,
                );
                $counters['items']++;

                $accounts = $bridge->listAccounts($item->pluggy_item_id);

                foreach ($accounts as $rawAccount) {
                    try {
                        $accountData = $this->transformer->account($rawAccount, $user->id, $item->id);
                        $account = CachedAccount::updateOrCreate(
                            ['pluggy_account_id' => $accountData['pluggy_account_id']],
                            $accountData,
                        );
                        $counters['accounts']++;

                        $counters['transactions'] += $this->syncTransactions(
                            $bridge,
                            $user,
                            $account,
                        );
                    } catch (PluggyApiException $e) {
                        $errors[] = "Conta {$rawAccount['id']}: {$e->getMessage()}";
                        Log::warning('Sync: erro em conta.', [
                            'user_id'    => $user->id,
                            'account_id' => $rawAccount['id'] ?? null,
                            'error'      => $e->getMessage(),
                        ]);
                    }
                }
            } catch (PluggyTokenExpiredException $e) {
                $errors[] = $e->getMessage();
                break;
            } catch (PluggyApiException $e) {
                $errors[] = "Item {$rawItem['id']}: {$e->getMessage()}";
                Log::warning('Sync: erro em item.', [
                    'user_id' => $user->id,
                    'item_id' => $rawItem['id'] ?? null,
                    'error'   => $e->getMessage(),
                ]);
            }
        }

        return $this->result(
            $counters['items'],
            $counters['accounts'],
            $counters['transactions'],
            $errors,
            $startedAt,
        );
    }

    private function syncTransactions(
        PluggyBridgeService $bridge,
        User $user,
        CachedAccount $account,
    ): int {
        $daysBack = (int) config('services.pluggy_bridge.tx_days_back', 30);
        $from = Carbon::now()->subDays($daysBack)->startOfDay();
        $to   = Carbon::now()->endOfDay();

        $imported = 0;
        $page = 1;

        do {
            $response = $bridge->listTransactions($account->pluggy_account_id, $from, $to, $page);
            $transactions = $response['results'] ?? (is_array($response) ? $response : []);

            foreach ($transactions as $rawTx) {
                $txData = $this->transformer->transaction(
                    $rawTx,
                    $user->id,
                    $account->id,
                    $account->pluggy_account_id,
                );
                CachedTransaction::updateOrCreate(
                    ['pluggy_transaction_id' => $txData['pluggy_transaction_id']],
                    $txData,
                );
                $imported++;
            }

            $hasMore = ($response['page'] ?? $page) < ($response['totalPages'] ?? $page);
            $page++;
        } while ($hasMore && $page <= 20);

        return $imported;
    }

    private function result(int $items, int $accounts, int $transactions, array $errors, float $startedAt): array
    {
        return [
            'items'        => $items,
            'accounts'     => $accounts,
            'transactions' => $transactions,
            'duration_ms'  => (int) ((microtime(true) - $startedAt) * 1000),
            'errors'       => $errors,
        ];
    }
}
