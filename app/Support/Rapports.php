<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

/**
 * Les 10 rapports métier (EBD-13). Chaque requête est LA MÊME que dans 05_requetes_metier.sql :
 * ce fichier est généré à partir d'elle (outils/generer_rapports.py), on ne retape rien à la main.
 * Aucune valeur saisie par l'utilisateur n'entre dans ces requêtes : pas de risque d'injection SQL.
 *
 * Types de colonnes : texte, montant (FCFA), entier, quantite, pourcent, date, mois (AAAA-MM).
 */
class Rapports
{
    /** @return array<string,array> les rapports, indexés par leur code (Q1 à Q10) */
    public static function tous(): array
    {
        return [
            'Q1' => [
                'code'     => 'Q1',
                'titre'    => 'Chiffre d\'affaires net HT par client et par mois',
                'question' => 'combien chaque client nous a-t-il rapporté, mois par mois ?',
                'methode'  => 'Somme de v_ca_net (factures émises moins avoirs émis), groupée par client et par mois d\'émission.',
                'colonnes' => [
                    ['champ' => 'code_client', 'libelle' => 'Code client', 'type' => 'texte', 'somme' => false],
                    ['champ' => 'nom', 'libelle' => 'Client', 'type' => 'texte', 'somme' => false],
                    ['champ' => 'mois', 'libelle' => 'Mois', 'type' => 'mois', 'somme' => false],
                    ['champ' => 'ca_net_ht', 'libelle' => 'CA net HT (FCFA)', 'type' => 'montant', 'somme' => true],
                ],
                'sql' => <<<'SQL'
SELECT c.code_client,
       c.nom,
       TO_CHAR(m.date_emission, 'YYYY-MM') AS mois,
       SUM(m.net_ht)                       AS ca_net_ht
FROM v_ca_net m
JOIN client c ON c.id_client = m.id_client
GROUP BY c.code_client, c.nom, TO_CHAR(m.date_emission, 'YYYY-MM')
ORDER BY mois, ca_net_ht DESC
SQL,
            ],
            'Q2' => [
                'code'     => 'Q2',
                'titre'    => 'Les 5 meilleurs clients (chiffre d\'affaires net HT cumulé)',
                'question' => 'qui sont nos 5 clients les plus importants ?',
                'methode'  => 'Même base que Q1, cumulée sur toute la période, limitée à 5.',
                'colonnes' => [
                    ['champ' => 'code_client', 'libelle' => 'Code client', 'type' => 'texte', 'somme' => false],
                    ['champ' => 'nom', 'libelle' => 'Client', 'type' => 'texte', 'somme' => false],
                    ['champ' => 'ca_net_ht', 'libelle' => 'CA net HT (FCFA)', 'type' => 'montant', 'somme' => true],
                ],
                'sql' => <<<'SQL'
SELECT c.code_client,
       c.nom,
       SUM(m.net_ht) AS ca_net_ht
FROM v_ca_net m
JOIN client c ON c.id_client = m.id_client
GROUP BY c.code_client, c.nom
ORDER BY ca_net_ht DESC
LIMIT 5
SQL,
            ],
            'Q3' => [
                'code'     => 'Q3',
                'titre'    => 'Articles les plus vendus',
                'question' => 'quels articles reviennent le plus dans nos factures ?',
                'methode'  => 'Lignes des factures émises. Pour une ligne de main-d\'œuvre, la quantité vaut jours x personnes (RG-10). Les avoirs sont ignorés ici : on mesure le volume facturé.',
                'colonnes' => [
                    ['champ' => 'reference', 'libelle' => 'Référence', 'type' => 'texte', 'somme' => false],
                    ['champ' => 'designation', 'libelle' => 'Désignation', 'type' => 'texte', 'somme' => false],
                    ['champ' => 'code_unite', 'libelle' => 'Unité', 'type' => 'texte', 'somme' => false],
                    ['champ' => 'nb_lignes', 'libelle' => 'Lignes', 'type' => 'entier', 'somme' => false],
                    ['champ' => 'quantite_vendue', 'libelle' => 'Quantité vendue', 'type' => 'quantite', 'somme' => false],
                    ['champ' => 'montant_ht_brut', 'libelle' => 'Montant HT brut (FCFA)', 'type' => 'montant', 'somme' => true],
                ],
                'sql' => <<<'SQL'
SELECT a.reference,
       a.designation,
       u.code_unite,
       COUNT(*)                                                 AS nb_lignes,
       SUM(COALESCE(l.quantite, m.nb_jours * m.nb_personnes))   AS quantite_vendue,
       SUM(ml.montant_ligne)                                    AS montant_ht_brut
FROM ligne l
JOIN section s         ON s.id_section  = l.id_section
JOIN document d        ON d.id_document = s.id_document
                      AND d.type_document = 'FACTURE'
                      AND d.numero IS NOT NULL
JOIN article a         ON a.id_article  = l.id_article
JOIN unite u           ON u.id_unite    = a.id_unite
JOIN v_montant_ligne ml ON ml.id_ligne  = l.id_ligne
LEFT JOIN ligne_mo m   ON m.id_ligne    = l.id_ligne
GROUP BY a.reference, a.designation, u.code_unite
ORDER BY quantite_vendue DESC, montant_ht_brut DESC
LIMIT 10
SQL,
            ],
            'Q4' => [
                'code'     => 'Q4',
                'titre'    => 'Chiffre d\'affaires par famille d\'articles',
                'question' => 'quelle famille (ordinateurs, réseau, logiciels, main-d\'œuvre...) pèse le plus ?',
                'methode'  => 'Montants de lignes des factures émises, avant remise globale (la remise porte sur le document, pas sur la famille).',
                'colonnes' => [
                    ['champ' => 'code_famille', 'libelle' => 'Code', 'type' => 'texte', 'somme' => false],
                    ['champ' => 'libelle', 'libelle' => 'Famille', 'type' => 'texte', 'somme' => false],
                    ['champ' => 'type_famille', 'libelle' => 'Type', 'type' => 'texte', 'somme' => false],
                    ['champ' => 'montant_ht_brut', 'libelle' => 'Montant HT brut (FCFA)', 'type' => 'montant', 'somme' => true],
                    ['champ' => 'part_pourcent', 'libelle' => 'Part', 'type' => 'pourcent', 'somme' => false],
                ],
                'sql' => <<<'SQL'
SELECT f.code_famille,
       f.libelle,
       f.type_famille,
       SUM(ml.montant_ligne) AS montant_ht_brut,
       ROUND(100.0 * SUM(ml.montant_ligne)
             / SUM(SUM(ml.montant_ligne)) OVER (), 1) AS part_pourcent
FROM ligne l
JOIN section s          ON s.id_section  = l.id_section
JOIN document d         ON d.id_document = s.id_document
                       AND d.type_document = 'FACTURE'
                       AND d.numero IS NOT NULL
JOIN article a          ON a.id_article  = l.id_article
JOIN famille f          ON f.id_famille  = a.id_famille
JOIN v_montant_ligne ml ON ml.id_ligne   = l.id_ligne
GROUP BY f.code_famille, f.libelle, f.type_famille
ORDER BY montant_ht_brut DESC
SQL,
            ],
            'Q5' => [
                'code'     => 'Q5',
                'titre'    => 'Devis à relancer',
                'question' => 'quels devis envoyés restent sans réponse depuis plus de 15 jours ?',
                'methode'  => 'Statut ENVOYE, émis il y a plus de 15 jours, et encore valables (un devis dépassé sera marqué EXPIRE : inutile de le relancer).',
                'colonnes' => [
                    ['champ' => 'numero', 'libelle' => 'Devis', 'type' => 'texte', 'somme' => false],
                    ['champ' => 'client', 'libelle' => 'Client', 'type' => 'texte', 'somme' => false],
                    ['champ' => 'date_emission', 'libelle' => 'Envoyé le', 'type' => 'date', 'somme' => false],
                    ['champ' => 'jours_depuis_envoi', 'libelle' => 'Depuis (jours)', 'type' => 'entier', 'somme' => false],
                    ['champ' => 'valable_jusqu_au', 'libelle' => 'Valable jusqu\'au', 'type' => 'date', 'somme' => false],
                    ['champ' => 'total_ttc', 'libelle' => 'Total TTC (FCFA)', 'type' => 'montant', 'somme' => true],
                ],
                'sql' => <<<'SQL'
SELECT d.numero,
       c.nom                                            AS client,
       d.date_emission,
       CURRENT_DATE - d.date_emission                   AS jours_depuis_envoi,
       d.date_emission + dv.duree_validite_jours        AS valable_jusqu_au,
       t.total_ttc
FROM devis dv
JOIN document d          ON d.id_document = dv.id_document
JOIN client c            ON c.id_client   = d.id_client
JOIN v_totaux_document t ON t.id_document = d.id_document
WHERE dv.statut_devis = 'ENVOYE'
  AND CURRENT_DATE - d.date_emission > 15
  AND d.date_emission + dv.duree_validite_jours >= CURRENT_DATE
ORDER BY jours_depuis_envoi DESC
SQL,
            ],
            'Q6' => [
                'code'     => 'Q6',
                'titre'    => 'Factures impayées échues',
                'question' => 'quelles factures auraient déjà dû être payées ?',
                'methode'  => 'Échéance = date d\'émission + délai de paiement de l\'entreprise (30 jours par défaut) ; on garde les factures émises ou partiellement payées dont le solde est positif. v_solde_facture tient compte des règlements ET des avoirs.',
                'colonnes' => [
                    ['champ' => 'numero', 'libelle' => 'Facture', 'type' => 'texte', 'somme' => false],
                    ['champ' => 'client', 'libelle' => 'Client', 'type' => 'texte', 'somme' => false],
                    ['champ' => 'date_emission', 'libelle' => 'Émise le', 'type' => 'date', 'somme' => false],
                    ['champ' => 'echeance', 'libelle' => 'Échéance', 'type' => 'date', 'somme' => false],
                    ['champ' => 'jours_de_retard', 'libelle' => 'Retard (jours)', 'type' => 'entier', 'somme' => false],
                    ['champ' => 'total_ttc', 'libelle' => 'Total TTC (FCFA)', 'type' => 'montant', 'somme' => false],
                    ['champ' => 'total_regle', 'libelle' => 'Réglé (FCFA)', 'type' => 'montant', 'somme' => false],
                    ['champ' => 'solde_restant', 'libelle' => 'Reste à payer (FCFA)', 'type' => 'montant', 'somme' => true],
                ],
                'sql' => <<<'SQL'
WITH param(delai_jours) AS (SELECT delai_paiement_jours FROM entreprise WHERE id_entreprise = 1)
SELECT d.numero,
       c.nom                                         AS client,
       d.date_emission,
       d.date_emission + p.delai_jours               AS echeance,
       CURRENT_DATE - (d.date_emission + p.delai_jours) AS jours_de_retard,
       s.total_ttc,
       s.total_regle,
       s.solde_restant
FROM facture f
JOIN document d        ON d.id_document = f.id_document
JOIN client c          ON c.id_client   = d.id_client
JOIN v_solde_facture s ON s.id_document = f.id_document
CROSS JOIN param p
WHERE f.statut_facture IN ('EMISE', 'PARTIELLEMENT_PAYEE')
  AND s.solde_restant > 0
  AND d.date_emission + p.delai_jours < CURRENT_DATE
ORDER BY jours_de_retard DESC
SQL,
            ],
            'Q7' => [
                'code'     => 'Q7',
                'titre'    => 'Encours (reste à payer) par client',
                'question' => 'combien chaque client nous doit-il en tout aujourd\'hui ?',
                'methode'  => 'Somme des soldes des factures encore ouvertes.',
                'colonnes' => [
                    ['champ' => 'code_client', 'libelle' => 'Code client', 'type' => 'texte', 'somme' => false],
                    ['champ' => 'nom', 'libelle' => 'Client', 'type' => 'texte', 'somme' => false],
                    ['champ' => 'nb_factures_ouvertes', 'libelle' => 'Factures ouvertes', 'type' => 'entier', 'somme' => true],
                    ['champ' => 'encours', 'libelle' => 'Encours (FCFA)', 'type' => 'montant', 'somme' => true],
                ],
                'sql' => <<<'SQL'
SELECT c.code_client,
       c.nom,
       COUNT(*)              AS nb_factures_ouvertes,
       SUM(s.solde_restant)  AS encours
FROM facture f
JOIN document d        ON d.id_document = f.id_document
JOIN client c          ON c.id_client   = d.id_client
JOIN v_solde_facture s ON s.id_document = f.id_document
WHERE f.statut_facture IN ('EMISE', 'PARTIELLEMENT_PAYEE')
  AND s.solde_restant > 0
GROUP BY c.code_client, c.nom
ORDER BY encours DESC
SQL,
            ],
            'Q8' => [
                'code'     => 'Q8',
                'titre'    => 'Taux de transformation devis -> facture',
                'question' => 'quelle part des devis émis donne lieu à au moins une facture ?',
                'methode'  => 'Par mois d\'émission du devis, nombre de devis émis, nombre de devis ayant une facture (RG-13), et le pourcentage.',
                'colonnes' => [
                    ['champ' => 'mois', 'libelle' => 'Mois', 'type' => 'mois', 'somme' => false],
                    ['champ' => 'devis_emis', 'libelle' => 'Devis émis', 'type' => 'entier', 'somme' => true],
                    ['champ' => 'devis_factures', 'libelle' => 'Devis facturés', 'type' => 'entier', 'somme' => true],
                    ['champ' => 'taux_transformation_pourcent', 'libelle' => 'Taux de transformation', 'type' => 'pourcent', 'somme' => false],
                ],
                'sql' => <<<'SQL'
SELECT TO_CHAR(d.date_emission, 'YYYY-MM') AS mois,
       COUNT(*)                            AS devis_emis,
       COUNT(*) FILTER (WHERE EXISTS (SELECT 1 FROM facture f
                                       WHERE f.id_devis_origine = d.id_document))
                                           AS devis_factures,
       ROUND(100.0 * COUNT(*) FILTER (WHERE EXISTS (SELECT 1 FROM facture f
                                       WHERE f.id_devis_origine = d.id_document))
             / COUNT(*), 1)                AS taux_transformation_pourcent
FROM devis dv
JOIN document d ON d.id_document = dv.id_document
WHERE d.numero IS NOT NULL
GROUP BY TO_CHAR(d.date_emission, 'YYYY-MM')
ORDER BY mois
SQL,
            ],
            'Q9' => [
                'code'     => 'Q9',
                'titre'    => 'Règlements encaissés par mode de paiement et par mois',
                'question' => 'par quel moyen nos clients nous paient-ils ?',
                'methode'  => 'Somme et nombre des règlements, par mois et par mode.',
                'colonnes' => [
                    ['champ' => 'mois', 'libelle' => 'Mois', 'type' => 'mois', 'somme' => false],
                    ['champ' => 'mode_reglement', 'libelle' => 'Mode de règlement', 'type' => 'texte', 'somme' => false],
                    ['champ' => 'nb_reglements', 'libelle' => 'Règlements', 'type' => 'entier', 'somme' => true],
                    ['champ' => 'total_encaisse', 'libelle' => 'Total encaissé (FCFA)', 'type' => 'montant', 'somme' => true],
                ],
                'sql' => <<<'SQL'
SELECT TO_CHAR(r.date_reglement, 'YYYY-MM') AS mois,
       r.mode_reglement,
       COUNT(*)                             AS nb_reglements,
       SUM(r.montant)                       AS total_encaisse
FROM reglement r
GROUP BY TO_CHAR(r.date_reglement, 'YYYY-MM'), r.mode_reglement
ORDER BY mois, total_encaisse DESC
SQL,
            ],
            'Q10' => [
                'code'     => 'Q10',
                'titre'    => 'Contrôle de la numérotation sans trou (RG-14, EBD-05, CT-06)',
                'question' => 'y a-t-il un numéro manquant ou en double ?',
                'methode'  => 'Pour chaque type et chaque année, on compare le dernier numéro attribué (table compteur) au nombre de documents numérotés. Résultat sain : trous = 0 et doublons = 0 sur chaque ligne.',
                'colonnes' => [
                    ['champ' => 'type_document', 'libelle' => 'Type de document', 'type' => 'texte', 'somme' => false],
                    ['champ' => 'annee', 'libelle' => 'Année', 'type' => 'texte', 'somme' => false],
                    ['champ' => 'dernier_numero', 'libelle' => 'Dernier numéro attribué', 'type' => 'entier', 'somme' => false],
                    ['champ' => 'documents_numerotes', 'libelle' => 'Documents numérotés', 'type' => 'entier', 'somme' => false],
                    ['champ' => 'trous', 'libelle' => 'Trous', 'type' => 'entier', 'somme' => false],
                    ['champ' => 'doublons', 'libelle' => 'Doublons', 'type' => 'entier', 'somme' => false],
                ],
                'sql' => <<<'SQL'
SELECT c.type_document,
       c.annee,
       c.dernier_numero,
       COUNT(d.numero)                                  AS documents_numerotes,
       c.dernier_numero - COUNT(d.numero)               AS trous,
       COUNT(d.numero) - COUNT(DISTINCT d.numero)       AS doublons
FROM compteur c
LEFT JOIN document d
       ON d.type_document = c.type_document
      AND d.numero IS NOT NULL
      AND split_part(d.numero, '-', 2)::INTEGER = c.annee
GROUP BY c.type_document, c.annee, c.dernier_numero
ORDER BY c.annee, c.type_document
SQL,
            ],
        ];
    }

