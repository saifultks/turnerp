<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\OrderSource;
use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use App\Services\OrderNumberGenerator;
use App\Support\Tenancy;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ApiController extends Controller
{
    public function ping(): JsonResponse
    {
        return response()->json([
            'ok' => true,
            'company' => Company::find(Tenancy::id())?->name,
            'time' => now()->toIso8601String(),
        ]);
    }

    /** List active products with variants and stock (for website sync). */
    public function products(): JsonResponse
    {
        $products = Product::with('variants.stocks')->where('status', 'active')->get()
            ->map(fn (Product $p) => [
                'id' => $p->id,
                'name' => $p->name,
                'sku' => $p->sku,
                'selling_price' => (float) $p->selling_price,
                'variants' => $p->variants->map(fn ($v) => [
                    'sku' => $v->sku,
                    'color' => $v->color,
                    'size' => $v->size,
                    'price' => $v->effectivePrice(),
                    'stock' => $v->totalStock(),
                ]),
            ]);

        return response()->json(['data' => $products]);
    }

    /** Create an order pushed from a connected website. */
    public function storeOrder(Request $request, OrderNumberGenerator $numbers): JsonResponse
    {
        $data = $request->validate([
            'customer.name' => 'required|string|max:255',
            'customer.phone' => 'required|string|max:40',
            'customer.address' => 'nullable|string|max:255',
            'customer.city' => 'nullable|string|max:120',
            'items' => 'required|array|min:1',
            'items.*.name' => 'required|string|max:255',
            'items.*.quantity' => 'required|integer|min:1',
            'items.*.unit_price' => 'required|numeric|min:0',
            'items.*.sku' => 'nullable|string',
            'shipping_charge' => 'nullable|numeric|min:0',
            'source' => 'nullable|string',
        ]);

        $order = DB::transaction(function () use ($data, $request, $numbers) {
            $customer = Customer::firstOrCreate(
                ['phone' => $data['customer']['phone']],
                ['name' => $data['customer']['name'], 'address' => $data['customer']['address'] ?? null,
                    'city' => $data['customer']['city'] ?? null, 'source' => 'website']
            );

            $order = new Order;
            $order->order_number = $numbers->next();
            $order->customer_id = $customer->id;
            $order->status = OrderStatus::Pending;
            $order->source = OrderSource::tryFrom($request->input('source', '')) ?? OrderSource::Website;
            $order->shipping_name = $data['customer']['name'];
            $order->shipping_phone = $data['customer']['phone'];
            $order->shipping_address = $data['customer']['address'] ?? null;
            $order->shipping_city = $data['customer']['city'] ?? null;
            $order->shipping_charge = $data['shipping_charge'] ?? 0;
            $order->save();

            $subtotal = 0;
            foreach ($data['items'] as $item) {
                $line = $item['quantity'] * $item['unit_price'];
                $subtotal += $line;
                $order->items()->create([
                    'product_name' => $item['name'],
                    'sku' => $item['sku'] ?? null,
                    'quantity' => $item['quantity'],
                    'unit_price' => $item['unit_price'],
                    'line_total' => $line,
                ]);
            }

            $order->subtotal = $subtotal;
            $order->total = $subtotal + (float) ($data['shipping_charge'] ?? 0);
            $order->save();
            $order->statusHistories()->create(['to_status' => OrderStatus::Pending, 'note' => 'Created via API']);

            return $order;
        });

        return response()->json([
            'ok' => true,
            'order_number' => $order->order_number,
            'id' => $order->id,
        ], 201);
    }
}
