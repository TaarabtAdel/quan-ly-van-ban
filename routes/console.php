<?php

use App\Models\Notices;
use App\Models\Record;
use Illuminate\Support\Facades\Artisan;

Artisan::command('office:remind', function () {
    Record::whereNull('finished')->whereDate('due', '<=', today()->addDays(3))->whereNotIn('kind', ['folder', 'form'])->each(fn ($r) => Notices::dispatch($r, true));
});
