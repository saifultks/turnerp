<?php

namespace App\Services\Messaging;

use App\Models\IntegrationConnection;

/**
 * Resolves the tenant's active SMS gateway connection and dispatches messages
 * through the matching driver. SMS gateways live under the "messaging"
 * integration category with any platform other than "smtp".
 */
class SmsManager
{
    public function activeConnection(): ?IntegrationConnection
    {
        return IntegrationConnection::query()
            ->where('category', 'messaging')
            ->where('platform', '!=', 'smtp')
            ->where('is_active', true)
            ->latest('updated_at')
            ->first();
    }

    public function configured(): bool
    {
        return $this->activeConnection() !== null;
    }

    public function driver(string $provider): SmsGateway
    {
        return match ($provider) {
            'twilio' => new TwilioDriver,
            default => new GenericHttpSmsDriver,
        };
    }

    /**
     * @return array{ok: bool, provider?: string, response?: string, status?: int, error?: string}
     */
    public function send(string $to, string $message, ?IntegrationConnection $connection = null): array
    {
        $connection ??= $this->activeConnection();
        if (! $connection) {
            return ['ok' => false, 'error' => 'No SMS gateway configured.'];
        }

        $result = $this->driver((string) $connection->platform)->send($to, $message, $connection);
        $result['provider'] = (string) $connection->platform;

        return $result;
    }
}
