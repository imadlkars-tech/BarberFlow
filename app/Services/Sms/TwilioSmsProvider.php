<?php

namespace App\Services\Sms;

use App\Contracts\SmsProviderInterface;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class TwilioSmsProvider implements SmsProviderInterface
{
    protected string $accountSid;
    protected string $authToken;
    protected string $from;

    public function __construct()
    {
        $this->accountSid = config('services.twilio.account_sid', env('TWILIO_ACCOUNT_SID', ''));
        $this->authToken = config('services.twilio.auth_token', env('TWILIO_AUTH_TOKEN', ''));
        $this->from = config('services.twilio.from', env('TWILIO_FROM', ''));
    }

    public function send(string $to, string $message): array
    {
        if (empty($this->accountSid) || empty($this->authToken)) {
            Log::error('Twilio SMS Failed: Credentials not configured.');
            return [
                'success' => false,
                'message_id' => null,
                'error_message' => 'Twilio credentials not configured.',
            ];
        }

        try {
            $response = Http::asForm()
                ->withBasicAuth($this->accountSid, $this->authToken)
                ->post("https://api.twilio.com/2010-04-01/Accounts/{$this->accountSid}/Messages.json", [
                    'To' => $to,
                    'From' => $this->from,
                    'Body' => $message,
                ]);

            if ($response->successful()) {
                $data = $response->json();
                return [
                    'success' => true,
                    'message_id' => $data['sid'] ?? null,
                    'error_message' => null,
                ];
            }

            Log::error('Twilio SMS HTTP Error: ' . $response->body());
            return [
                'success' => false,
                'message_id' => null,
                'error_message' => $response->json('message') ?? 'Unknown Twilio API error.',
            ];
        } catch (\Exception $e) {
            Log::error('Twilio SMS Exception: ' . $e->getMessage());
            return [
                'success' => false,
                'message_id' => null,
                'error_message' => $e->getMessage(),
            ];
        }
    }
}
