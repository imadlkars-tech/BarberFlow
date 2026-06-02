<?php

namespace App\Contracts;

interface SmsProviderInterface
{
    /**
     * Send an SMS message.
     *
     * @param string $to
     * @param string $message
     * @return array Array containing 'success', 'message_id', 'error_message'
     */
    public function send(string $to, string $message): array;
}
