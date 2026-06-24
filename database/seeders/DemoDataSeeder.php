<?php

namespace Database\Seeders;

use App\Enums\ClientType;
use App\Enums\OrderSource;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\ShipmentStatus;
use App\Models\Account;
use App\Models\B2bClient;
use App\Models\BankAccount;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Company;
use App\Models\Courier;
use App\Models\Customer;
use App\Models\Exchange;
use App\Models\MarketingAutomation;
use App\Models\MarketingCampaign;
use App\Models\MarketingContact;
use App\Models\MarketingTemplate;
use App\Models\Order;
use App\Models\Payable;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Receivable;
use App\Models\ReturnRequest;
use App\Models\Shipment;
use App\Models\Transaction;
use App\Models\Warehouse;
use App\Services\OrderNumberGenerator;
use App\Services\StockManager;
use App\Support\Tenancy;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

class DemoDataSeeder extends Seeder
{
    public function run(): void
    {
        $company = Company::where('slug', 'dtex')->firstOrFail();

        Tenancy::for($company->id, function () {
            $numbers = app(OrderNumberGenerator::class);
            $stockManager = app(StockManager::class);
            $warehouse = Warehouse::default() ?? Warehouse::create(['name' => 'Main Warehouse', 'is_default' => true]);

            // --- Catalogue ---
            $shirts = Category::firstOrCreate(['name' => 'Shirts']);
            $trousers = Category::firstOrCreate(['name' => 'Trousers']);
            $jackets = Category::firstOrCreate(['name' => 'Jackets']);
            $dtex = Brand::firstOrCreate(['name' => 'DTEX']);
            $urban = Brand::firstOrCreate(['name' => 'Urban']);

            $catalogue = [
                ['Polo Shirt Black', $shirts, $dtex, 450, 750, ['S', 'M', 'L', 'XL'], 'Black'],
                ['Oxford Shirt Blue', $shirts, $dtex, 650, 1150, ['M', 'L', 'XL'], 'Blue'],
                ['Denim Jacket', $jackets, $urban, 1400, 2400, ['M', 'L', 'XL'], 'Indigo'],
                ['Cotton Trouser Khaki', $trousers, $urban, 700, 1300, ['S', 'M', 'L', 'XL'], 'Khaki'],
                ['Panjabi Premium', $shirts, $dtex, 900, 1800, ['M', 'L', 'XL', 'XXL'], 'White'],
            ];

            $variants = collect();
            foreach ($catalogue as [$name, $cat, $brand, $cost, $sell, $sizes, $color]) {
                $product = Product::firstOrCreate(
                    ['name' => $name],
                    ['category_id' => $cat->id, 'brand_id' => $brand->id, 'sku' => strtoupper(substr($name, 0, 3)).'-'.fake()->numerify('###'),
                        'cost_price' => $cost, 'selling_price' => $sell, 'low_stock_threshold' => 8, 'status' => 'active']
                );

                foreach ($sizes as $size) {
                    $variant = ProductVariant::firstOrCreate(
                        ['product_id' => $product->id, 'color' => $color, 'size' => $size],
                        ['sku' => $product->sku.'-'.$size]
                    );
                    // Stock in a varied amount — a few deliberately low to trigger alerts.
                    if ($variant->totalStock() === 0) {
                        $stockManager->stockIn($variant, $warehouse, fake()->randomElement([2, 4, 6, 15, 25, 40]), 'Opening stock');
                    }
                    $variants->push($variant);
                }
            }

            // --- B2B clients ---
            $clients = collect();
            for ($i = 0; $i < 6; $i++) {
                $clients->push(B2bClient::create([
                    'company_name' => fake()->company().' '.fake()->randomElement(['Ltd.', 'Trading', 'Fashion']),
                    'contact_person' => fake()->name(),
                    'phone' => '019'.fake()->numerify('########'),
                    'email' => fake()->companyEmail(),
                    'client_type' => fake()->randomElement(ClientType::cases()),
                ]));
            }

            $statuses = [
                OrderStatus::Pending, OrderStatus::Pending, OrderStatus::NoResponse,
                OrderStatus::FollowUp01, OrderStatus::FollowUp02, OrderStatus::Hold,
                OrderStatus::ReadyToShip, OrderStatus::Shipped,
                OrderStatus::Delivered, OrderStatus::Delivered, OrderStatus::Delivered,
                OrderStatus::Return, OrderStatus::Exchange,
            ];

            // --- Orders (retail + B2B) ---
            for ($i = 0; $i < 50; $i++) {
                $isB2b = $i >= 40; // last 10 are B2B
                $client = $isB2b ? $clients->random() : null;

                $customer = $isB2b ? null : Customer::firstOrCreate(
                    ['phone' => '018'.fake()->numerify('########')],
                    ['name' => fake()->name(), 'city' => fake()->randomElement(['Dhaka', 'Chittagong', 'Sylhet', 'Khulna']),
                        'source' => fake()->randomElement(OrderSource::cases())->value]
                );

                $status = $isB2b
                    ? fake()->randomElement(OrderStatus::b2bStatuses())
                    : fake()->randomElement($statuses);

                $order = new Order;
                $order->order_number = $numbers->next();
                $order->customer_id = $customer?->id;
                $order->b2b_client_id = $client?->id;
                $order->source = $isB2b ? OrderSource::B2BPortal : fake()->randomElement(OrderSource::cases());
                $order->status = $status;
                $order->shipping_name = $customer?->name ?? $client->company_name;
                $order->shipping_phone = $customer?->phone ?? $client->phone;
                $order->shipping_city = fake()->city();
                $order->shipping_charge = 60;

                // B2B clients vary their recency to drive reorder analytics.
                $order->created_at = $isB2b
                    ? fake()->randomElement([Carbon::now()->subDays(fake()->numberBetween(35, 120)), Carbon::now()->subDays(fake()->numberBetween(1, 20))])
                    : fake()->dateTimeBetween('-25 days', 'now');
                if (! $isB2b && $i < 6) {
                    $order->created_at = Carbon::now()->subHours(fake()->numberBetween(0, 8));
                }

                $order->save();

                // 1–3 catalogue items
                $subtotal = 0;
                foreach ($variants->random(fake()->numberBetween(1, 3)) as $variant) {
                    $variant->loadMissing('product');
                    $qty = fake()->numberBetween(1, $isB2b ? 10 : 3);
                    $price = $variant->effectivePrice();
                    $line = $price * $qty;
                    $subtotal += $line;
                    $order->items()->create([
                        'product_variant_id' => $variant->id,
                        'product_name' => $variant->product->name,
                        'sku' => $variant->sku,
                        'color' => $variant->color,
                        'size' => $variant->size,
                        'quantity' => $qty,
                        'unit_price' => $price,
                        'cost_price' => $variant->product->cost_price,
                        'line_total' => $line,
                    ]);
                }

                $order->subtotal = $subtotal;
                $order->total = $subtotal + 60;

                if ($status === OrderStatus::Delivered) {
                    $order->final_collected_amount = $order->total;
                    $order->payment_method = fake()->randomElement(PaymentMethod::cases());
                    $order->delivery_charge = 60;
                    $order->courier_name = fake()->randomElement(['Steadfast', 'Pathao', 'RedX', 'Paperfly']);
                    $order->delivery_date = $i % 4 === 0 ? Carbon::today() : Carbon::now()->startOfMonth()->addDays(fake()->numberBetween(0, 12));
                }

                if (in_array($status, [OrderStatus::FollowUp01, OrderStatus::FollowUp02, OrderStatus::NoResponse], true)) {
                    $order->next_follow_up_at = fake()->randomElement([Carbon::today()->addHours(fake()->numberBetween(1, 6)), Carbon::yesterday()]);
                }

                // B2B follow-up dispositions: feed today's / upcoming / no-response / not-interested queues.
                if ($isB2b) {
                    $disp = fake()->randomElement(['today', 'upcoming', 'no_response', 'not_interested', 'none']);
                    match ($disp) {
                        'today' => $order->next_follow_up_at = Carbon::today()->addHours(fake()->numberBetween(1, 8)),
                        'upcoming' => $order->next_follow_up_at = Carbon::today()->addDays(fake()->numberBetween(1, 7)),
                        'no_response' => $order->followup_state = 'no_response',
                        'not_interested' => $order->followup_state = 'not_interested',
                        default => null,
                    };
                }

                $order->save();
                $order->statusHistories()->create(['to_status' => $status, 'note' => 'Demo seed']);
            }

            $this->seedPhase3($variants);
        });
    }

