<?php

namespace App\Services\Messaging;

use App\Models\IntegrationConnection;
use Illuminate\Support\Facades\Http;

/**
 * Works with almost any HTTP-based bulk-SMS gateway (sms.net.bd / BulkSMSBD and
 * most Bangladeshi providers, plus "Custom") by mapping the recipient, message,
 * API key and sender ID onto configurable parameter names.
 */
class GenericHttpSmsDriver implements SmsGateway
{
    public function send(string $to, string $message, IntegrationConnection $c): array
    {
        $url = (string) ($c->cred('base_url') ?: $c->base_url);
        if (! $url) {
            return ['ok' => false, 'error' => 'No API URL configured.'];
        }

        $method = strtoupper((string) ($c->cred('http_method', 'GET')));
        $format = strtolower((string) ($c->cred('body_format', 'query')));

        $params = [
            (string) ($c->cred('to_param', 'to')) => $to,
            (string) ($c->cred('msg_param', 'message')) => $message,
        ];
        if ($key = $c->cred('api_key')) {
            $params[(string) $c->cred('key_param', 'api_key')] = $key;
        }
        if ($sender = $c->cred('sender_id')) {
            $params[(string) $c->cred('sender_param', 'sender_id')] = $sender;
        }

        try {
            $request = Http::timeout(20);
            $response = match (true) {
                $method === 'POST' && $format === 'json' => $request->asJson()->post($url, $params),
                $method === 'POST' => $request->asForm()->post($url, $params),
                default => $request->get($url, $params),
            };

            return [
                'ok' => $response->successful(),
                'status' => $response->status(),
                'response' => mb_substr($response->body(), 0, 1000),
            ];
        } catch (\Throwable $e) {
            return ['ok' => false, 'error' => $e->getMessage()];
        }
    }
}
