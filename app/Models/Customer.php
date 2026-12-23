<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Customer extends Model
{
    public const STATUSES = [
        'aday' => 'Aday',
        'aktif' => 'Aktif',
        'pasif' => 'Pasif',
    ];

    // user_id bilerek yok: sorumluyu controller belirler
    protected $fillable = ['company_name', 'tax_number', 'city', 'status'];

    protected $attributes = ['status' => 'aday'];

    protected function casts(): array
    {
        return ['user_id' => 'integer'];
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function contacts(): HasMany
    {
        return $this->hasMany(Contact::class);
    }

    public function opportunities(): HasMany
    {
        return $this->hasMany(Opportunity::class);
    }

    public function activities(): HasMany
    {
        return $this->hasMany(Activity::class)->latest();
    }

    public function scopeVisibleTo(Builder $query, User $user): void
    {
        if (! $user->isManager()) {
            $query->where('user_id', $user->id);
        }
    }
}
