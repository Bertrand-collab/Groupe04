<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;

/**
 * Compte de l'application (RG-19). Branché sur notre table « utilisateur » :
 * la connexion se fait par « login », le mot de passe est dans « mot_de_passe_hash ».
 */
class Utilisateur extends Authenticatable
{
    protected $table = 'utilisateur';
    protected $primaryKey = 'id_utilisateur';
    public $timestamps = false;

    protected $fillable = [
        'login',
        'mot_de_passe_hash',
        'nom_complet',
        'role',
        'actif',
    ];

    protected $hidden = ['mot_de_passe_hash'];

    protected function casts(): array
    {
        return [
            'actif' => 'boolean',
        ];
    }

    /** Laravel lit le mot de passe haché dans notre colonne. */
    public function getAuthPassword()
    {
        return $this->mot_de_passe_hash;
    }

    /** Notre table n'a pas de colonne « remember_token » : on désactive cette fonction. */
    public function getRememberTokenName()
    {
        return '';
    }

    /** Vrai si l'utilisateur a l'un des rôles donnés : ADMINISTRATEUR, COMMERCIAL, COMPTABLE. */
    public function aRole(string ...$roles): bool
    {
        return in_array($this->role, $roles, true);
    }

    public function journal()
    {
        return $this->hasMany(Journal::class, 'id_utilisateur', 'id_utilisateur');
    }
}
