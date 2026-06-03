<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class LoyaltyRedemption extends Model
{
    use \App\Traits\BelongsToOrganization;
    use HasFactory;

    protected $guarded = [];

    // ─── Relationships ────────────────────────────────────────────────────────

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function reservation()
    {
        return $this->belongsTo(Reservation::class)->withTrashed();
    }

    public function transaction()
    {
        return $this->belongsTo(LoyaltyTransaction::class, 'loyalty_transaction_id');
    }

    // ─── Scopes ───────────────────────────────────────────────────────────────

    public function scopeApplied($query)
    {
        return $query->where('status', 'applied');
    }

    public function scopePending($query)
    {
        return $query->where('status', 'pending');
    }
}

