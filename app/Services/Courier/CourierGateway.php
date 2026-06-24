<?php

namespace App\Services\Courier;

use App\Models\IntegrationConnection;
use App\Models\Shipment;

interface CourierGateway
{
    /**
     * Push a shipment to the courier and return
     * ['tracking_number' => string, 'reference' => ?string].
     */
    public function dispatch(Shipment $shipment, IntegrationConnection $connection): array;
}
