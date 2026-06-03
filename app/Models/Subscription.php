<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Subscription extends Model
{
    use \App\Traits\BelongsToOrganization;
    use HasFactory;

    protected $guarded = [];

    protected $casts = [
        'trial_ends_at' => 'datetime',
        'current_period_start' => 'datetime',
        'current_period_end' => 'datetime',
        'ends_at' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function plan()
    {
        return $this->belongsTo(Plan::class);
    }

    public function invoices()
    {
        return $this->hasMany(Invoice::class);
    }

    /**
     * Check if the subscription is active.
     */
    public function isActive(): bool
    {
        // Active status includes 'active' or 'trialing'
        if (!in_array($this->stripe_status, ['active', 'trialing'])) {
            return false;
        }

        // If cancelled, it is active until the end of the period
        if ($this->ends_at && $this->ends_at->isPast()) {
            return false;
        }

        return true;
    }
}

