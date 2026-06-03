<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;

class CustomerSegment extends Model
{
    use \App\Traits\BelongsToOrganization;
    protected $guarded = [];

    protected $casts = [
        'last_calculated_at' => 'datetime',
        'recency_score'      => 'integer',
        'frequency_score'    => 'integer',
        'monetary_score'     => 'integer',
        'rfm_score'          => 'integer',
    ];

    // ─── Relationships ────────────────────────────────────────────────────────

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    // ─── Accessors ────────────────────────────────────────────────────────────

    public function getRfmLabelAttribute(): string
    {
        return match ($this->segment) {
            'vip'       => '💎 VIP',
            'returning' => '🔄 Returning',
            'at_risk'   => '⚠️ At Risk',
            'churned'   => '❌ Churned',
            default     => '🆕 New',
        };
    }

    public function getChurnRiskLevelAttribute(): string
    {
        return match ($this->segment) {
            'at_risk' => 'medium',
            'churned' => 'high',
            default   => 'low',
        };
    }

    // ─── Scopes ───────────────────────────────────────────────────────────────

    public function scopeOfSegment(Builder $query, string $segment): Builder
    {
        return $query->where('segment', $segment);
    }

    public function scopeAtRisk(Builder $query): Builder
    {
        return $query->whereIn('segment', ['at_risk', 'churned']);
    }
}

