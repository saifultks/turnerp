<?php

namespace App\Services\Courier;

use App\Models\IntegrationConnection;
use App\Models\Shipment;
use Illuminate\Support\Facades\Http;

/**
 * Steadfast Courier API (portal.packzy.com). Posts an order and returns the
 * consignment tracking code. Requires Api-Key / Secret-Key from the merchant
 * panel — configured via the integration's credentials.
 */
class SteadfastDriver implements CourierGateway
{
    public function dispatch(Shipment $shipment, IntegrationConnection $connection): array
    {
        $base = rtrim((string) $connection->cred('base_url', 'https://portal.packzy.com/api/v1'), '/');
        $order = $shipment->order;

        $response = Http::timeout(20)
            ->withHeaders([
                'Api-Key' => (string) $connection->cred('api_key'),
                'Secret-Key' => (string) $connection->cred('secret_key'),
                'Content-Type' => 'application/json',
            ])
            ->post($base.'/create_order', [
                'invoice' => $order->order_number,
                'recipient_name' => $order->shipping_name,
                'recipient_phone' => preg_replace('/[^0-9]/', '', (string) $order->shipping_phone),
                'recipient_address' => $order->shipping_address ?: $order->shipping_city ?: 'N/A',
                'cod_amount' => (float) $shipment->cod_amount,
                'note' => $shipment->notes,
            ])
            ->throw();

        $data = $response->json();

        return [
            'tracking_number' => data_get($data, 'consignment.tracking_code'),
            'reference' => data_get($data, 'consignment.consignment_id'),
        ];
    }
}
