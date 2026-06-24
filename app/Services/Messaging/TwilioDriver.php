<?php

namespace App\Services\Messaging;

use App\Models\IntegrationConnection;
use Illuminate\Support\Facades\Http;

class TwilioDriver implements SmsGateway
{
    public function send(string $to, string $message, IntegrationConnection $c): array
    {
        $sid = (string) $c->cred('account_sid');
        $token = (string) $c->cred('auth_token');
        $from = (string) $c->cred('from');

        if (! $sid || ! $token || ! $from) {
            return ['ok' => false, 'error' => 'Twilio credentials are incomplete.'];
        }

        try {
            $response = Http::timeout(20)
                ->asForm()
                ->withBasicAuth($sid, $token)
                ->post("https://api.twilio.com/2010-04-01/Accounts/{$sid}/Messages.json", [
                    'From' => $from,
                    'To' => $to,
                    'Body' => $message,
                ]);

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
