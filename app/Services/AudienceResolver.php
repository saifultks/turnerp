<?php

namespace App\Services;

use App\Enums\MarketingSegment;
use App\Models\B2bClient;
use App\Models\Customer;
use App\Models\MarketingContact;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Resolves a marketing segment into a list of recipients
 * ([name, phone, email]) drawn from customers, B2B clients or imported contacts.
 */
class AudienceResolver
{
    public function resolve(MarketingSegment $segment): Collection
    {
        $now = Carbon::now();

        return match ($segment) {
            MarketingSegment::AllCustomers => $this->mapCustomers(Customer::query()),
            MarketingSegment::NewCustomers => $this->mapCustomers(Customer::where('created_at', '>=', $now->copy()->startOfMonth())),
            MarketingSegment::ReturningCustomers => $this->mapCustomers(Customer::has('orders', '>=', 2)),
            MarketingSegment::InactiveCustomers => $this->mapCustomers(
                Customer::whereHas('orders', fn ($q) => $q->whereBetween('created_at', [$now->copy()->subDays(90), $now->copy()->subDays(30)]))
                    ->whereDoesntHave('orders', fn ($q) => $q->where('created_at', '>=', $now->copy()->subDays(30)))
            ),
            MarketingSegment::LostCustomers => $this->mapCustomers(
                Customer::whereHas('orders')->whereDoesntHave('orders', fn ($q) => $q->where('created_at', '>=', $now->copy()->subDays(90)))
            ),
            MarketingSegment::B2bClients => $this->mapB2b(B2bClient::query()),
            MarketingSegment::ReorderClients => $this->mapB2b(
                B2bClient::whereHas('orders')->whereDoesntHave('orders', fn ($q) => $q->where('created_at', '>=', $now->copy()->subDays(30)))
            ),
            MarketingSegment::Contacts => MarketingContact::query()->get()
                ->map(fn ($c) => ['name' => $c->name, 'phone' => $c->phone, 'email' => $c->email]),
        };
    }

    public function count(MarketingSegment $segment): int
    {
        return $this->resolve($segment)->count();
    }

    private function mapCustomers($query): Collection
    {
        return $query->get()->map(fn (Customer $c) => ['name' => $c->name, 'phone' => $c->phone, 'email' => $c->email]);
    }

    private function mapB2b($query): Collection
    {
        return $query->get()->map(fn (B2bClient $c) => ['name' => $c->company_name, 'phone' => $c->phone, 'email' => $c->email]);
    }
}