    public static function trouver(string $code): ?array
    {
        return self::tous()[strtoupper($code)] ?? null;
    }

    /** Exécute la requête du rapport et renvoie ses lignes (tableau d'objets). */
    public static function executer(array $rapport): array
    {
        return DB::select($rapport['sql']);
    }

    /** Valeur prête à afficher (format français). */
    public static function formater($valeur, string $type): string
    {
        if ($valeur === null) {
            return '';
        }
        return match ($type) {
            'montant'  => number_format((float) $valeur, 0, ',', ' '),
            'entier'   => number_format((float) $valeur, 0, ',', ' '),
            'quantite' => rtrim(rtrim(number_format((float) $valeur, 2, ',', ' '), '0'), ','),
            'pourcent' => number_format((float) $valeur, 1, ',', ' ') . ' %',
            'date'     => \Carbon\Carbon::parse($valeur)->format('d/m/Y'),
            'mois'     => preg_match('/^(\d{4})-(\d{2})$/', (string) $valeur, $m) ? $m[2] . '/' . $m[1] : (string) $valeur,
            default    => (string) $valeur,
        };
    }

    /** Valeur pour le fichier CSV : nombres bruts (virgule décimale pour Excel français), dates en jj/mm/aaaa. */
    public static function valeurCsv($valeur, string $type)
    {
        if ($valeur === null) {
            return '';
        }
        return match ($type) {
            'montant', 'entier' => (int) round((float) $valeur),
            'quantite', 'pourcent' => str_replace('.', ',', (string) round((float) $valeur, 2)),
            default => self::formater($valeur, $type),
        };
    }

    /** Totaux des colonnes marquées « somme » : [champ => total]. */
    public static function totaux(array $rapport, array $lignes): array
    {
        $totaux = [];
        foreach ($rapport['colonnes'] as $col) {
            if ($col['somme']) {
                $totaux[$col['champ']] = array_sum(array_map(fn ($l) => (float) $l->{$col['champ']}, $lignes));
            }
        }
        return $totaux;
    }
}
