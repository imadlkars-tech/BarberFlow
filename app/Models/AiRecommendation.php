<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;

class AiRecommendation extends Model
{
    use \App\Traits\BelongsToOrganization;
    protected $guarded = [];

    protected $casts = [
        'metadata'   => 'array',
        'score'      => 'float',
        'shown_at'   => 'datetime',
        'clicked_at' => 'datetime',
        'expires_at' => 'datetime',
    ];

    // ─── Relationships ────────────────────────────────────────────────────────

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    // ─── Scopes ───────────────────────────────────────────────────────────────

    public function scopeActive(Builder $query): Builder
    {
        return $query->where(function ($q) {
            $q->whereNull('expires_at')->orWhere('expires_at', '>', now());
        });
    }

    public function scopeOfType(Builder $query, string $type): Builder
    {
        return $query->where('type', $type);
    }

    public function scopeForUser(Builder $query, int $userId): Builder
    {
        return $query->where('user_id', $userId);
    }

    // ─── Helpers ──────────────────────────────────────────────────────────────

    public function markShown(): void
    {
        if (! $this->shown_at) {
            $this->update(['shown_at' => now()]);
        }
    }

    public function markClicked(): void
    {
        $this->update(['clicked_at' => now()]);
    }
}

