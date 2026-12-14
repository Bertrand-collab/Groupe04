<?php

namespace App\Support;

class MontantEnLettres
{
    private const UNITES = [
        'zéro', 'un', 'deux', 'trois', 'quatre', 'cinq', 'six', 'sept', 'huit', 'neuf',
        'dix', 'onze', 'douze', 'treize', 'quatorze', 'quinze', 'seize',
        'dix-sept', 'dix-huit', 'dix-neuf',
    ];

    private const DIZAINES = [2 => 'vingt', 3 => 'trente', 4 => 'quarante', 5 => 'cinquante', 6 => 'soixante'];

    public static function enFrancsCfa(int $montant): string
    {
        $texte = self::convertir($montant);

        if ($montant > 0 && $montant % 1000000 === 0) {
            return $texte . ' de francs CFA';
        }

        return $texte . ($montant > 1 ? ' francs CFA' : ' franc CFA');
    }

    public static function convertir(int $n): string
    {
        if ($n === 0) {
            return 'zéro';
        }

        $groupes = [
            [1000000000, 'milliard'],
            [1000000, 'million'],
        ];

        $morceaux = [];

        foreach ($groupes as [$valeur, $nom]) {
            $quotient = intdiv($n, $valeur);
            $n = $n % $valeur;

            if ($quotient > 0) {
                $morceaux[] = self::convertir($quotient) . ' ' . $nom . ($quotient > 1 ? 's' : '');
            }
        }

        $milliers = intdiv($n, 1000);
        $n = $n % 1000;

        if ($milliers === 1) {
            $morceaux[] = 'mille';
        } elseif ($milliers > 1) {
            $morceaux[] = self::moinsDeMille($milliers, false) . ' mille';
        }

        if ($n > 0) {
            $morceaux[] = self::moinsDeMille($n, true);
        }

        return implode(' ', $morceaux);
    }

    private static function moinsDeMille(int $n, bool $finDeNombre): string
    {
        $centaines = intdiv($n, 100);
        $reste = $n % 100;

        if ($centaines === 0) {
            return self::moinsDeCent($reste, $finDeNombre);
        }

        $texte = $centaines === 1 ? 'cent' : self::UNITES[$centaines] . ' cent';

        if ($centaines > 1 && $reste === 0 && $finDeNombre) {
            $texte .= 's';
        }

        if ($reste > 0) {
            $texte .= ' ' . self::moinsDeCent($reste, $finDeNombre);
        }

        return $texte;
    }

    private static function moinsDeCent(int $n, bool $finDeNombre): string
    {
        if ($n < 20) {
            return self::UNITES[$n];
        }

        if ($n < 70) {
            $dizaine = intdiv($n, 10);
            $unite = $n % 10;

            if ($unite === 0) {
                return self::DIZAINES[$dizaine];
            }

            return self::DIZAINES[$dizaine] . ($unite === 1 ? ' et un' : '-' . self::UNITES[$unite]);
        }

        if ($n < 80) {
            return $n === 71 ? 'soixante et onze' : 'soixante-' . self::UNITES[$n - 60];
        }

        if ($n === 80) {
            return $finDeNombre ? 'quatre-vingts' : 'quatre-vingt';
        }

        return 'quatre-vingt-' . self::UNITES[$n - 80];
    }
}