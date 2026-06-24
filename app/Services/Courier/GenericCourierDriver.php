<?php

namespace App\Services\Courier;

use App\Models\IntegrationConnection;
use App\Models\Shipment;
use Illuminate\Support\Str;

/** Fallback driver: assigns a local tracking number (no external API). */
class GenericCourierDriver implements CourierGateway
{
    public function dispatch(Shipment $shipment, IntegrationConnection $connection): array
    {
        return [
            'tracking_number' => 'TRK'.strtoupper(Str::random(10)),
            'reference' => null,
        ];
    }
}
