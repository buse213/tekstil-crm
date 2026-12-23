<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Quote extends Model
{
    public const STATUSES = [
        'taslak' => 'Taslak',
        'gonderildi' => 'Gönderildi',
        'onaylandi' => 'Onaylandı',
        'reddedildi' => 'Reddedildi',
    ];

    // Hangi durumdan hangisine geçilebilir
    public const TRANSITIONS = [
        'taslak' => ['gonderildi'],
        'gonderildi' => ['onaylandi', 'reddedildi'],
    ];

    public const CURRENCIES = ['TRY', 'USD', 'EUR'];

    // status ve total bilerek yok: controller belirler
    protected $fillable = ['currency', 'valid_until'];

    protected $attributes = ['currency' => 'TRY', 'status' => 'taslak'];

    protected function casts(): array
    {
        return ['valid_until' => 'date', 'total' => 'decimal:2'];
    }

    public function opportunity(): BelongsTo
    {
        return $this->belongsTo(Opportunity::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(QuoteItem::class);
    }

    public function isDraft(): bool
    {
        return $this->status === 'taslak';
    }

    public function nextStatuses(): array
    {
        return self::TRANSITIONS[$this->status] ?? [];
    }
}
