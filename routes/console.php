<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Tous les jours à 01h00 (heure du serveur). En développement : php artisan schedule:work
// En production : une ligne cron « * * * * * php /chemin/artisan schedule:run »
Schedule::command('devis:expirer')->dailyAt('01:00');
