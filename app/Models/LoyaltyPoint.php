<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class LoyaltyPoint extends Model
{
    use \App\Traits\BelongsToOrganization;
    use HasFactory;

    protected $guarded = [];

    protected $casts = [
        'tier_updated_at' => 'datetime',
        'last_earned_at'  => 'datetime',
    ];

    // ─── Relationships ────────────────────────────────────────────────────────

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function transactions()
    {
        return $this->hasMany(LoyaltyTransaction::class, 'user_id', 'user_id');
    }

    // ─── Tier Helpers ─────────────────────────────────────────────────────────

    /**
     * Resolve the correct tier name based on lifetime earned points.
     */
    public static function resolveTier(int $totalEarned): string
    {
        $tiers = config('loyalty.tiers', [
            'bronze'   => 0,
            'silver'   => 500,
            'gold'     => 1500,
            'platinum' => 5000,
        ]);

        $resolved = 'bronze';
        foreach ($tiers as $tier => $threshold) {
            if ($totalEarned >= $threshold) {
                $resolved = $tier;
            }
        }

        return $resolved;
    }

    /**
     * Human-readable tier label with emoji.
     */
    public function getTierLabelAttribute(): string
    {
        return match ($this->tier) {
            'silver'   => '🥈 Silver',
            'gold'     => '🥇 Gold',
            'platinum' => '💎 Platinum',
            default    => '🥉 Bronze',
        };
    }

    /**
     * Points needed to reach the next tier.
     */
    public function getPointsToNextTierAttribute(): ?int
    {
        $tiers = config('loyalty.tiers', []);
        $thresholds = array_values($tiers);
        $keys = array_keys($tiers);

        $currentIndex = array_search($this->tier, $keys);

        if ($currentIndex === false || $currentIndex >= count($thresholds) - 1) {
            return null; // already at top tier
        }

        return max(0, $thresholds[$currentIndex + 1] - $this->total_earned);
    }

    /**
     * Percentage progress to next tier.
     */
    public function getTierProgressAttribute(): float
    {
        $tiers = config('loyalty.tiers', []);
        $keys = array_keys($tiers);
        $thresholds = array_values($tiers);

        $currentIndex = array_search($this->tier, $keys);
        if ($currentIndex === false || $currentIndex >= count($thresholds) - 1) {
            return 100.0;
        }

        $start = $thresholds[$currentIndex];
        $end   = $thresholds[$currentIndex + 1];
        $range = $end - $start;

        if ($range <= 0) {
            return 100.0;
        }

        return min(100.0, round((($this->total_earned - $start) / $range) * 100, 1));
    }
}

