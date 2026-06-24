<?php

namespace App\Livewire\Settings;

use App\Enums\InventoryMode;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Models\Company;
use App\Models\Courier;
use App\Models\Customer;
use App\Models\Exchange;
use App\Models\MarketingCampaign;
use App\Models\MarketingContact;
use App\Models\Order;
use App\Models\Payable;
use App\Models\Receivable;
use App\Models\ReturnRequest;
use App\Models\Shipment;
use App\Models\Transaction;
use App\Models\Warehouse;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Livewire\Component;
use Livewire\WithFileUploads;

class General extends Component
{
    use WithFileUploads;

    public Company $company;

    // Company information
    public string $name = '';

    public ?string $email = null;

    public ?string $phone = null;

    public ?string $website = null;

    public ?string $address = null;

    // Branding
    public ?string $primary_color = '#2563eb';

    public ?string $secondary_color = '#1f2937';

    public $logo = null;

    // Business settings
    public string $currency = 'BDT';

    public string $inventory_mode = 'clothing';

    public string $date_format = 'MMM DD, YYYY';

    public string $time_zone = 'Asia/Dhaka';

    public string $fiscal_year_start = 'July';

    public string $language = 'English';

    // Default settings
    public ?int $default_warehouse_id = null;

    public string $default_payment_method = 'cod';

    public ?int $default_courier = null;

    public string $default_order_status = 'pending';

    // System preference toggles
    public bool $low_stock_alerts = true;

    public bool $auto_order_status = true;

    public bool $email_notifications = true;

    public bool $whatsapp_notifications = false;

    public bool $two_factor = false;

    public function mount(): void
    {
        $this->authorize('settings.manage');
        $this->company = auth()->user()->company;
        $this->fill($this->company->only(['name', 'email', 'phone', 'website', 'address', 'primary_color', 'secondary_color', 'currency']));
        $this->inventory_mode = $this->company->inventoryMode()->value;

        foreach (['date_format', 'time_zone', 'fiscal_year_start', 'language', 'default_warehouse_id', 'default_payment_method', 'default_courier', 'default_order_status', 'low_stock_alerts', 'auto_order_status', 'email_notifications', 'whatsapp_notifications', 'two_factor'] as $key) {
            $this->{$key} = $this->company->setting($key);
        }
    }

    public function saveCompany(): void
    {
        $this->authorize('settings.manage');
        $data = $this->validate([
            'name' => 'required|string|max:255',
            'email' => 'nullable|email|max:255',
            'phone' => 'nullable|string|max:40',
            'website' => 'nullable|string|max:255',
            'address' => 'nullable|string|max:500',
        ]);
        $this->company->update($data);
        session()->flash('saved', 'Company information updated.');
    }

    public function saveBranding(): void
    {
        $this->authorize('settings.manage');
        $this->validate([
            'primary_color' => 'nullable|string|max:16',
            'secondary_color' => 'nullable|string|max:16',
            'logo' => 'nullable|image|max:2048',
        ]);

        $data = ['primary_color' => $this->primary_color, 'secondary_color' => $this->secondary_color];
        if ($this->logo) {
            if ($this->company->logo_path) {
                Storage::disk('public')->delete($this->company->logo_path);
            }
            $data['logo_path'] = $this->logo->store('logos', 'public');
        }
        $this->company->update($data);
        $this->logo = null;
        session()->flash('saved', 'Branding saved.');
    }

    public function saveBusiness(): void
    {
        $this->authorize('settings.manage');
        $this->validate(['inventory_mode' => 'required|in:general,clothing']);
        $this->company->update(['currency' => $this->currency, 'inventory_mode' => $this->inventory_mode]);
        $this->company->putSettings([
            'date_format' => $this->date_format,
            'time_zone' => $this->time_zone,
            'fiscal_year_start' => $this->fiscal_year_start,
            'language' => $this->language,
        ]);
        session()->flash('saved', 'Business settings saved.');
    }

