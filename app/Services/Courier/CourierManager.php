<?php

namespace App\Services\Courier;

use App\Models\Courier;
use App\Models\IntegrationConnection;
use App\Models\Shipment;

/**
 * Resolves the right courier driver for a shipment's courier (based on its
 * connected integration) and dispatches. Falls back to a local tracking number
 * when no integration is connected or the API call fails.
 */
class CourierManager
{
    public function integrationFor(Courier $courier): ?IntegrationConnection
    {
        return IntegrationConnection::query()
            ->where('category', 'courier')
            ->where('courier_id', $courier->id)
            ->where('is_active', true)
            ->where('status', 'connected')
            ->first();
    }

    public function driver(string $provider): CourierGateway
    {
        return match ($provider) {
            'steadfast' => new SteadfastDriver,
            default => new GenericCourierDriver, // pathao/redx/etc. extend here
        };
    }

    /**
     * Dispatch a shipment to its courier API if connected.
     * Returns the dispatch result, or null when there is no integration.
     */
    public function dispatch(Shipment $shipment): ?array
    {
        $courier = $shipment->courier;
        if (! $courier) {
            return null;
        }

        $connection = $this->integrationFor($courier);
        if (! $connection) {
            return null;
        }

        try {
            return $this->driver($connection->platform)->dispatch($shipment, $connection);
        } catch (\Throwable $e) {
            report($e);

            return array_merge(
                (new GenericCourierDriver)->dispatch($shipment, $connection),
                ['error' => $e->getMessage()],
            );
        }
    }
}
