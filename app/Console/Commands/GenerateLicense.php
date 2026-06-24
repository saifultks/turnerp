<?php

namespace App\Console\Commands;

use App\Services\LicenseManager;
use Illuminate\Console\Command;

class GenerateLicense extends Command
{
    protected $signature = 'dtex:generate-license
                            {count=1 : How many codes to generate}
                            {--months=0 : Validity in months (0 = lifetime)}';

    protected $description = 'Generate DTEX purchase/license codes';

    public function handle(LicenseManager $manager): int
    {
        $count = (int) $this->argument('count');
        $months = (int) $this->option('months');

        $label = $months > 0 ? "{$months}-month" : 'lifetime';
        $this->info("Generating {$count} {$label} purchase code(s)...\n");

        $codes = [];
        for ($i = 0; $i < $count; $i++) {
            $codes[] = $manager->generate($months);
        }

        $this->table(['#', 'Purchase Code', 'Validity'], array_map(
            fn ($code, $i) => [$i + 1, $code, $label],
            $codes, array_keys($codes)
        ));

        $this->newLine();
        $this->info('Copy these codes and give one to each customer.');
        $this->warn('Each code is single-use — once used to install, it is recorded in storage/app/licenses/.');

        return self::SUCCESS;
    }
}
