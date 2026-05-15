<?php

namespace App\Console\Commands;

use App\Http\Controllers\SetupController;
use Illuminate\Console\Command;

class RunSetupCommand extends Command
{
    protected $signature = 'app:setup';

    protected $description = 'One-time DB setup (same as GET /api/setup), for SSH/Beget without browser';

    public function handle(SetupController $setup): int
    {
        $payload = $setup->run()->getData(true);

        foreach ($payload['results'] ?? [] as $line) {
            $this->line($line);
        }

        foreach ($payload['errors'] ?? [] as $error) {
            $this->error($error);
        }

        if (! empty($payload['errors'])) {
            return self::FAILURE;
        }

        $this->info('Setup finished successfully.');

        return self::SUCCESS;
    }
}
