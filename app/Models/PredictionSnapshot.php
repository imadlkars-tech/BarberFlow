<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;

class PredictionSnapshot extends Model
{
    use \App\Traits\BelongsToOrganization;
    protected $guarded = [];

    protected $casts = [
        'prediction'     => 'array',
        'confidence'     => 'float',
        'calculated_at'  => 'datetime',
        'valid_for_date' => 'date',
    ];

    // ─── Relationships ────────────────────────────────────────────────────────

    public function barber()
    {
        return $this->belongsTo(Barber::class);
    }

    // ─── Scopes ───────────────────────────────────────────────────────────────

    public function scopeOfType(Builder $query, string $type): Builder
    {
        return $query->where('type', $type);
    }

    public function scopeForBarber(Builder $query, ?int $barberId): Builder
    {
        return $barberId
            ? $query->where('barber_id', $barberId)
            : $query->whereNull('barber_id');
    }
}

