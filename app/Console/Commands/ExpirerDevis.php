<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/** EF-09 : passe à EXPIRE les devis envoyés dont la durée de validité est dépassée. */
class ExpirerDevis extends Command
{
    protected $signature = 'devis:expirer';
    protected $description = 'Marque comme expirés les devis envoyés dont la validité est dépassée';

    public function handle(): int
    {
        $n = DB::selectOne('SELECT expirer_devis() AS n')->n;
        $this->info("{$n} devis passé(s) à EXPIRE.");

        return self::SUCCESS;
    }
}
