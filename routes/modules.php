<?php

use App\Livewire\B2b\Dashboard;
use App\Livewire\B2b\Followups;
use App\Livewire\B2b\Index as B2bIndex;
use App\Livewire\Courier\Cod;
use App\Livewire\Courier\Couriers;
use App\Livewire\Courier\Performance;
use App\Livewire\Courier\Pickups;
use App\Livewire\Courier\Shipments;
use App\Livewire\Customers\Detail as CustomerDetail;
use App\Livewire\Customers\Index as CustomersIndex;
use App\Livewire\Finance\BankAccounts;
use App\Livewire\Finance\ChartOfAccounts;
use App\Livewire\Finance\Expenses;
use App\Livewire\Finance\Income;
use App\Livewire\Finance\Overview;
use App\Livewire\Finance\Payables;
use App\Livewire\Finance\Payroll;
use App\Livewire\Finance\Receivables;
use App\Livewire\Finance\Transactions;
use App\Livewire\FollowUps\Center as FollowUpCenter;
use App\Livewire\Inventory\Adjustment as StockAdjustment;
use App\Livewire\Inventory\History as InventoryHistory;
use App\Livewire\Inventory\Index as StockList;
use App\Livewire\Inventory\Overview as InventoryOverview;
use App\Livewire\Inventory\StockTaking;
use App\Livewire\Inventory\Transfer as StockTransfer;
use App\Livewire\Inventory\Warehouses as WarehousesPage;
use App\Livewire\Marketing\Analytics;
use App\Livewire\Marketing\Automations;
use App\Livewire\Marketing\Campaigns;
use App\Livewire\Marketing\Contacts;
use App\Livewire\Marketing\Segments;
use App\Livewire\Marketing\Templates;
use App\Livewire\Orders\Index as OrdersIndex;
use App\Livewire\Orders\OrderForm;
use App\Livewire\Platform\Payments;
use App\Livewire\Platform\Plans;
use App\Livewire\Platform\Tenants;
use App\Livewire\Products\Barcodes;
use App\Livewire\Products\Brands;
use App\Livewire\Products\Categories;
use App\Livewire\Products\Index as ProductsIndex;
use App\Livewire\Products\ProductForm;
use App\Livewire\Products\Units;
use App\Livewire\Reports\Courier;
use App\Livewire\Reports\Custom;
use App\Livewire\Reports\Customers;
use App\Livewire\Reports\Inventory;
use App\Livewire\Reports\ProfitLoss;
use App\Livewire\Reports\Returns;
use App\Livewire\Reports\Sales;
use App\Livewire\Purchases\Index as PurchasesIndex;
use App\Livewire\Purchases\Payments as PurchasePayments;
use App\Livewire\Purchases\Vendors as PurchaseVendors;
use App\Livewire\ReturnsExchange\Index;
use App\Livewire\ReturnsExchange\Reasons;
use App\Livewire\Settings\Backup;
use App\Livewire\Settings\CompanyForm;
use App\Livewire\Settings\EmailTemplates;
use App\Livewire\Settings\General;
use App\Livewire\Settings\Integrations;
use App\Livewire\Settings\Notifications;
use App\Livewire\Settings\PaymentMethods;
use App\Livewire\Settings\Profile;
use App\Livewire\Settings\SystemPreferences;
use App\Livewire\Settings\Users;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

/*
| Module routes for the ERP. Each module registers its Livewire pages here.
| Routes are added as modules are built out across the development phases.
*/

