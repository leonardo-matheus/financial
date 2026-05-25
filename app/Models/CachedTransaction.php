<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CachedTransaction extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'cached_account_id_local',
        'pluggy_transaction_id',
        'pluggy_account_id',
        'description',
        'amount',
        'date',
        'type',
        'category',
        'balance_after',
        'is_ignored',
        'last_synced_at',
    ];

    protected function casts(): array
    {
        return [
            'amount'         => 'decimal:2',
            'date'           => 'date',
            'balance_after'  => 'decimal:2',
            'is_ignored'     => 'boolean',
            'last_synced_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(CachedAccount::class, 'cached_account_id_local');
    }
}