    private function seedPhase3($variants): void
    {
        $couriers = Courier::all();
        if ($couriers->isEmpty()) {
            return;
        }

        // Shipments for shipped / delivered orders.
        $shipOrders = Order::whereIn('status', [OrderStatus::Shipped->value, OrderStatus::Delivered->value])->get();
        foreach ($shipOrders as $order) {
            if ($order->shipments()->exists()) {
                continue;
            }
            $courier = $couriers->random();
            $delivered = $order->status === OrderStatus::Delivered;
            Shipment::create([
                'order_id' => $order->id,
                'courier_id' => $courier->id,
                'tracking_number' => 'TRK'.fake()->numerify('#########'),
                'status' => $delivered ? ShipmentStatus::Delivered : ShipmentStatus::InTransit,
                'cod_amount' => $order->total,
                'collected_amount' => $delivered ? $order->total : 0,
                'courier_charge' => $courier->default_charge,
                'shipped_at' => now()->subDays(fake()->numberBetween(1, 10)),
                'delivered_at' => $delivered ? now()->subDays(fake()->numberBetween(0, 5)) : null,
            ]);
        }

        // A handful of returns + exchanges on delivered orders.
        $delivered = Order::status(OrderStatus::Delivered)->inRandomOrder()->limit(6)->get();
        foreach ($delivered->take(4) as $order) {
            ReturnRequest::create([
                'order_id' => $order->id,
                'product_variant_id' => $variants->random()->id,
                'quantity' => 1,
                'reason' => fake()->randomElement(['Size issue', 'Defective', 'Changed mind', 'Wrong item']),
                'product_condition' => fake()->randomElement(['Unused', 'Slightly used']),
                'refund_amount' => fake()->numberBetween(500, 1500),
                'restock' => true,
                'status' => fake()->randomElement(['requested', 'completed']),
            ]);
        }
        foreach ($delivered->skip(4) as $order) {
            Exchange::create([
                'order_id' => $order->id,
                'old_variant_id' => $variants->random()->id,
                'new_variant_id' => $variants->random()->id,
                'quantity' => 1,
                'adjustment_amount' => fake()->numberBetween(0, 300),
                'status' => 'requested',
            ]);
        }

        $this->seedFinance();
        $this->seedMarketing();
    }

