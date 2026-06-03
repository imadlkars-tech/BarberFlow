<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Reservation extends Model
{
    use \App\Traits\BelongsToOrganization;
    use HasFactory, SoftDeletes;

    protected $guarded = [];

    protected $casts = [
        'reservation_date' => 'date:Y-m-d',
        'start_time' => 'datetime:H:i',
        'end_time' => 'datetime:H:i',
        'total_price' => 'decimal:2',
        'checked_in_at' => 'datetime',
        'no_show_marked_at' => 'datetime',
        'locked_at' => 'datetime',
        'cancelled_at' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class)->withTrashed();
    }

    public function barber()
    {
        return $this->belongsTo(Barber::class)->withTrashed();
    }

    public function hairstyle()
    {
        return $this->belongsTo(Hairstyle::class);
    }

    public function services()
    {
        return $this->belongsToMany(Service::class, 'reservation_service')
            ->withTimestamps();
    }

    public function payment()
    {
        return $this->hasOne(Payment::class);
    }

    public function checkedInBy()
    {
        return $this->belongsTo(User::class, 'checked_in_by')->withTrashed();
    }

    public function review()
    {
        return $this->hasOne(Review::class);
    }

    public function reviews()
    {
        return $this->hasMany(Review::class);
    }

    public function reminders()
    {
        return $this->hasMany(ReservationReminder::class);
    }

    public function smsDeliveries()
    {
        return $this->hasMany(SmsDelivery::class);
    }

    protected static function booted()
    {
        static::creating(function ($reservation) {
            if (! $reservation->qr_code) {
                $reservation->qr_code = Str::random(48);
            }
        });

        static::updated(function ($reservation) {
            if ($reservation->wasChanged('status')) {
                if ($reservation->status === 'cancelled') {
                    \App\Events\ReservationCancelled::dispatch($reservation);
                } elseif ($reservation->status === 'confirmed') {
                    \App\Events\ReservationConfirmed::dispatch($reservation);
                }
            }
        });

        static::updating(function ($reservation) {
            // If the reservation is locked (e.g. payment confirmed), prevent modifying critical fields.
            // Only allow status changes (like completed/cancelled).
            if ($reservation->getOriginal('locked_at')) {
                $dirty = array_diff(array_keys($reservation->getDirty()), [
                    'status',
                    'updated_at',
                    'cancelled_at',
                    'no_show_marked_at',
                ]);

                if (!empty($dirty)) {
                    throw new \DomainException('Reservation is locked after payment. Cannot modify: ' . implode(', ', $dirty));
                }
            }

            if (! $reservation->isDirty('status')) {
                return;
            }

            $oldStatus = $reservation->getOriginal('status') ?? 'pending';
            $newStatus = $reservation->status;

            $allowed = [
                'pending' => ['confirmed', 'cancelled'],
                'confirmed' => ['completed', 'cancelled', 'no_show'],
                'completed' => [],
                'cancelled' => [],
                'no_show' => [],
            ];

            if (! isset($allowed[$oldStatus]) || ! in_array($newStatus, $allowed[$oldStatus], true)) {
                throw new \DomainException(
                    "Invalid status transition from '{$oldStatus}' to '{$newStatus}'."
                );
            }

            // Set timestamps on transition
            match ($newStatus) {
                'cancelled' => $reservation->cancelled_at = now(),
                'no_show' => $reservation->no_show_marked_at = now(),
                default => null,
            };
        });
    }

    /**
     * Lock the reservation to prevent further modification.
     */
    public function lock(string $reason = 'payment_confirmed'): void
    {
        $this->update([
            'locked_at' => now(),
            'locked_reason' => $reason,
        ]);
    }
}

