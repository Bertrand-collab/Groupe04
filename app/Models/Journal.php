<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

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

    protected function casts(): array
    {
        return [
            'date_heure' => 'datetime',
        ];
    }

    public function utilisateur()
    {
        return $this->belongsTo(Utilisateur::class, 'id_utilisateur', 'id_utilisateur');
    }

    /** Ajoute une entrée « qui, quoi, quand » au journal (RG-20). */
    public static function noter(string $action, string $typeObjet, int $idObjet): void
    {
        static::create([
            'action'         => $action,
            'type_objet'     => $typeObjet,
            'id_objet'       => $idObjet,
            'id_utilisateur' => Auth::id(),
        ]);
    }

}
