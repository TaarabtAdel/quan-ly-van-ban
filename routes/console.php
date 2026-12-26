<?php

use App\Models\Record;
use App\Services\Notices;
use Illuminate\Support\Facades\Artisan;

Artisan::command('office:remind', function () {
    Record::whereNull('finished')
        ->whereDate('due', '<=', today()->addDays(3))
        ->whereNotIn('kind', ['folder', 'form'])
        ->each(fn (Record $record) => Notices::dispatch($record, true));
});
