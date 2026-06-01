<?php

namespace App\Http\Controllers;

use App\Models\Service;
use Illuminate\Http\Request;

class AiController extends Controller
{
    /**
     * Suggest a service based on simple user preference.
     */
    public function suggest(Request $request)
    {
        $request->validate([
            'preference' => 'required|string'
        ]);

        $preference = strtolower($request->preference);
        $services = Service::all();

        if ($services->isEmpty()) {
            $suggestion = (object) [
                'name' => 'Classic Haircut',
                'price' => 25.00,
            ];

            return response()->json([
                'suggestion' => $suggestion,
                'message' => "Based on your preference for '{$preference}', we recommend our {$suggestion->name}.",
            ]);
        }

        // Simple keyword matching for "AI" feel without microservices
        $suggestion = null;
        if (str_contains($preference, 'short') || str_contains($preference, 'fade')) {
            $suggestion = $services->where('name', 'Classic Haircut')->first();
        } elseif (str_contains($preference, 'beard') || str_contains($preference, 'trim')) {
            $suggestion = $services->where('name', 'Beard Trim')->first();
        } elseif (str_contains($preference, 'long') || str_contains($preference, 'full')) {
            $suggestion = $services->where('name', 'Full Service')->first();
        }

        if (! $suggestion) {
            $suggestion = $services->random();
        }

        return response()->json([
            'suggestion' => $suggestion,
            'message' => "Based on your preference for '{$preference}', we recommend our {$suggestion->name}."
        ]);
    }
}
