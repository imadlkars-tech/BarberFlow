<?php

namespace App\Http\Controllers;

use App\Models\Barber;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class FavoriteController extends Controller
{
    public function toggle(Request $request, Barber $barber)
    {
        $user = Auth::user();
        abort_unless($user, 401);
        
        $user->favoriteBarbers()->toggle($barber->id);

        return back()->with('success', 'Favorites updated.');
    }

    public function index()
    {
        $user = Auth::user();
        abort_unless($user, 401);
        
        $favorites = $user->favoriteBarbers()
            ->with('user', 'barberShop.location', 'reviews:id,barber_id,rating')
            ->withAvg('reviews', 'rating')
            ->withCount('reviews')
            ->get();

        return inertia('Client/Favorites', [
            'favorites' => $favorites
        ]);
    }
}
