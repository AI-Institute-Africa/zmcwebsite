<?php

namespace App\Console\Commands;

use App\Support\RbzExchangeRate;
use Illuminate\Console\Command;

class SyncRbzExchangeRate extends Command
{
    protected $signature = 'rbz:sync-rate {--force : Save even when the rate moved more than 50%} {--dry-run : Show the parsed rate without saving}';

    protected $description = 'Fetch the daily USD/ZWG mid rate from the RBZ website and update the payment rate';

    public function handle(): int
    {
        try {
            $parsed = RbzExchangeRate::fetch();
        } catch (\Throwable $e) {
            $this->error('RBZ sync failed: ' . $e->getMessage());

            return self::FAILURE;
        }

        $this->line(sprintf(
            'RBZ %s: bid %s, ask %s, mid %s',
            $parsed['effective_date'],
            number_format($parsed['bid'], 4),
            number_format($parsed['ask'], 4),
            number_format($parsed['rate'], 4)
        ));

        $current = (float) (RbzExchangeRate::current()['rate'] ?? 0);
        if ($current > 0 && !$this->option('force')) {
            $change = abs($parsed['rate'] - $current) / $current;
            if ($change > 0.5) {
                $this->error(sprintf(
                    'Rate changed by %.0f%% (%s -> %s). Not saved; rerun with --force if this is correct.',
                    $change * 100,
                    number_format($current, 4),
                    number_format($parsed['rate'], 4)
                ));

                return self::FAILURE;
            }
        }

        if ($this->option('dry-run')) {
            $this->info('Dry run: nothing saved.');

            return self::SUCCESS;
        }

        $saved = RbzExchangeRate::store($parsed);
        $this->info('Saved 1 USD = ' . number_format((float) $saved['rate'], 4) . ' ZWG.');

        return self::SUCCESS;
    }
}
