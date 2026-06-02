<?php

namespace App\Services;

use App\Models\AiInteraction;
use App\Models\Barber;
use App\Models\Reservation;
use App\Models\Schedule;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class BookingAssistantService
{
    private const INTENTS = [
        'faq'               => ['help', 'how', 'what', 'question', 'info', 'tell me'],
        'booking_help'      => ['book', 'reserve', 'appointment', 'schedule', 'slot', 'available'],
        'loyalty_help'      => ['points', 'loyalty', 'reward', 'tier', 'bronze', 'silver', 'gold', 'platinum'],
        'subscription_help' => ['subscription', 'plan', 'upgrade', 'premium', 'pro', 'free', 'billing'],
    ];

    private const FAQ_RESPONSES = [
        'cancel' => 'You can cancel a reservation from your Reservations page up to 2 hours before the scheduled time. Go to Reservations → select your booking → Cancel.',
        'reschedule' => 'To reschedule, visit your Reservations page, select the booking, and choose "Reschedule". You can pick any available slot from the barber\'s calendar.',
        'payment' => 'BarberFlow accepts credit/debit cards via Stripe, and local card payments. You can pay during checkout after booking.',
        'refund' => 'Refunds are processed within 5–7 business days to your original payment method. Contact support if you haven\'t received yours.',
        'barber' => 'You can browse our barbers at /barbers. Each barber has a public profile with reviews, specialties, and available slots.',
        'review' => 'After your appointment is completed, you can leave a review from your Reservations page. Reviews help other clients choose the best barber.',
    ];

    /**
     * Detect the intent from user input.
     */
    public function detectIntent(string $input): string
    {
        $lower = strtolower($input);

        foreach (self::INTENTS as $intent => $keywords) {
            foreach ($keywords as $kw) {
                if (str_contains($lower, $kw)) {
                    return $intent;
                }
            }
        }

        return 'faq';
    }

    /**
     * Generate an AI assistant response for a given input and user.
     */
    public function respond(string $input, User $user): string
    {
        $lower  = strtolower($input);
        $intent = $this->detectIntent($input);

        // FAQ keyword matching
        foreach (self::FAQ_RESPONSES as $keyword => $response) {
            if (str_contains($lower, $keyword)) {
                return $response;
            }
        }

        return match ($intent) {
            'booking_help' => $this->bookingHelpResponse($user),
            'loyalty_help' => $this->loyaltyHelpResponse($user),
            'subscription_help' => $this->subscriptionHelpResponse($user),
            default => $this->defaultFaqResponse(),
        };
    }

    /**
     * Suggest available booking slots for a user.
     */
    public function suggestSlots(User $user, ?int $barberId = null, ?string $preferredTime = null): array
    {
        $preferredHour = $preferredTime ? (int) substr($preferredTime, 0, 2) : 10;

        // If no barber specified, pick a popular one
        if (! $barberId) {
            $barberId = Reservation::where('user_id', $user->id)
                ->where('status', 'completed')
                ->groupBy('barber_id')
                ->orderByRaw('count(*) desc')
                ->value('barber_id');
        }

        $slots  = [];
        $date   = now()->addDay();

        for ($i = 0; $i < 14 && count($slots) < 5; $i++, $date = $date->copy()->addDay()) {
            if ($date->isWeekend()) {
                continue;
            }

            // Check no existing booking at this time
            $conflict = $barberId ? Reservation::where('barber_id', $barberId)
                ->whereDate('reservation_date', $date->toDateString())
                ->whereTime('start_time', sprintf('%02d:00:00', $preferredHour))
                ->whereIn('status', ['pending', 'confirmed'])
                ->exists() : false;

            if (! $conflict) {
                $slots[] = [
                    'date'   => $date->toDateString(),
                    'time'   => sprintf('%02d:00', $preferredHour),
                    'label'  => $date->format('D, M j') . ' at ' . sprintf('%02d:00', $preferredHour),
                    'barber_id' => $barberId,
                ];
            }
        }

        return $slots;
    }

    /**
     * Log an AI chat interaction.
     */
    public function logInteraction(User $user, string $intent, string $input, string $response, string $sessionId): AiInteraction
    {
        return AiInteraction::create([
            'user_id'    => $user->id,
            'session_id' => $sessionId,
            'intent'     => $intent,
            'input'      => $input,
            'response'   => $response,
        ]);
    }

    // ─── Private response builders ────────────────────────────────────────────

    private function bookingHelpResponse(User $user): string
    {
        $upcomingCount = Reservation::where('user_id', $user->id)
            ->whereIn('status', ['pending', 'confirmed'])
            ->where('reservation_date', '>=', now()->toDateString())
            ->count();

        if ($upcomingCount > 0) {
            return "You have {$upcomingCount} upcoming reservation(s). To book a new appointment, go to Browse Barbers and pick an available slot. Need help finding the best time?";
        }

        return "Ready to book? Head to Browse Barbers (/barbers) to see available barbers and open slots. You can filter by specialty or rating to find your perfect match!";
    }

    private function loyaltyHelpResponse(User $user): string
    {
        $loyalty = $user->loyaltyPoints;

        if ($loyalty) {
            return "You currently have {$loyalty->balance} loyalty points (Tier: {$loyalty->tier_label}). You earn 10 points per booking. Redeem at checkout for discounts!";
        }

        return "You earn 10 loyalty points for every completed booking. Points can be redeemed for discounts. Check your Loyalty Dashboard to track progress!";
    }

    private function subscriptionHelpResponse(User $user): string
    {
        $sub = $user->subscriptions()->where('stripe_status', 'active')->first();

        if ($sub) {
            return "You're on an active subscription plan. Visit /plans to see your benefits or upgrade to unlock features like AI recommendations and unlimited bookings.";
        }

        return "BarberFlow offers Free, Pro, and Premium plans. Pro unlocks chat, AI recommendations, and unlimited bookings. Visit /plans to upgrade!";
    }

    private function defaultFaqResponse(): string
    {
        return "I can help you with: booking appointments, managing reservations, loyalty points, subscription plans, or payments. What would you like to know?";
    }
}
