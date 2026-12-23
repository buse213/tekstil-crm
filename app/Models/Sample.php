<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Sample extends Model
{
    public const STATUSES = [
        'istendi' => 'İstendi',
        'gonderildi' => 'Gönderildi',
        'onaylandi' => 'Onaylandı',
        'reddedildi' => 'Reddedildi',
    ];

    protected $fillable = ['fabric', 'color', 'status'];

    protected function casts(): array
    {
        return ['sent_at' => 'date'];
    }

    public function opportunity(): BelongsTo
    {
        return $this->belongsTo(Opportunity::class);
    }
}
