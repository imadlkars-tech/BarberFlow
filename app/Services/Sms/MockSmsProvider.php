<?php

namespace App\Services\Sms;

use App\Contracts\SmsProviderInterface;
use Illuminate\Support\Facades\Log;

class MockSmsProvider implements SmsProviderInterface
{
    public function send(string $to, string $message): array
    {
        // Simulate a successful SMS delivery
        Log::info("MOCK SMS to {$to}: {$message}");

        return [
            'success' => true,
            'message_id' => 'mock_sid_' . uniqid(),
            'error_message' => null,
        ];
    }
}
