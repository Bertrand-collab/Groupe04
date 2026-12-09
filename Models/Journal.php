<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Journal extends Model
{
    protected $table = 'journal';

    protected $primaryKey = 'id_journal';

    public $timestamps = false;

    protected $fillable = [
        'action',
        'type_objet',
        'id_objet',
        'id_utilisateur',
    ];

    protected $casts = [
        'date_heure' => 'datetime',
    ];

    public function utilisateur()
    {
        return $this->belongsTo(Utilisateur::class, 'id_utilisateur', 'id_utilisateur');
    }
}