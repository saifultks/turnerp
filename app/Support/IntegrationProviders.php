<?php

namespace App\Support;

/**
 * Registry of integration providers grouped by category. Each provider declares
 * the credential fields it needs, so the UI renders the right form and "any
 * courier / any website" can be connected — including a generic "Custom" option.
 *
 * Field def: key => ['label' => ..., 'type' => 'text'|'password', 'required' => bool, 'hint' => ?string]
 */
class IntegrationProviders
{
    public static function all(): array
    {
        return [
            'courier' => [
                'steadfast' => self::p('Steadfast', [
                    'base_url' => self::f('Base URL', default: 'https://portal.packzy.com/api/v1'),
                    'api_key' => self::f('API Key', required: true),
                    'secret_key' => self::f('Secret Key', 'password', required: true),
                ]),
                'pathao' => self::p('Pathao', [
                    'base_url' => self::f('Base URL', default: 'https://api-hermes.pathao.com'),
                    'client_id' => self::f('Client ID', required: true),
                    'client_secret' => self::f('Client Secret', 'password', required: true),
                    'username' => self::f('Username (email)'),
                    'password' => self::f('Password', 'password'),
                    'store_id' => self::f('Store ID'),
                ]),
                'redx' => self::p('RedX', [
                    'base_url' => self::f('Base URL', default: 'https://openapi.redx.com.bd/v1.0.0-beta'),
                    'api_token' => self::f('API Access Token', 'password', required: true),
                ]),
                'paperfly' => self::p('Paperfly', [
                    'base_url' => self::f('Base URL'),
                    'merchant_key' => self::f('Merchant Key', required: true),
                    'password' => self::f('Password', 'password'),
                ]),
                'ecourier' => self::p('eCourier', [
                    'base_url' => self::f('Base URL', default: 'https://backoffice.ecourier.com.bd/api'),
                    'user_id' => self::f('User ID', required: true),
                    'api_key' => self::f('API Key', 'password', required: true),
                    'api_secret' => self::f('API Secret', 'password'),
                ]),
                'custom' => self::p('Custom Courier', [
                    'base_url' => self::f('API Base URL', required: true),
                    'api_key' => self::f('API Key', 'password'),
                    'secret_key' => self::f('Secret', 'password'),
                ]),
            ],
            'messaging' => [
                'smtp' => self::p('Email (SMTP)', [
                    'host' => self::f('SMTP Host', required: true, hint: 'e.g. smtp.gmail.com, smtp.mailgun.org'),
                    'port' => self::f('Port', required: true, default: '587', hint: '587 for TLS, 465 for SSL'),
                    'username' => self::f('Username', required: true),
                    'password' => self::f('Password', 'password', required: true),
                    'encryption' => self::f('Encryption', default: 'tls', hint: 'tls, ssl, or leave blank'),
                    'from_address' => self::f('From Address', required: true, hint: 'e.g. orders@yourshop.com'),
                    'from_name' => self::f('From Name', hint: 'Shown as the sender name'),
                ]),
                'smsnetbd' => self::p('SMS · sms.net.bd / BulkSMSBD', [
                    'base_url' => self::f('API URL', default: 'https://api.sms.net.bd/sendsms'),
                    'api_key' => self::f('API Key', 'password', required: true),
                    'sender_id' => self::f('Sender ID', hint: 'Approved masking / sender ID (optional)'),
                ]),
                'twilio' => self::p('SMS · Twilio', [
                    'account_sid' => self::f('Account SID', required: true),
                    'auth_token' => self::f('Auth Token', 'password', required: true),
                    'from' => self::f('From Number', required: true, hint: 'e.g. +15005550006'),
                ]),
                'custom' => self::p('SMS · Custom HTTP Gateway', [
                    'base_url' => self::f('API URL', required: true, hint: 'Your gateway send-SMS endpoint'),
                    'http_method' => self::f('HTTP Method', default: 'GET', hint: 'GET or POST'),
                    'body_format' => self::f('Body Format', default: 'query', hint: 'query (form) or json'),
                    'to_param' => self::f('Recipient param', default: 'to', hint: 'Param name for the phone number'),
                    'msg_param' => self::f('Message param', default: 'message', hint: 'Param name for the text'),
                    'api_key' => self::f('API Key / Token', 'password'),
                    'key_param' => self::f('API Key param', default: 'api_key'),
                    'sender_id' => self::f('Sender ID'),
                    'sender_param' => self::f('Sender ID param', default: 'sender_id'),
                ]),
            ],
            'website' => [
                'woocommerce' => self::p('WooCommerce', [
                    'base_url' => self::f('Store URL', required: true, hint: 'e.g. https://yourstore.com'),
                    'consumer_key' => self::f('Consumer Key', required: true),
                    'consumer_secret' => self::f('Consumer Secret', 'password', required: true),
                ]),
                'shopify' => self::p('Shopify', [
                    'base_url' => self::f('Store URL', required: true, hint: 'e.g. yourstore.myshopify.com'),
                    'access_token' => self::f('Admin API Access Token', 'password', required: true),
                    'api_key' => self::f('API Key'),
                ]),
                'laravel' => self::p('Laravel Website', [
                    'base_url' => self::f('Site URL', required: true),
                    'api_key' => self::f('API Key', 'password', required: true),
                ]),
                'custom' => self::p('Custom Website', [
                    'base_url' => self::f('API Base URL', required: true),
                    'api_key' => self::f('API Key', 'password'),
                ]),
            ],
        ];
    }

    public static function categories(): array
    {
        return ['courier' => 'Couriers', 'messaging' => 'Email & SMS', 'website' => 'Websites'];
    }

    public static function for(string $category): array
    {
        return self::all()[$category] ?? [];
    }

    public static function get(string $category, string $provider): ?array
    {
        return self::all()[$category][$provider] ?? null;
    }

    public static function fields(string $category, string $provider): array
    {
        return self::get($category, $provider)['fields'] ?? [];
    }

    public static function label(string $category, string $provider): string
    {
        return self::get($category, $provider)['label'] ?? ucfirst($provider);
    }

    private static function p(string $label, array $fields): array
    {
        return ['label' => $label, 'fields' => $fields];
    }

    private static function f(string $label, string $type = 'text', bool $required = false, ?string $default = null, ?string $hint = null): array
    {
        return ['label' => $label, 'type' => $type, 'required' => $required, 'default' => $default, 'hint' => $hint];
    }
}
