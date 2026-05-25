<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'password',
        'avatar',
        'currency',
        'must_change_password',
        'last_login_at',
        'last_login_ip',
        'pluggy_bridge_secret_hash',
    ];

    protected $hidden = [
        'password',
        'remember_token',
        'pluggy_bridge_secret_hash',
    ];

    protected function casts(): array
    {
        return [
            'last_login_at'        => 'datetime',
            'must_change_password' => 'boolean',
            'password'             => 'hashed',
        ];
    }

    public function pluggyBridgeToken(): HasOne
    {
        return $this->hasOne(PluggyBridgeToken::class);
    }

    public function pluggyItems(): HasMany
    {
        return $this->hasMany(PluggyItem::class);
    }

    public function cachedAccounts(): HasMany
    {
        return $this->hasMany(CachedAccount::class);
    }

    public function cachedTransactions(): HasMany
    {
        return $this->hasMany(CachedTransaction::class);
    }
}
