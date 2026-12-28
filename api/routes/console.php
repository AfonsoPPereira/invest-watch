<?php

use App\Jobs\SendTopAlert;
use App\Market\MarketUpdate;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('market:update {--daily : Do nothing if today has a valid run, and send alerts after a new one}', function (MarketUpdate $update) {
    $run = $this->option('daily') ? $update->daily() : $update->run();
    if (! $run) {
        $this->info('Nothing to do: already updated today, or another update is running.');

        return;
    }
    $this->info('Market updated.');
    foreach ($run->failures as $label => $message) {
        $this->warn("$label: $message");
    }
    if ($this->option('daily')) {
        SendTopAlert::dispatchToAll();
    }
})->purpose('Download prices and news, and update the forecasts');

Artisan::command('alerts:send', function () {
    $this->info(SendTopAlert::dispatchToAll().' alert(s) queued.');
})->purpose('Check every active alert now');

// By 7:00 all exchanges have closed. The other runs do nothing, but one of them
// catches up if the app was down or the source failed in the morning.
Schedule::command('market:update --daily')->hourlyAt(0)->between('7:00', '23:30')
    ->timezone('Europe/Lisbon')->runInBackground();
// Sends the queued emails. The scheduler is the only process besides the server.
Schedule::command('queue:work --stop-when-empty')->everyMinute()->withoutOverlapping(10)->runInBackground();
