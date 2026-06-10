<?php

namespace App\Console\Commands;

use App\Services\PostgresSequenceService;
use Illuminate\Console\Command;

class FixPostgresSequencesCommand extends Command
{
    protected $signature = 'db:fix-sequences';

    protected $description = 'Sync PostgreSQL ID sequences after SQL dump / manual id inserts (Supabase)';

    public function handle(): int
    {
        $fixed = PostgresSequenceService::fixAll();

        if ($fixed === []) {
            $this->warn('Nothing to fix (not pgsql or no serial columns).');

            return self::SUCCESS;
        }

        foreach ($fixed as $line) {
            $this->line($line);
        }

        $this->info('Sequences synced: ' . count($fixed));

        return self::SUCCESS;
    }
}
