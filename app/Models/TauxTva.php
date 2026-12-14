<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TauxTva extends Model
{
    protected $table = 'taux_tva';
    protected $primaryKey = 'id_taux';
    public $timestamps = false;

    protected $fillable = [
        'taux',
        'date_effet',
    ];

    protected function casts(): array
    {
        return [
            'taux' => 'decimal:2',
            'date_effet' => 'date:Y-m-d',
        ];
    }

    /** Taux applicable à une date : le plus récent dont la date d'effet est passée (RG-17). */
    public static function enVigueur(?string $date = null): ?self
    {
        return static::query()
            ->where('date_effet', '<=', $date ?? now()->toDateString())
            ->orderByDesc('date_effet')
            ->first();
    }

}
