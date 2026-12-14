<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;

/**
 * Compte de connexion d'un client (espace client). Table « compte_client ».
 * Un compte appartient à un client (table « client ») : il porte l'e-mail et le mot de passe.
 */
class CompteClient extends Authenticatable
{
    protected $table = 'compte_client';
    protected $primaryKey = 'id_client';
    public $incrementing = false;      // la clé est celle du client, pas un compteur automatique
    protected $keyType = 'int';
    public $timestamps = false;

    protected $fillable = ['id_client', 'email', 'mot_de_passe_hash', 'consentement_donnees', 'actif'];
    protected $hidden = ['mot_de_passe_hash'];

    protected function casts(): array
    {
        return [
            'actif'                => 'boolean',
            'date_inscription'     => 'datetime',
            'consentement_donnees' => 'datetime',
        ];
    }

    /** Laravel lit le mot de passe haché dans notre colonne. */
    public function getAuthPassword()
    {
        return $this->mot_de_passe_hash;
    }

    /** Nom de la colonne qu'on réécrit si Laravel doit « re-hacher » un mot de passe. */
    public function getAuthPasswordName()
    {
        return 'mot_de_passe_hash';
    }

    /** Pas de colonne « remember_token » dans notre table. */
    public function getRememberTokenName()
    {
        return '';
    }

    public function client()
    {
        return $this->belongsTo(Client::class, 'id_client', 'id_client');
    }
}