    public function saveDefaults(): void
    {
        $this->authorize('settings.manage');
        $this->company->putSettings([
            'default_warehouse_id' => $this->default_warehouse_id ?: null,
            'default_payment_method' => $this->default_payment_method,
            'default_courier' => $this->default_courier ?: null,
            'default_order_status' => $this->default_order_status,
        ]);
        session()->flash('saved', 'Default settings saved.');
    }

    public function savePreferences(): void
    {
        $this->authorize('settings.manage');
        $this->company->putSettings([
            'low_stock_alerts' => $this->low_stock_alerts,
            'auto_order_status' => $this->auto_order_status,
            'email_notifications' => $this->email_notifications,
            'whatsapp_notifications' => $this->whatsapp_notifications,
            'two_factor' => $this->two_factor,
        ]);
        session()->flash('saved', 'System preferences saved.');
    }

    public function clearCache(): void
    {
        $this->authorize('settings.manage');
        Artisan::call('cache:clear');
        Artisan::call('view:clear');
        session()->flash('saved', 'Application cache cleared.');
    }

    public function exportData()
    {
        $this->authorize('settings.manage');
        $orders = Order::with('customer')->latest()->limit(1000)->get();

        return response()->streamDownload(function () use ($orders) {
            $h = fopen('php://output', 'w');
            fputcsv($h, ['Order #', 'Customer', 'Status', 'Total', 'Date']);
            foreach ($orders as $o) {
                fputcsv($h, [$o->order_number, $o->customer?->name ?? $o->shipping_name, $o->status->value, $o->total, $o->created_at->format('Y-m-d')]);
            }
            fclose($h);
        }, 'dtex-export-'.now()->format('Ymd').'.csv');
    }

    public function resetSystemData(): void
    {
        $this->authorize('settings.manage');
        // Clears transactional records for the current company; catalogue, customers and settings are kept.
        foreach ([Order::class, Transaction::class, Shipment::class, ReturnRequest::class, Exchange::class, MarketingCampaign::class] as $model) {
            $model::query()->delete();
        }
        session()->flash('saved', 'Transactional data has been reset.');
    }

    public function deleteAllData(): void
    {
        $this->authorize('settings.manage');
        $this->resetSystemData();
        foreach ([Customer::class, MarketingContact::class, Receivable::class, Payable::class] as $model) {
            $model::query()->delete();
        }
        session()->flash('saved', 'All transactional & contact data has been deleted.');
    }

    public function systemInfo(): array
    {
        try {
            $dbVersion = DB::selectOne('select version() v')->v ?? 'MySQL';
        } catch (\Throwable $e) {
            $dbVersion = 'MySQL';
        }
        $total = @disk_total_space(base_path()) ?: 0;
        $free = @disk_free_space(base_path()) ?: 0;
        $used = $total - $free;

        return [
            'version' => config('app.version', 'v2.5.1'),
            'environment' => ucfirst(app()->environment()),
            'database' => 'MySQL '.preg_replace('/[^0-9.].*/', '', $dbVersion),
            'server' => gethostname() ?: 'dtex-server-01',
            'last_backup' => $this->lastBackup(),
            'storage_used' => $total > 0 ? round($used / 1.073741824e9, 1).' GB / '.round($total / 1.073741824e9, 0).' GB' : 'n/a',
            'storage_pct' => $total > 0 ? round($used / $total * 100, 1) : 0,
        ];
    }

    private function lastBackup(): string
    {
        $files = glob(storage_path('app/backups/*'));
        if (! $files) {
            return 'No backups yet';
        }
        $latest = collect($files)->sortByDesc(fn ($f) => filemtime($f))->first();

        return Carbon::createFromTimestamp(filemtime($latest))->format('M j, Y h:i A');
    }

    public function render()
    {
        return view('livewire.settings.general', [
            'warehouses' => Warehouse::orderBy('name')->get(['id', 'name']),
            'couriers' => Courier::orderBy('name')->get(['id', 'name']),
            'payMethods' => PaymentMethod::options(),
            'orderStatuses' => collect(OrderStatus::cases())->mapWithKeys(fn ($s) => [$s->value => $s->label()])->all(),
            'inventoryModes' => InventoryMode::options(),
            'info' => $this->systemInfo(),
        ])->layout('components.layouts.app', ['title' => 'Settings']);
    }
}
