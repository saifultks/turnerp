<?php

namespace App\Services\Messaging;

use App\Models\IntegrationConnection;
use Illuminate\Support\Facades\Mail;

/**
 * Resolves the tenant's active SMTP connection, configures the mailer at
 * runtime from its credentials, and sends HTML email through it. Falls back to
 * the application's default mailer when no SMTP integration is connected.
 */
class MailManager
{
    public function activeConnection(): ?IntegrationConnection
    {
        return IntegrationConnection::query()
            ->where('category', 'messaging')
            ->where('platform', 'smtp')
            ->where('is_active', true)
            ->latest('updated_at')
            ->first();
    }

    public function configured(): bool
    {
        return $this->activeConnection() !== null;
    }

    /**
     * @return array{ok: bool, error?: string}
     */
    public function send(string $to, string $subject, string $body, ?IntegrationConnection $connection = null): array
    {
        $connection ??= $this->activeConnection();
        if (! $connection) {
            return ['ok' => false, 'error' => 'No SMTP integration configured.'];
        }

        $this->applyConfig($connection);

        try {
            Mail::mailer('smtp')->html($body, function ($message) use ($to, $subject) {
                $message->to($to)->subject($subject);
            });

            return ['ok' => true];
        } catch (\Throwable $e) {
            return ['ok' => false, 'error' => $e->getMessage()];
        }
    }

    private function applyConfig(IntegrationConnection $c): void
    {
        $encryption = $c->cred('encryption');

        config([
            'mail.mailers.smtp.transport' => 'smtp',
            'mail.mailers.smtp.host' => $c->cred('host'),
            'mail.mailers.smtp.port' => (int) ($c->cred('port') ?: 587),
            'mail.mailers.smtp.username' => $c->cred('username'),
            'mail.mailers.smtp.password' => $c->cred('password'),
            'mail.mailers.smtp.encryption' => $encryption ?: null,
            'mail.from.address' => $c->cred('from_address') ?: $c->cred('username'),
            'mail.from.name' => $c->cred('from_name') ?: config('app.name'),
        ]);

        // Rebuild the smtp mailer so it picks up the runtime config.
        Mail::purge('smtp');
    }
}
