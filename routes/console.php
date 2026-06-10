<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

/*
|--------------------------------------------------------------------------
| Console Routes
|--------------------------------------------------------------------------
|
| This file is where you may define all of your Closure based console
| commands. Each Closure is bound to a command instance allowing a
| simple approach to interacting with each command's IO methods.
|
*/

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('db:fix-sequences', function () {
    $fixed = \App\Services\PostgresSequenceService::fixAll();
    if ($fixed === []) {
        $this->warn('Nothing to fix (not pgsql or no serial columns).');

        return 0;
    }
    foreach ($fixed as $line) {
        $this->line($line);
    }
    $this->info('Sequences synced: ' . count($fixed));

    return 0;
})->purpose('Sync PostgreSQL ID sequences after SQL dump imports');