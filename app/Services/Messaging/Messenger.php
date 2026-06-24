<?php

namespace App\Services\Messaging;

use App\Models\IntegrationConnection;
use App\Models\MessageLog;

/**
 * Single entry point for sending transactional/marketing email and SMS.
 * Dispatches through the tenant's configured gateways and records every
 * attempt in the message log for auditing.
 */
class Messenger
{
    public function __construct(
        private SmsManager $sms,
        private MailManager $mail,
    ) {}

    public function smsEnabled(): bool
    {
        return $this->sms->configured();
    }

    public function emailEnabled(): bool
    {
        return $this->mail->configured();
    }

    /**
     * @param  array<string, mixed>  $meta
     */
    public function sms(string $to, string $body, array $meta = [], ?IntegrationConnection $connection = null): MessageLog
    {
        $to = trim($to);
        $log = new MessageLog([
            'channel' => 'sms',
            'to_address' => $to,
            'body' => $body,
            'status' => 'queued',
            'meta' => $meta ?: null,
        ]);

        if ($to === '') {
            return $this->fail($log, 'Missing recipient number.');
        }

        $result = $this->sms->send($to, $body, $connection);
        $log->provider = $result['provider'] ?? null;

        return $result['ok']
            ? $this->done($log)
            : $this->fail($log, $result['error'] ?? ('Gateway returned HTTP '.($result['status'] ?? '?')));
    }

    /**
     * @param  array<string, mixed>  $meta
     */
    public function email(string $to, string $subject, string $body, array $meta = [], ?IntegrationConnection $connection = null): MessageLog
    {
        $to = trim($to);
        $log = new MessageLog([
            'channel' => 'email',
            'provider' => 'smtp',
            'to_address' => $to,
            'subject' => $subject,
            'body' => $body,
            'status' => 'queued',
            'meta' => $meta ?: null,
        ]);

        if ($to === '') {
            return $this->fail($log, 'Missing recipient email.');
        }

        $result = $this->mail->send($to, $subject, $body, $connection);

        return $result['ok']
            ? $this->done($log)
            : $this->fail($log, $result['error'] ?? 'Unknown mail error.');
    }

    private function done(MessageLog $log): MessageLog
    {
        $log->status = 'sent';
        $log->save();

        return $log;
    }

    private function fail(MessageLog $log, string $error): MessageLog
    {
        $log->status = 'failed';
        $log->error = mb_substr($error, 0, 1000);
        $log->save();

        return $log;
    }
}
