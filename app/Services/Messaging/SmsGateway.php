<?php

namespace App\Services\Messaging;

use App\Models\IntegrationConnection;

interface SmsGateway
{
    /**
     * Send one SMS through the given connection.
     *
     * @return array{ok: bool, response?: string, status?: int, error?: string}
     */
    public function send(string $to, string $message, IntegrationConnection $connection): array;
}
