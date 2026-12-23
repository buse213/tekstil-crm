<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Opportunity extends Model
{
    public const STAGES = [
        'yeni' => 'Yeni',
        'gorusme' => 'Görüşme',
        'teklif' => 'Teklif',
        'kazanildi' => 'Kazanıldı',
        'kaybedildi' => 'Kaybedildi',
    ];

    public const CLOSED_STAGES = ['kazanildi', 'kaybedildi'];

    protected $fillable = ['customer_id', 'title', 'stage', 'estimated_amount', 'expected_close_date'];

    protected $attributes = ['stage' => 'yeni', 'estimated_amount' => 0];

    protected function casts(): array
    {
        return [
            'customer_id' => 'integer',
            'estimated_amount' => 'decimal:2',
            'expected_close_date' => 'date',
            'closed_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        // Kapanış tarihini aşama belirler
        static::saving(function (Opportunity $opportunity) {
            if ($opportunity->isDirty('stage')) {
                $opportunity->closed_at = in_array($opportunity->stage, self::CLOSED_STAGES, true) ? now() : null;
            }
        });

        // Fırsat kazanılınca aday müşteri aktif olur
        static::saved(function (Opportunity $opportunity) {
            if ($opportunity->stage === 'kazanildi') {
                $opportunity->customer()->where('status', 'aday')->update(['status' => 'aktif']);
            }
        });
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function samples(): HasMany
    {
        return $this->hasMany(Sample::class);
    }

    public function quotes(): HasMany
    {
        return $this->hasMany(Quote::class);
    }

    public function scopeVisibleTo(Builder $query, User $user): void
    {
        $query->whereHas('customer', fn ($q) => $q->visibleTo($user));
    }
}
