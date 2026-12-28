<?php

namespace App\Console\Commands;

use App\Services\Ledger;
use Illuminate\Console\Command;

class CheckLedger extends Command
{
    protected $signature = 'ledger:check';

    protected $description = 'Verify that every transaction and wallet balance adds up';

    public function handle(Ledger $ledger): int
    {
        $problems = $ledger->check();

        if ($problems === []) {
            $this->info('The books balance.');

            return self::SUCCESS;
        }

        foreach ($problems as $problem) {
            $this->error($problem);
        }

        return self::FAILURE;
    }
}
