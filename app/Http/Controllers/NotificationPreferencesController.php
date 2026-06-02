<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Redirect;

class NotificationPreferencesController extends Controller
{
    public function update(Request $request)
    {
        $validated = $request->validate([
            'email_reminders' => ['required', 'boolean'],
            'sms_reminders' => ['required', 'boolean'],
            'phone_number' => ['nullable', 'string', 'max:20'],
        ]);

        $user = $request->user();
        
        $preferences = $user->notification_preferences ?? [];
        $preferences['email_reminders'] = $validated['email_reminders'];
        $preferences['sms_reminders'] = $validated['sms_reminders'];

        $user->forceFill([
            'phone_number' => array_key_exists('phone_number', $validated) ? $validated['phone_number'] : $user->phone_number,
            'notification_preferences' => $preferences,
        ])->save();

        return Redirect::back()->with('status', 'notification-preferences-updated');
    }
}
