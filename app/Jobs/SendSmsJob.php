<?php

namespace App\Jobs;

use App\Contracts\SmsProviderInterface;
use App\Models\SmsDelivery;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class SendSmsJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $tries = 3;

    public function backoff(): array
    {
        return [60, 300, 900]; // 1 min, 5 mins, 15 mins
    }

    public function __construct(
        public SmsDelivery $delivery,
        public string $message
    ) {}

    public function handle(SmsProviderInterface $smsProvider): void
    {
        if ($this->delivery->status === 'sent') {
            return;
        }

        try {
            $result = $smsProvider->send($this->delivery->phone_number, $this->message);

            if ($result['success']) {
                $this->delivery->update([
                    'status' => 'sent',
                    'provider_message_id' => $result['message_id'],
                    'sent_at' => now(),
                ]);
            } else {
                $this->delivery->update([
                    'error_message' => $result['error_message'],
                ]);
                $this->fail(new \Exception('SMS Provider Error: ' . $result['error_message']));
            }
        } catch (\Exception $e) {
            $this->delivery->update([
                'error_message' => $e->getMessage(),
            ]);
            throw $e;
        }
    }

    public function failed(\Throwable $exception): void
    {
        $this->delivery->update([
            'status' => 'failed',
            'error_message' => substr($exception->getMessage(), 0, 500),
        ]);
        
        Log::error('SendSmsJob failed completely for delivery ID ' . $this->delivery->id . ': ' . $exception->getMessage());
    }
}
