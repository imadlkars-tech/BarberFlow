<?php

namespace App\Http\Controllers;

use App\Models\Service;
use App\Services\AIRecommendationService;
use App\Services\BookingAssistantService;
use App\Events\AiInteractionLogged;
use Illuminate\Http\Request;
use Inertia\Inertia;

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

    /**
     * Display client personalized recommendations.
     */
    public function recommendations(Request $request)
    {
        $user = $request->user();
        $service = app(AIRecommendationService::class);
        
        $recommendations = $service->getActiveForUser($user);
        if ($recommendations->isEmpty()) {
            $recs = $service->generateForUser($user);
            $service->storeRecommendations($user, $recs);
            $recommendations = $service->getActiveForUser($user);
        }

        return Inertia::render('Client/AIRecommendations', [
            'recommendations' => $recommendations
        ]);
    }

    /**
     * Perform FAQ booking assistant chat.
     */
    public function chat(Request $request)
    {
        $request->validate([
            'message' => 'required|string',
            'session_id' => 'required|string'
        ]);

        $user = $request->user();
        $input = $request->message;
        $sessionId = $request->session_id;

        $assistant = app(BookingAssistantService::class);
        $intent = $assistant->detectIntent($input);
        $response = $assistant->respond($input, $user);

        $interaction = $assistant->logInteraction($user, $intent, $input, $response, $sessionId);

        event(new AiInteractionLogged($interaction->id));

        return response()->json([
            'response' => $response,
            'intent' => $intent,
        ]);
    }

    /**
     * Suggest specific slots for booking.
     */
    public function slots(Request $request)
    {
        $request->validate([
            'barber_id' => 'nullable|integer',
            'preferred_time' => 'nullable|string'
        ]);

        $user = $request->user();
        $assistant = app(BookingAssistantService::class);

        $slots = $assistant->suggestSlots(
            $user,
            $request->barber_id ? (int) $request->barber_id : null,
            $request->preferred_time
        );

        return response()->json([
            'slots' => $slots
        ]);
    }
}
