<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LigneMo extends Model
{
    protected $table = 'ligne_mo';
    protected $primaryKey = 'id_ligne';
    public $incrementing = false;
    protected $keyType = 'int';
    public $timestamps = false;

    protected $fillable = [
        'id_ligne',
        'nb_jours',
        'nb_personnes',
    ];

    protected function casts(): array
    {
        return [
            'nb_jours' => 'decimal:2',
            'nb_personnes' => 'integer',
        ];
    }

    public function ligne()
    {
        return $this->belongsTo(Ligne::class, 'id_ligne', 'id_ligne');
    }

}
