<?php

namespace App\Console\Commands;

use App\Models\Company;
use App\Models\Invoice;
use App\Services\Billing\BillingService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;

/**
 * Daily housekeeping for tenant subscriptions: auto-create the renewal invoice
 * as expiry approaches and email reminders at the configured day marks.
 */
class CheckSubscriptions extends Command
{
    protected $signature = 'subscriptions:check {--dry-run : Report without creating invoices or sending mail}';

    protected $description = 'Auto-create renewal invoices and send expiry reminders for tenant subscriptions';

    public function handle(BillingService $billing): int
    {
        $window = (int) config('billing.renewal_window_days', 7);
        $reminderDays = (array) config('billing.reminder_days', [7, 3, 1]);
        $dry = (bool) $this->option('dry-run');
        $invoices = 0;
        $reminders = 0;

        foreach (Company::where('is_active', true)->cursor() as $company) {
            $sub = $company->subscription();
            if (! $sub || ! $sub->isActive()) {
                continue;
            }

            $daysLeft = $sub->daysLeft();
            if ($daysLeft === null || $daysLeft > $window || $daysLeft < 0) {
                continue;
            }

            // Auto-create the renewal invoice once (none pending yet for this tenant).
            $hasPending = Invoice::where('company_id', $company->id)->where('status', 'pending')->exists();
            if (! $hasPending && $sub->plan) {
                if (! $dry) {
                    $billing->createInvoice($company, $sub->plan, $sub->plan->intervalMonths(), 'manual');
                }
                $invoices++;
            }

            // Reminder email at the configured day marks.
            if (in_array($daysLeft, $reminderDays, true) && filled($company->email)) {
                if (! $dry) {
                    $this->sendReminder($company, $daysLeft);
                }
                $reminders++;
            }
        }

        $this->info("Renewal invoices: {$invoices} · Reminders: {$reminders}".($dry ? ' (dry-run)' : ''));

        return self::SUCCESS;
    }

    private function sendReminder(Company $company, int $daysLeft): void
    {
        $when = $daysLeft === 0 ? 'today' : "in {$daysLeft} day(s)";
        $body = "Hello {$company->name},\n\n"
            ."Your DTEX Commerce ERP subscription expires {$when}. "
            ."Please renew from your Billing page to avoid any interruption.\n\n"
            .url('/billing')."\n\nThank you.";

        try {
            Mail::raw($body, function ($m) use ($company) {
                $m->to($company->email)->subject('Your subscription is expiring soon');
            });
        } catch (\Throwable $e) {
            $this->warn("Reminder to {$company->email} failed: ".$e->getMessage());
        }
    }
}