    public function seedMarketing(): void
    {
        // Contacts — pull from customers (B2C) and B2B clients, plus a few imported.
        foreach (Customer::get(['name', 'phone', 'email']) as $c) {
            MarketingContact::firstOrCreate(
                ['phone' => $c->phone],
                ['name' => $c->name, 'email' => $c->email, 'type' => 'b2c', 'source' => 'customers', 'subscribed' => fake()->boolean(92)]
            );
        }
        foreach (B2bClient::get(['company_name', 'phone', 'email']) as $c) {
            MarketingContact::firstOrCreate(
                ['phone' => $c->phone],
                ['name' => $c->company_name, 'email' => $c->email, 'type' => 'b2b', 'source' => 'b2b_clients', 'subscribed' => fake()->boolean(95)]
            );
        }
        foreach (range(1, 30) as $i) {
            MarketingContact::create([
                'name' => fake()->name(), 'phone' => '017'.fake()->numerify('########'),
                'email' => fake()->safeEmail(), 'type' => fake()->randomElement(['b2c', 'b2c', 'b2b']),
                'source' => 'imported', 'subscribed' => fake()->boolean(88),
            ]);
        }

        // Campaigns across channels/statuses with realistic metrics.
        $channels = ['email', 'email', 'sms', 'whatsapp', 'push', 'other'];
        $names = ['Summer Collection Promo', 'Wholesale Discount Offer', 'Flash Sale Alert', 'Order Confirmation Follow-up',
            'New Product Launch', 'Eid Special Campaign', 'Win-Back Inactive', 'Loyalty Rewards', 'Weekend Mega Sale', 'Restock Notification'];
        foreach ($names as $idx => $name) {
            $isB2b = fake()->boolean(30);
            $status = fake()->randomElement(['sent', 'sent', 'sent', 'scheduled', 'draft']);
            $recipients = fake()->numberBetween(2500, 15000);
            $delivered = (int) round($recipients * 0.97);
            $opened = (int) round($delivered * (mt_rand(28, 45) / 100));
            $clicked = (int) round($opened * (mt_rand(20, 35) / 100));
            $sentAt = now()->subDays(fake()->numberBetween(0, 6))->setTime(fake()->numberBetween(9, 18), fake()->randomElement([0, 15, 30, 45]));

            MarketingCampaign::create([
                'name' => $name,
                'channel' => $channels[$idx % count($channels)],
                'segment' => $isB2b ? 'b2b_clients' : 'all_customers',
                'audience_type' => $isB2b ? 'b2b' : 'b2c',
                'message' => fake()->sentence(8),
                'status' => $status,
                'recipients' => $recipients,
                'delivered' => $status === 'sent' ? $delivered : 0,
                'opened' => $status === 'sent' ? $opened : 0,
                'clicked' => $status === 'sent' ? $clicked : 0,
                'conversions' => $status === 'sent' ? (int) round($clicked * 0.22) : 0,
                'sent_at' => $status === 'sent' ? $sentAt : null,
                'scheduled_at' => $status === 'scheduled' ? now()->addDays(fake()->numberBetween(1, 5)) : null,
                'user_id' => 1,
            ]);
        }

        // Templates.
        foreach ([
            ['Welcome Email', 'email', 'Welcome to DTEX!', 'Hi {name}, thanks for joining us. Enjoy 10% off your first order.'],
            ['Order Shipped SMS', 'sms', null, 'Hi {name}, your order is on the way! Track: {link}'],
            ['Flash Sale WhatsApp', 'whatsapp', null, '🔥 Flash Sale! Up to 50% off for the next 24 hours. Shop now.'],
            ['Win-Back Email', 'email', 'We miss you, {name}!', 'Come back and get 15% off your next purchase.'],
        ] as [$tn, $tc, $ts, $tb]) {
            MarketingTemplate::create(['name' => $tn, 'channel' => $tc, 'subject' => $ts, 'body' => $tb]);
        }

        // Automations.
        foreach ([
            ['New Customer Welcome', 'new_customer', 'email', 'Send a welcome email to every new customer.', true],
            ['Abandoned Cart Reminder', 'abandoned_cart', 'sms', 'Remind customers about items left in cart.', true],
            ['Post-Purchase Thank You', 'post_purchase', 'whatsapp', 'Thank customers 1 day after delivery.', true],
            ['Win-Back Inactive 60d', 'win_back', 'email', 'Re-engage customers inactive for 60 days.', false],
        ] as [$an, $at, $ac, $ad, $aa]) {
            MarketingAutomation::create(['name' => $an, 'trigger' => $at, 'channel' => $ac, 'description' => $ad, 'is_active' => $aa]);
        }
    }

