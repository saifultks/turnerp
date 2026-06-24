<?php

use App\Http\Controllers\BillingController;
use App\Livewire\Billing\Index;
use App\Livewire\Dashboard;
use App\Livewire\Install\Wizard;
use Illuminate\Support\Facades\Route;

Route::get('/install', Wizard::class)->name('install');

Route::get('/', function () {
    return redirect()->route('dashboard');
});

Route::middleware(['auth'])->group(function () {
    Route::get('/dashboard', Dashboard::class)->name('dashboard');

    // Shown when a tenant's subscription has lapsed (gated by EnsureSubscribed).
    Route::get('/subscription', function () {
        $company = auth()->user()->company;

        return view('subscription-blocked', [
            'company' => $company,
            'subscription' => $company?->subscription(),
        ]);
    })->name('subscription.blocked');

    // Billing (tenant)
    Route::get('/billing', Index::class)->name('billing.index');
    Route::post('/billing/checkout', [BillingController::class, 'checkout'])->name('billing.checkout');
});

// Payment gateway callbacks — no auth/CSRF (server + browser posts from SSLCommerz).
Route::match(['get', 'post'], '/billing/success', [BillingController::class, 'success'])->name('billing.success');
Route::match(['get', 'post'], '/billing/fail', [BillingController::class, 'fail'])->name('billing.fail');
Route::match(['get', 'post'], '/billing/cancel', [BillingController::class, 'cancel'])->name('billing.cancel');
Route::post('/billing/ipn', [BillingController::class, 'ipn'])->name('billing.ipn');

require __DIR__.'/modules.php';
