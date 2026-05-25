<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Receivable extends Model
{
    use HasFactory;

    public const STATUS_PENDING   = 'PENDING';
    public const STATUS_RECEIVED  = 'RECEIVED';
    public const STATUS_CANCELLED = 'CANCELLED';

    protected $fillable = [
        'user_id',
        'description',
        'amount',
        'due_date',
        'status',
        'payer_name',
        'received_at',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'amount'      => 'decimal:2',
            'due_date'    => 'date',
            'received_at' => 'date',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function isOverdue(): bool
    {
        return $this->status === self::STATUS_PENDING
            && $this->due_date !== null
            && $this->due_date->isPast();
    }

    public function statusLabel(): string
    {
        if ($this->isOverdue()) {
            return 'VENCIDO';
        }

        return match ($this->status) {
            self::STATUS_PENDING   => 'PENDENTE',
            self::STATUS_RECEIVED  => 'RECEBIDO',
            self::STATUS_CANCELLED => 'CANCELADO',
            default                => $this->status,
        };
    }
}
