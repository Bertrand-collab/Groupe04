<?php

namespace App\Support;

/** Traduit les codes de statut de la base en texte lisible, et en nom de classe CSS (pour les pastilles de couleur). */
class Libelles
{
    private const TEXTES = [
        'BROUILLON'           => 'En préparation',
        'ENVOYE'              => 'En attente de votre réponse',
        'ACCEPTE'             => 'Accepté',
        'REFUSE'              => 'Refusé',
        'EXPIRE'              => 'Expiré',
        'EMISE'               => 'À payer',
        'PARTIELLEMENT_PAYEE' => 'Partiellement payée',
        'PAYEE'               => 'Payée',
        'ANNULEE_PAR_AVOIR'   => 'Annulée (avoir)',
        'A_PREPARER'          => 'Commande reçue',
        'EN_PREPARATION'      => 'En préparation',
        'EXPEDIEE'            => 'Expédiée',
        'LIVREE'              => 'Livrée / retirée',
        'ANNULEE'             => 'Annulée',
    ];

    public static function texte(string $code): string
    {
        return self::TEXTES[$code] ?? $code;
    }

    /** Ex. « EN_PREPARATION » devient « statut-en-preparation » : une classe CSS pour colorer la pastille. */
    public static function classe(string $code): string
    {
        return 'statut-' . strtolower(str_replace('_', '-', $code));
    }
}