    public function seedFinance(): void
    {
        // Bank & cash accounts.
        $accounts = collect([
            ['name' => 'City Bank Current', 'type' => 'bank', 'account_number' => '1402-3398-001', 'branch' => 'Gulshan', 'current_balance' => 3245600],
            ['name' => 'BRAC Bank Savings', 'type' => 'bank', 'account_number' => '2201-7765-114', 'branch' => 'Dhanmondi', 'current_balance' => 1100000],
            ['name' => 'Cash in Hand', 'type' => 'cash', 'current_balance' => 525300],
            ['name' => 'bKash Merchant', 'type' => 'mobile', 'account_number' => '01700-000000', 'current_balance' => 318900],
        ])->map(function ($a) {
            $a['opening_balance'] = $a['current_balance'];

            return BankAccount::create($a);
        });

        // Chart of accounts.
        $coa = [
            ['1001', 'Cash & Bank', 'asset'], ['1002', 'Accounts Receivable', 'asset'], ['1003', 'Inventory', 'asset'],
            ['2001', 'Accounts Payable', 'liability'], ['2002', 'Loans', 'liability'],
            ['3001', 'Owner Equity', 'equity'],
            ['4001', 'Sales Account', 'income'], ['4002', 'Other Income', 'income'],
            ['5001', 'Purchase', 'expense'], ['5002', 'Rent Expense', 'expense'], ['5003', 'Salary Expense', 'expense'],
            ['5004', 'Courier Expense', 'expense'], ['5005', 'Marketing Expense', 'expense'], ['5006', 'Utility Expense', 'expense'],
        ];
        foreach ($coa as [$code, $name, $type]) {
            Account::create(['code' => $code, 'name' => $name, 'type' => $type]);
        }

        // Transactions across the last 30 days.
        $payMethods = ['bkash', 'nagad', 'bank_transfer', 'cash', 'card'];
        $incomeCats = ['Sales', 'Collection', 'Other Income'];
        $expenseCats = ['Purchase', 'Rent', 'Salary', 'Courier', 'Marketing', 'Utility', 'Packaging'];
        $seq = 1;
        for ($d = 29; $d >= 0; $d--) {
            $date = now()->subDays($d);
            foreach (range(1, fake()->numberBetween(1, 3)) as $i) {
                $isIncome = fake()->boolean(58);
                Transaction::create([
                    'txn_no' => 'TRX-'.$date->format('ymd').'-'.str_pad((string) $seq++, 3, '0', STR_PAD_LEFT),
                    'type' => $isIncome ? 'income' : 'expense',
                    'category' => $isIncome ? fake()->randomElement($incomeCats) : fake()->randomElement($expenseCats),
                    'account' => $accounts->random()->name,
                    'amount' => $isIncome ? fake()->numberBetween(8000, 95000) : fake()->numberBetween(2000, 45000),
                    'payee' => $isIncome ? fake()->company() : fake()->name(),
                    'payment_method' => fake()->randomElement($payMethods),
                    'status' => fake()->boolean(88) ? 'completed' : 'pending',
                    'description' => $isIncome ? 'Sales invoice payment' : 'Operating expense',
                    'transaction_date' => $date,
                    'user_id' => 1,
                ]);
            }
        }
        // A couple of transfers.
        Transaction::create([
            'txn_no' => 'TRX-'.now()->format('ymd').'-900', 'type' => 'transfer', 'category' => 'Internal Transfer',
            'account' => $accounts[2]->name, 'to_account' => $accounts[0]->name, 'amount' => 100000,
            'payment_method' => 'bank_transfer', 'status' => 'completed', 'description' => 'Cash deposit to bank',
            'transaction_date' => now()->subDays(3), 'user_id' => 1,
        ]);

        // Receivables with varied aging.
        foreach (range(1, 14) as $i) {
            $amount = fake()->numberBetween(15000, 220000);
            $paid = fake()->boolean(30) ? fake()->numberBetween(0, $amount) : 0;
            $due = now()->subDays(fake()->numberBetween(-20, 110));
            Receivable::create([
                'party' => fake()->company(),
                'reference' => 'INV-'.fake()->numberBetween(12000, 12999),
                'amount' => $amount, 'paid_amount' => $paid,
                'invoice_date' => (clone $due)->subDays(30), 'due_date' => $due,
                'status' => $paid >= $amount ? 'paid' : ($paid > 0 ? 'partial' : 'pending'),
            ]);
        }

        // Payables.
        foreach (range(1, 9) as $i) {
            $amount = fake()->numberBetween(20000, 180000);
            $paid = fake()->boolean(35) ? fake()->numberBetween(0, $amount) : 0;
            $due = now()->subDays(fake()->numberBetween(-15, 95));
            Payable::create([
                'party' => fake()->company().' Suppliers',
                'reference' => 'PO-'.fake()->numberBetween(5000, 5999),
                'amount' => $amount, 'paid_amount' => $paid,
                'invoice_date' => (clone $due)->subDays(30), 'due_date' => $due,
                'status' => $paid >= $amount ? 'paid' : ($paid > 0 ? 'partial' : 'pending'),
            ]);
        }
    }
}
