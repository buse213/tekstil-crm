<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Activity extends Model
{
    public const TYPES = [
        'arama' => 'Arama',
        'toplanti' => 'Toplantı',
        'not' => 'Not',
    ];

    protected $fillable = ['type', 'description', 'remind_at'];

    protected function casts(): array
    {
        return ['remind_at' => 'date', 'completed_at' => 'datetime'];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function scopeVisibleTo(Builder $query, User $user): void
    {
        $query->whereHas('customer', fn ($q) => $q->visibleTo($user));
    }

    public function isPending(): bool
    {
        return $this->remind_at !== null && $this->completed_at === null;
    }
}
