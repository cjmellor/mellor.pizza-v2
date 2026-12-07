<?php

declare(strict_types=1);

use App\Eol\EolData;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote')->hourly();

Artisan::command('eol:refresh {--snapshot : Also save the result to resources/data/eol-snapshot.json}', function (EolData $eol) {
    $dataset = $eol->refresh();

    if ($dataset === null) {
        $this->error('Could not refresh the PHP and Laravel support data. The checker keeps using its last good copy.');

        return 1;
    }

    if ($this->option('snapshot')) {
        $eol->writeSnapshot($dataset);
    }

    $this->info('Refreshed support data for '.count($dataset->php).' PHP and '.count($dataset->laravel).' Laravel versions.');

    return 0;
})->purpose('Refresh the PHP and Laravel end of life data')->daily();
