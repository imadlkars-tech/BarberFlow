<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreReviewRequest;
use App\Models\Reservation;
use App\Models\Review;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class ReviewController extends Controller
{
    public function store(StoreReviewRequest $request): RedirectResponse
    {
        $user = Auth::user();
        abort_unless($user, 401);

        $reservation = Reservation::findOrFail($request->validated('reservation_id'));

        if ($reservation->user_id !== $user->id) {
            abort(403, 'You can only review your own reservations.');
        }

        if ($reservation->status !== 'completed') {
            abort(422, 'You can only review completed reservations.');
        }

        try {
            DB::transaction(function () use ($request, $reservation, $user) {
                $review = Review::firstOrCreate(
                    [
                        'user_id' => $user->id,
                        'reservation_id' => $reservation->id,
                    ],
                    [
                        'barber_id' => $reservation->barber_id,
                        'rating' => $request->validated('rating'),
                        'comment' => $request->validated('comment'),
                    ]
                );

                if ($review->wasRecentlyCreated) {
                    $this->forgetReviewDependentCaches($reservation->barber_id);
                }
            });
        } catch (\Illuminate\Database\UniqueConstraintViolationException $e) {
            return back()->withErrors([
                'review' => 'You have already submitted a review for this reservation.',
            ]);
        }

        return back()->with('success', 'Review submitted successfully.');
    }

    public function update(StoreReviewRequest $request, Review $review): RedirectResponse
    {
        if ($review->user_id !== Auth::id()) {
            abort(403);
        }

        DB::transaction(function () use ($request, $review) {
            $review->update([
                'rating' => $request->validated('rating'),
                'comment' => $request->validated('comment'),
            ]);

            $this->forgetReviewDependentCaches($review->barber_id);
        });

        return back()->with('success', 'Review updated.');
    }

    public function destroy(Review $review): RedirectResponse
    {
        if ($review->user_id !== Auth::id()) {
            abort(403);
        }

        $barberId = $review->barber_id;

        DB::transaction(function () use ($review, $barberId) {
            $review->delete();
            $this->forgetReviewDependentCaches($barberId);
        });

        return back()->with('success', 'Review deleted.');
    }

    private function forgetReviewDependentCaches(int $barberId): void
    {
        Cache::forget("barber.{$barberId}.stats");
        Cache::forget('admin.dashboard.stats');
        Cache::forget('barbers:list:version');
    }
}
