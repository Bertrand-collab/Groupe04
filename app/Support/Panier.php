<?php

namespace App\Support;

use App\Models\Article;
use App\Models\TauxTva;
use Illuminate\Support\Collection;

/**
 * Panier d'achat, conservé dans la SESSION du visiteur (pas en base) :
 * un visiteur sans compte peut remplir son panier ; il se connecte seulement pour valider.
 *
 * Contenu de la session : [ id_article => quantité ].
 * Les montants affichés ici sont une ESTIMATION d'affichage. Les vrais montants
 * (facture ou devis) sont calculés par la base de données au moment de la commande.
 */
class Panier
{
    private const CLE = 'panier';
    public const QUANTITE_MAX = 9999;

    /** @return array<int,int> */
    public static function contenu(): array
    {
        return session(self::CLE, []);
    }

    public static function ajouter(int $idArticle, int $quantite): void
    {
        $panier = self::contenu();
        $panier[$idArticle] = min(self::QUANTITE_MAX, ($panier[$idArticle] ?? 0) + max(1, $quantite));
        session([self::CLE => $panier]);
    }

    public static function modifier(int $idArticle, int $quantite): void
    {
        $panier = self::contenu();
        if ($quantite <= 0) {
            unset($panier[$idArticle]);
        } else {
            $panier[$idArticle] = min(self::QUANTITE_MAX, $quantite);
        }
        session([self::CLE => $panier]);
    }

    public static function retirer(int $idArticle): void
    {
        self::modifier($idArticle, 0);
    }

    public static function vider(): void
    {
        session()->forget(self::CLE);
    }

    public static function nombreArticles(): int
    {
        return array_sum(self::contenu());
    }

    /** Requête des articles qu'un client peut acheter en ligne (la main-d'œuvre se chiffre sur devis). */
    public static function articlesVendables()
    {
        return Article::with(['famille', 'unite'])
            ->where('actif', true)
            ->where('visible_en_ligne', true)
            ->whereHas('famille', fn ($f) => $f->where('type_famille', '<>', 'MAIN_OEUVRE'));
    }

    /**
     * Lignes du panier avec leur montant. Un article devenu indisponible depuis l'ajout
     * (désactivé, retiré du catalogue) disparaît du panier.
     */
    public static function lignes(): Collection
    {
        $contenu = self::contenu();
        if (empty($contenu)) {
            return collect();
        }

        $articles = self::articlesVendables()->whereIn('id_article', array_keys($contenu))->get()->keyBy('id_article');

        // On nettoie la session des articles disparus
        $nettoye = array_intersect_key($contenu, $articles->all());
        if (count($nettoye) !== count($contenu)) {
            session([self::CLE => $nettoye]);
        }

        return $articles->map(fn ($article) => (object) [
            'article'  => $article,
            'quantite' => $nettoye[$article->id_article],
            'montant'  => (int) round($nettoye[$article->id_article] * $article->prix_unitaire_ht),
        ])->values();
    }

    /** Estimation : total HT, TVA, TTC (arrondi au franc, demi vers le haut). */
    public static function totaux(Collection $lignes, ?TauxTva $taux): array
    {
        $ht  = (int) $lignes->sum('montant');
        $tva = $taux ? (int) round($ht * (float) $taux->taux / 100) : 0;

        return ['ht' => $ht, 'tva' => $tva, 'ttc' => $ht + $tva];
    }

    public static function ttc(int $ht, ?TauxTva $taux): int
    {
        return $ht + ($taux ? (int) round($ht * (float) $taux->taux / 100) : 0);
    }

    /** Taux de TVA en vigueur aujourd'hui (RG-17). */
    public static function tauxEnVigueur(): ?TauxTva
    {
        return TauxTva::where('date_effet', '<=', now()->toDateString())->orderByDesc('date_effet')->first();
    }
}
