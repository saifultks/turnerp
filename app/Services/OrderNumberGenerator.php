<?php

namespace App\Services;

use App\Models\Order;

class OrderNumberGenerator
{
    /**
     * Generate the next per-company order number, e.g. "DT-000042".
     * The BelongsToCompany global scope keeps the count tenant-isolated.
     */
    public function next(string $prefix = 'DT'): string
    {
        $count = Order::query()->count();

        return sprintf('%s-%06d', $prefix, $count + 1);
    }
}
