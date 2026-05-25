<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CachedAccount extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'pluggy_item_id_local',
        'pluggy_account_id',
        'name',
        'type',
        'subtype',
        'number',
        'balance',
        'currency',
        'is_visible',
        'last_synced_at',
    ];

    protected function casts(): array
    {
        return [
            'balance'        => 'decimal:2',
            'is_visible'     => 'boolean',
            'last_synced_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(PluggyItem::class, 'pluggy_item_id_local');
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(CachedTransaction::class, 'cached_account_id_local');
    }
}