Route::middleware(['auth'])->group(function () {
    // Settings
    Route::get('/settings', General::class)
        ->middleware('permission:settings.manage')
        ->name('settings.general');
    Route::get('/settings/company', CompanyForm::class)
        ->middleware('permission:settings.manage')
        ->name('settings.company');
    Route::get('/settings/profile', Profile::class)
        ->name('settings.profile');
    Route::get('/settings/users', Users::class)
        ->middleware('permission:users.manage')
        ->name('settings.users');
    Route::get('/settings/payment-methods', PaymentMethods::class)
        ->middleware('permission:settings.manage')
        ->name('settings.payment-methods');
    Route::get('/settings/invoice', App\Livewire\Settings\InvoiceSettings::class)
        ->middleware('permission:settings.manage')
        ->name('settings.invoice');
    Route::get('/settings/login-page', App\Livewire\Settings\LoginPage::class)
        ->middleware('permission:settings.manage')
        ->name('settings.login');
    Route::get('/settings/notifications', Notifications::class)
        ->middleware('permission:settings.manage')
        ->name('settings.notifications');
    Route::get('/settings/email-templates', EmailTemplates::class)
        ->middleware('permission:settings.manage')
        ->name('settings.email-templates');
    Route::get('/settings/system-preferences', SystemPreferences::class)
        ->middleware('permission:settings.manage')
        ->name('settings.system-preferences');
    Route::get('/settings/integrations', Integrations::class)
        ->middleware('permission:settings.manage')
        ->name('settings.integrations');
    Route::get('/settings/messages', App\Livewire\Settings\MessageLogs::class)
        ->middleware('permission:settings.manage')
        ->name('settings.messages');
    Route::get('/settings/backup', Backup::class)
        ->middleware('permission:settings.manage')
        ->name('settings.backup');

    // Orders
    Route::get('/orders', OrdersIndex::class)->middleware('permission:orders.view')->name('orders.index');
    Route::get('/orders/create', OrderForm::class)->middleware('permission:orders.create')->name('orders.create');
    Route::get('/orders/{order}/edit', OrderForm::class)->middleware('permission:orders.update')->name('orders.edit');
    Route::get('/orders/{order}/invoice', function (\App\Models\Order $order) {
        abort_if($order->company_id !== auth()->user()->company_id, 403);
        $order->load(['items', 'customer', 'b2bClient']);
        $company = auth()->user()->company;
        $currency = $company->currency === 'BDT' ? '৳' : ($company->currency ?? '৳');
        return view('orders.invoice', compact('order', 'company', 'currency'));
    })->middleware('permission:orders.view')->name('orders.invoice');

    // POS — quick retail sales
    Route::get('/pos', App\Livewire\Pos\Index::class)->middleware('permission:orders.create')->name('pos.index');

    // Follow-up Center
    Route::get('/follow-ups', FollowUpCenter::class)
        ->middleware('permission:followups.view')
        ->name('follow-ups.index');

    // Products
    Route::get('/products', ProductsIndex::class)->middleware('permission:products.view')->name('products.index');
    Route::get('/products/create', ProductForm::class)->middleware('permission:products.manage')->name('products.create');
    Route::get('/products/categories', Categories::class)->middleware('permission:products.view')->name('products.categories');
    Route::get('/products/brands', Brands::class)->middleware('permission:products.view')->name('products.brands');
    Route::get('/products/units', Units::class)->middleware('permission:products.view')->name('products.units');
    Route::get('/products/barcodes', Barcodes::class)->middleware('permission:products.view')->name('products.barcodes');
    Route::get('/products/{product}/edit', ProductForm::class)->middleware('permission:products.manage')->name('products.edit');

    // Inventory
    Route::get('/inventory', InventoryOverview::class)->middleware('permission:inventory.view')->name('inventory.index');
    Route::get('/inventory/stock-list', StockList::class)->middleware('permission:inventory.view')->name('inventory.stock-list');
    Route::get('/inventory/adjustment', StockAdjustment::class)->middleware('permission:inventory.view')->name('inventory.adjustment');
    Route::get('/inventory/transfer', StockTransfer::class)->middleware('permission:inventory.view')->name('inventory.transfer');
    Route::get('/inventory/taking', StockTaking::class)->middleware('permission:inventory.manage')->name('inventory.taking');
    Route::get('/inventory/history', InventoryHistory::class)->middleware('permission:inventory.view')->name('inventory.history');
    Route::get('/inventory/warehouses', WarehousesPage::class)->middleware('permission:inventory.manage')->name('inventory.warehouses');

    // Purchases
    Route::get('/purchases', PurchasesIndex::class)->middleware('permission:inventory.view')->name('purchases.index');
    Route::get('/purchases/vendors', PurchaseVendors::class)->middleware('permission:inventory.view')->name('purchases.vendors');
    Route::get('/purchases/payments', PurchasePayments::class)->middleware('permission:inventory.view')->name('purchases.payments');

    // Customers
    Route::get('/customers', CustomersIndex::class)->middleware('permission:customers.view')->name('customers.index');
    Route::get('/customers/{customer}', CustomerDetail::class)->middleware('permission:customers.view')->name('customers.show');

    // B2B workspace (separate from retail; shares inventory)
    Route::get('/b2b', Dashboard::class)->middleware('permission:b2b.view')->name('b2b.index');
    Route::get('/b2b/sales', OrdersIndex::class)->middleware('permission:b2b.view')->name('b2b.orders');
    Route::get('/b2b/sales/create', OrderForm::class)->middleware('permission:b2b.manage')->name('b2b.orders.create');
    Route::get('/b2b/sales/{order}/edit', OrderForm::class)->middleware('permission:b2b.manage')->name('b2b.orders.edit');
    Route::get('/b2b/follow-ups', Followups::class)->middleware('permission:b2b.view')->name('b2b.followups');
    Route::get('/b2b/clients', B2bIndex::class)->middleware('permission:b2b.view')->name('b2b.clients');

    // Courier
    Route::get('/courier', Couriers::class)->middleware('permission:couriers.view')->name('courier.index');
    Route::get('/courier/tracking', Shipments::class)->middleware('permission:couriers.view')->name('courier.tracking');
    Route::get('/courier/pickups', Pickups::class)->middleware('permission:couriers.view')->name('courier.pickups');
    Route::get('/courier/performance', Performance::class)->middleware('permission:couriers.view')->name('courier.performance');
    Route::get('/courier/cod', Cod::class)->middleware('permission:couriers.view')->name('courier.cod');

    // Returns & Exchange
    Route::get('/returns', Index::class)->middleware('permission:returns.view')->name('returns.index');
    Route::get('/returns/reasons', Reasons::class)->middleware('permission:returns.view')->name('returns.reasons');

    // Finance
    Route::get('/finance', Overview::class)->middleware('permission:finance.view')->name('finance.index');
    Route::get('/finance/transactions', Transactions::class)->middleware('permission:finance.view')->name('finance.transactions');
    Route::get('/finance/income', Income::class)->middleware('permission:finance.view')->name('finance.income');
    Route::get('/finance/expenses', Expenses::class)->middleware('permission:finance.view')->name('finance.expenses');
    Route::get('/finance/payroll', Payroll::class)->middleware('permission:finance.view')->name('finance.payroll');
    Route::get('/finance/bank-accounts', BankAccounts::class)->middleware('permission:finance.view')->name('finance.bank-accounts');
    Route::get('/finance/receivables', Receivables::class)->middleware('permission:finance.view')->name('finance.receivables');
    Route::get('/finance/payables', Payables::class)->middleware('permission:finance.view')->name('finance.payables');
    Route::get('/finance/chart-of-accounts', ChartOfAccounts::class)->middleware('permission:finance.view')->name('finance.chart-of-accounts');

    // Marketing
    Route::get('/marketing', App\Livewire\Marketing\Overview::class)->middleware('permission:marketing.view')->name('marketing.index');
    Route::get('/marketing/campaigns', Campaigns::class)->middleware('permission:marketing.view')->name('marketing.campaigns');
    Route::get('/marketing/contacts', Contacts::class)->middleware('permission:marketing.view')->name('marketing.contacts');
    Route::get('/marketing/segments', Segments::class)->middleware('permission:marketing.view')->name('marketing.segments');
    Route::get('/marketing/templates', Templates::class)->middleware('permission:marketing.view')->name('marketing.templates');
    Route::get('/marketing/automations', Automations::class)->middleware('permission:marketing.view')->name('marketing.automations');
    Route::get('/marketing/analytics', Analytics::class)->middleware('permission:marketing.view')->name('marketing.analytics');

    // Reports
    Route::get('/reports', App\Livewire\Reports\Index::class)->middleware('permission:reports.view')->name('reports.index');
    Route::get('/reports/sales', Sales::class)->middleware('permission:reports.view')->name('reports.sales');
    Route::get('/reports/profit-loss', ProfitLoss::class)->middleware('permission:reports.view')->name('reports.profit-loss');
    Route::get('/reports/inventory', Inventory::class)->middleware('permission:reports.view')->name('reports.inventory');
    Route::get('/reports/courier', Courier::class)->middleware('permission:reports.view')->name('reports.courier');
    Route::get('/reports/customers', Customers::class)->middleware('permission:reports.view')->name('reports.customers');
    Route::get('/reports/returns', Returns::class)->middleware('permission:reports.view')->name('reports.returns');
    Route::get('/reports/custom', Custom::class)->middleware('permission:reports.view')->name('reports.custom');

    // Platform (landlord) — super admin above all tenants
    Route::middleware('platform')->prefix('platform')->group(function () {
        Route::get('/', App\Livewire\Platform\Dashboard::class)->name('platform.dashboard');
        Route::get('/tenants', Tenants::class)->name('platform.tenants');
        Route::get('/plans', Plans::class)->name('platform.plans');
        Route::get('/payments', Payments::class)->name('platform.payments');
        Route::get('/integrations', App\Livewire\Platform\Settings::class)->name('platform.integrations');
        Route::get('/branding', App\Livewire\Platform\Branding::class)->name('platform.branding');
        Route::get('/email', App\Livewire\Platform\Email::class)->name('platform.email');
    });

    // Exit impersonation — available to the impersonated (tenant) session
    Route::get('/stop-impersonating', function () {
        $id = session('impersonator_id');
        if ($id) {
            session()->forget('impersonator_id');
            Auth::loginUsingId($id);

            return redirect()->route('platform.tenants');
        }

        return redirect('/dashboard');
    })->name('impersonate.stop');
});
