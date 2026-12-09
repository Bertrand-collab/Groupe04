<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LigneMo extends Model
{
    protected $table = 'ligne_mo';

    protected $primaryKey = 'id_ligne';

    public $incrementing = false;

    public $timestamps = false;

    protected $fillable = [
        'id_ligne',
        'nb_jours',
        'nb_personnes',
    ];

    public function ligne()
    {
        return $this->belongsTo(Ligne::class, 'id_ligne', 'id_ligne');
    }
}