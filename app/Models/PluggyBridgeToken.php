<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Crypt;

class PluggyBridgeToken extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'encrypted_token',
        'pluggy_email',
        'pluggy_sub',
        'expires_at',
        'captured_at',
        'last_used_at',
        'last_renew_attempt_at',
        'last_renew_error',
    ];

    protected $hidden = [
        'encrypted_token',
    ];

    protected function casts(): array
    {
        return [
            'expires_at'            => 'datetime',
            'captured_at'           => 'datetime',
            'last_used_at'          => 'datetime',
            'last_renew_attempt_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function decryptedToken(): string
    {
        return Crypt::decryptString($this->encrypted_token);
    }

    public function isExpired(): bool
    {
        return $this->expires_at !== null && $this->expires_at->isPast();
    }
}
