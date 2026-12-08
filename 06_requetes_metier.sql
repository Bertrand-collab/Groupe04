
--==============================================================================================
--05_requetes_metier.sql
--==============================================================================================

-- =============================================================================================
-- Projet « Factures & Devis » - ENSPY 2026-2027 - Groupe 04 - NEXIS GENERATION TECHNOLOGY
-- 05_requetes_metier.sql : DIX requêtes métier commentées (EBD-13)
--
-- Prérequis : 01_schema.sql, 02_contraintes_triggers.sql, 03_vues_fonctions.sql, 04_donnees_test.sql
-- Script en LECTURE SEULE (SELECT uniquement) dans les sections 1 à 10, donc rejouable à volonté.
-- Les annexes A et B (objets complémentaires, EXPLAIN) sont séparées et peuvent être déplacées
-- dans 02/03 si votre enseignant préfère.
--
-- Conventions de calcul, communes à toutes les requêtes :
--  * Un document « émis » est un document qui possède un numéro (RG-14) : les brouillons sont ignorés.
--  * Chiffre d'affaires (CA) = factures émises MOINS avoirs émis (RG-15). Une facture annulée par
--    avoir est donc neutralisée par son avoir, sans qu'il faille filtrer son statut.
--  * Les montants viennent des vues v_totaux_document, v_montant_ligne et v_solde_facture
--    (règles de calcul du §8 : arrondi half-up, TVA 19,25 %), jamais recalculés à la main.
--  * « Aujourd'hui » = CURRENT_DATE. Pour rejouer les résultats au jour du jeu d'essai, remplacer
--    CURRENT_DATE par DATE '2026-12-06'.
--  * Aucune concaténation de chaînes SQL : requêtes statiques, paramètres écrits en clair dans
--    une CTE (ou à passer en paramètres liés depuis l'application).
-- =============================================================================================


-- ---------------------------------------------------------------------------------------------
-- Q01. CA mensuel (HT et TTC) avec cumul sur l'année                          [EF-15, EBD-13]
-- Question métier : « Combien avons-nous facturé chaque mois, nets des avoirs ? »
-- Technique : CTE, FILTER, generate_series (affiche aussi les mois sans facture), fonction fenêtre.
-- ---------------------------------------------------------------------------------------------
WITH ca_docs AS (
    SELECT d.id_client, d.date_emission,
           CASE d.type_document WHEN 'FACTURE' THEN 1 ELSE -1 END AS signe,
           t.net_ht, t.total_ttc
    FROM document d
    JOIN v_totaux_document t ON t.id_document = d.id_document
    WHERE d.type_document IN ('FACTURE', 'AVOIR') AND d.numero IS NOT NULL
),
mois AS (
    SELECT generate_series(DATE_TRUNC('month', MIN(date_emission)),
                           DATE_TRUNC('month', CURRENT_DATE), INTERVAL '1 month')::date AS mois
    FROM ca_docs
)
SELECT TO_CHAR(m.mois, 'YYYY-MM')                                        AS mois,
       COUNT(c.*) FILTER (WHERE c.signe =  1)                            AS nb_factures,
       COUNT(c.*) FILTER (WHERE c.signe = -1)                            AS nb_avoirs,
       COALESCE(SUM(c.signe * c.net_ht), 0)                              AS ca_ht,
       COALESCE(SUM(c.signe * c.total_ttc), 0)                           AS ca_ttc,
       SUM(COALESCE(SUM(c.signe * c.net_ht), 0)) OVER (ORDER BY m.mois)  AS ca_ht_cumule
FROM mois m
LEFT JOIN ca_docs c ON DATE_TRUNC('month', c.date_emission)::date = m.mois
GROUP BY m.mois
ORDER BY m.mois;


-- ---------------------------------------------------------------------------------------------
-- Q02. CA HT par client et par mois                                                   [EBD-13]
-- Question métier : « Quel client nous a rapporté combien, mois par mois ? »
-- Technique : jointure client, agrégation sur deux axes (une ligne = un client sur un mois).
-- ---------------------------------------------------------------------------------------------
WITH ca_docs AS (
    SELECT d.id_client, d.date_emission,
           CASE d.type_document WHEN 'FACTURE' THEN 1 ELSE -1 END AS signe,
           t.net_ht
    FROM document d
    JOIN v_totaux_document t ON t.id_document = d.id_document
    WHERE d.type_document IN ('FACTURE', 'AVOIR') AND d.numero IS NOT NULL
)
SELECT c.code_client, c.nom,
       TO_CHAR(a.date_emission, 'YYYY-MM') AS mois,
       SUM(a.signe * a.net_ht)             AS ca_ht
FROM ca_docs a
JOIN client c ON c.id_client = a.id_client
GROUP BY c.id_client, c.code_client, c.nom, TO_CHAR(a.date_emission, 'YYYY-MM')
ORDER BY c.code_client, mois;


-- ---------------------------------------------------------------------------------------------
-- Q03. Top 5 des clients par CA TTC, avec leur part du total                     [EF-15]
-- Question métier : « Qui sont nos cinq meilleurs clients ? »
-- Technique : agrégation + fonction fenêtre sur l'agrégat (part en % du CA global).
-- ---------------------------------------------------------------------------------------------
WITH ca_docs AS (
    SELECT d.id_client,
           CASE d.type_document WHEN 'FACTURE' THEN 1 ELSE -1 END AS signe,
           t.total_ttc
    FROM document d
    JOIN v_totaux_document t ON t.id_document = d.id_document
    WHERE d.type_document IN ('FACTURE', 'AVOIR') AND d.numero IS NOT NULL
)
SELECT c.code_client, c.nom,
       SUM(a.signe * a.total_ttc) AS ca_ttc,
       ROUND(100.0 * SUM(a.signe * a.total_ttc) / SUM(SUM(a.signe * a.total_ttc)) OVER (), 1) AS part_ca_pct
FROM ca_docs a
JOIN client c ON c.id_client = a.id_client
GROUP BY c.id_client, c.code_client, c.nom
ORDER BY ca_ttc DESC, c.nom
LIMIT 5;


-- ---------------------------------------------------------------------------------------------
-- Q04. Articles les plus vendus (10 premiers)                                        [EBD-13]
-- Question métier : « Quels articles se vendent le mieux ? »
-- Règles : seules les lignes de factures émises et non annulées comptent. Pour une ligne de
--   main-d'œuvre (RG-10), la quantité vaut jours x personnes (ligne_mo) ; sinon c'est ligne.quantite.
--   Le montant vient de v_montant_ligne (avant remise globale du document, RG-16).
-- Remarque : on classe par quantité ; l'unité est affichée car jours et unités ne se comparent pas.
-- ---------------------------------------------------------------------------------------------
SELECT a.reference, a.designation, fa.libelle AS famille, u.code_unite AS unite,
       SUM(COALESCE(l.quantite, m.nb_jours * m.nb_personnes)) AS quantite_vendue,
       SUM(vl.montant_ligne)                                  AS ca_ht_brut,
       COUNT(DISTINCT vl.id_document)                         AS nb_factures
FROM v_montant_ligne vl
JOIN facture f     ON f.id_document  = vl.id_document
JOIN ligne l       ON l.id_ligne     = vl.id_ligne
JOIN article a     ON a.id_article   = l.id_article
JOIN famille fa    ON fa.id_famille  = a.id_famille
JOIN unite u       ON u.id_unite     = a.id_unite
LEFT JOIN ligne_mo m ON m.id_ligne   = l.id_ligne
WHERE f.statut_facture IN ('EMISE', 'PARTIELLEMENT_PAYEE', 'PAYEE')
GROUP BY a.id_article, a.reference, a.designation, fa.libelle, u.code_unite
ORDER BY quantite_vendue DESC, ca_ht_brut DESC
LIMIT 10;


-- ---------------------------------------------------------------------------------------------
-- Q05. Devis à relancer : envoyés depuis plus de 15 jours et encore valables     [EF-15, RG-11]
-- Question métier : « Quels devis sont sans réponse et méritent un appel commercial ? »
-- Règles : statut ENVOYE ; plus de 15 jours écoulés depuis l'émission ; date limite de validité
--   (émission + durée de validité, 30 jours par défaut) pas encore dépassée.
-- ---------------------------------------------------------------------------------------------
SELECT d.numero, c.code_client, c.nom, c.telephone,
       d.date_emission,
       d.date_emission + dv.duree_validite_jours AS date_limite,
       CURRENT_DATE - d.date_emission            AS jours_depuis_envoi,
       t.total_ttc
FROM devis dv
JOIN document d            ON d.id_document = dv.id_document
JOIN client c              ON c.id_client   = d.id_client
JOIN v_totaux_document t   ON t.id_document = d.id_document
WHERE dv.statut_devis = 'ENVOYE'
  AND CURRENT_DATE - d.date_emission > 15
  AND d.date_emission + dv.duree_validite_jours >= CURRENT_DATE
ORDER BY jours_depuis_envoi DESC;


-- ---------------------------------------------------------------------------------------------
-- Q06. Factures impayées échues, avec retard et pénalité de 5 %                  [EF-15, CGV 4]
-- Question métier : « Quelles factures sont en retard de paiement et que doit-on réclamer ? »
-- Hypothèse (à citer dans le rapport) : le schéma ne stocke pas de date d'échéance ; on la calcule
--   par convention = date d'émission + 30 jours (délai modifiable dans la CTE param).
-- Règles : statut EMISE ou PARTIELLEMENT_PAYEE, solde restant > 0, échéance dépassée ;
--   pénalité = 5 % du montant TTC impayé (conditions générales, article 4).
-- ---------------------------------------------------------------------------------------------
WITH param AS (SELECT 30 AS delai_paiement_jours)
SELECT d.numero, c.code_client, c.nom,
       d.date_emission,
       d.date_emission + p.delai_paiement_jours                AS echeance,
       CURRENT_DATE - (d.date_emission + p.delai_paiement_jours) AS jours_de_retard,
       s.total_ttc, s.total_regle, s.solde_restant,
       ROUND(s.solde_restant * 5 / 100, 0)                     AS penalite_5_pct
FROM facture f
JOIN document d          ON d.id_document = f.id_document
JOIN client c            ON c.id_client   = d.id_client
JOIN v_solde_facture s   ON s.id_document = f.id_document
CROSS JOIN param p
WHERE f.statut_facture IN ('EMISE', 'PARTIELLEMENT_PAYEE')
  AND s.solde_restant > 0
  AND d.date_emission + p.delai_paiement_jours < CURRENT_DATE
ORDER BY jours_de_retard DESC;


-- ---------------------------------------------------------------------------------------------
-- Q07. Taux de transformation devis -> facture                                       [EBD-13]
-- Question métier : « Quelle part de nos devis aboutit à une vente ? »
-- Définitions : base = devis émis (numérotés). Taux d'acceptation = devis ACCEPTE / émis.
--   Taux de transformation = devis ayant donné au moins une facture ÉMISE (RG-13) / émis.
--   Les deux sont aussi calculés en valeur (TTC), car un gros devis pèse plus qu'un petit.
-- ---------------------------------------------------------------------------------------------
WITH devis_emis AS (
    SELECT dv.id_document, dv.statut_devis, t.total_ttc,
           EXISTS (SELECT 1
                   FROM facture f
                   JOIN document df ON df.id_document = f.id_document
                   WHERE f.id_devis_origine = dv.id_document
                     AND df.numero IS NOT NULL) AS transforme
    FROM devis dv
    JOIN document d          ON d.id_document = dv.id_document
    JOIN v_totaux_document t ON t.id_document = dv.id_document
    WHERE d.numero IS NOT NULL
)
SELECT COUNT(*)                                                     AS devis_emis,
       COUNT(*) FILTER (WHERE statut_devis = 'ACCEPTE')             AS acceptes,
       COUNT(*) FILTER (WHERE transforme)                           AS transformes_en_facture,
       ROUND(100.0 * COUNT(*) FILTER (WHERE statut_devis = 'ACCEPTE') / COUNT(*), 1) AS taux_acceptation_pct,
       ROUND(100.0 * COUNT(*) FILTER (WHERE transforme) / COUNT(*), 1)               AS taux_transformation_pct,
       ROUND(100.0 * SUM(total_ttc) FILTER (WHERE transforme) / SUM(total_ttc), 1)   AS taux_transformation_valeur_pct
FROM devis_emis;


-- ---------------------------------------------------------------------------------------------
-- Q08. Créances par client : reste à payer sur les factures ouvertes                 [EBD-07]
-- Question métier : « Combien chaque client nous doit-il encore ? »
-- Règles : factures EMISE ou PARTIELLEMENT_PAYEE ; reste = TTC - règlements (vue v_solde_facture).
-- ---------------------------------------------------------------------------------------------
SELECT c.code_client, c.nom,
       COUNT(*)              AS factures_ouvertes,
       SUM(s.total_ttc)      AS total_facture_ttc,
       SUM(s.total_regle)    AS deja_regle,
       SUM(s.solde_restant)  AS reste_a_payer
FROM facture f
JOIN document d        ON d.id_document = f.id_document
JOIN client c          ON c.id_client   = d.id_client
JOIN v_solde_facture s ON s.id_document = f.id_document
WHERE f.statut_facture IN ('EMISE', 'PARTIELLEMENT_PAYEE')
GROUP BY c.id_client, c.code_client, c.nom
HAVING SUM(s.solde_restant) > 0
ORDER BY reste_a_payer DESC;


-- ---------------------------------------------------------------------------------------------
-- Q09. CA HT par famille d'articles, avec part du total                              [RG-6]
-- Question métier : « Quelles familles (matériel, réseau, prestations, main-d'œuvre...) font le CA ? »
-- Règles : lignes des factures émises non annulées ; montants avant remise globale (RG-16),
--   car la remise porte sur le document entier et n'est pas ventilée par famille.
-- ---------------------------------------------------------------------------------------------
SELECT fa.libelle AS famille, fa.type_famille,
       COUNT(DISTINCT vl.id_document)  AS nb_factures,
       SUM(vl.montant_ligne)           AS ca_ht_brut,
       ROUND(100.0 * SUM(vl.montant_ligne) / SUM(SUM(vl.montant_ligne)) OVER (), 1) AS part_pct
FROM v_montant_ligne vl
JOIN facture f   ON f.id_document = vl.id_document
JOIN ligne l     ON l.id_ligne    = vl.id_ligne
JOIN article a   ON a.id_article  = l.id_article
JOIN famille fa  ON fa.id_famille = a.id_famille
WHERE f.statut_facture IN ('EMISE', 'PARTIELLEMENT_PAYEE', 'PAYEE')
GROUP BY fa.id_famille, fa.libelle, fa.type_famille
ORDER BY ca_ht_brut DESC;


-- ---------------------------------------------------------------------------------------------
-- Q10. Répartition des règlements par mode de paiement                               [RG-18]
-- Question métier : « Comment nos clients paient-ils (espèces, virement, chèque, Mobile Money) ? »
-- Technique : agrégation + part en % par fonction fenêtre.
-- ---------------------------------------------------------------------------------------------
SELECT mode_reglement,
       COUNT(*)        AS nb_reglements,
       SUM(montant)    AS total_encaisse,
       ROUND(AVG(montant), 0) AS reglement_moyen,
       ROUND(100.0 * SUM(montant) / SUM(SUM(montant)) OVER (), 1) AS part_pct
FROM reglement
GROUP BY mode_reglement
ORDER BY total_encaisse DESC;


-- =============================================================================================
-- ANNEXE A : objets complémentaires pour satisfaire EBD-07 et EBD-09
-- (CREATE ... IF NOT EXISTS / OR REPLACE : rejouable. À déplacer dans 02/03 si vous préférez.)
-- =============================================================================================

-- A1. EBD-07 impose une vue nommée v_reste_a_payer ; le schéma contient v_solde_facture.
--     Cette vue d'alias évite de renommer l'existant (les requêtes Q06 et Q08 restent valables).
CREATE OR REPLACE VIEW v_reste_a_payer AS
SELECT id_document, total_ttc, total_regle, solde_restant AS reste_a_payer
FROM v_solde_facture;

-- A2. EBD-09 : au moins trois index NON triviaux (les index de clés étrangères existent déjà),
--     chacun justifié par une requête et son plan d'exécution (annexe B).
--     Index partiels : ils ne contiennent que les lignes utiles, donc petits et rapides.

-- Q01-Q03 : on ne lit que les factures/avoirs émis, filtrés puis regroupés par date d'émission.
CREATE INDEX IF NOT EXISTS ix_document_ca
    ON document (date_emission) INCLUDE (id_client)
    WHERE type_document IN ('FACTURE', 'AVOIR') AND numero IS NOT NULL;

-- Q06, Q08 : seules les factures ouvertes intéressent le suivi des impayés.
CREATE INDEX IF NOT EXISTS ix_facture_ouvertes
    ON facture (id_document)
    WHERE statut_facture IN ('EMISE', 'PARTIELLEMENT_PAYEE');

-- Q05 : seuls les devis ENVOYE sont à relancer.
CREATE INDEX IF NOT EXISTS ix_devis_a_relancer
    ON devis (id_document)
    WHERE statut_devis = 'ENVOYE';

-- EF-02 : recherche d'un client par nom, sans tenir compte de la casse.
CREATE INDEX IF NOT EXISTS ix_client_nom_lower
    ON client (LOWER(nom) text_pattern_ops);

ANALYZE;


-- =============================================================================================
-- ANNEXE B : plans d'exécution (EXPLAIN) justifiant les index de l'annexe A
-- À copier dans le rapport. Avec ~50 documents, PostgreSQL préfère un parcours séquentiel (une table
-- de quelques pages se lit d'un coup) : pour montrer que l'index est UTILISABLE, on désactive
-- temporairement le parcours séquentiel dans la session. Sur un volume réel, l'index est choisi seul.
-- =============================================================================================
SET enable_seqscan = off;

-- B1. Q01-Q03 : factures et avoirs émis sur une période  ->  ix_document_ca
EXPLAIN (ANALYZE, BUFFERS)
SELECT id_client, date_emission
FROM document
WHERE type_document IN ('FACTURE', 'AVOIR') AND numero IS NOT NULL
  AND date_emission BETWEEN DATE '2026-06-01' AND DATE '2026-06-30';

-- B2. Q06, Q08 : factures ouvertes  ->  ix_facture_ouvertes
EXPLAIN (ANALYZE, BUFFERS)
SELECT id_document FROM facture
WHERE statut_facture IN ('EMISE', 'PARTIELLEMENT_PAYEE');

-- B3. Q05 : devis à relancer  ->  ix_devis_a_relancer
EXPLAIN (ANALYZE, BUFFERS)
SELECT id_document FROM devis
WHERE statut_devis = 'ENVOYE';

-- B4. EF-02 : recherche d'un client par début de nom  ->  ix_client_nom_lower
EXPLAIN (ANALYZE, BUFFERS)
SELECT code_client, nom FROM client
WHERE LOWER(nom) LIKE 'pharmacie%';

RESET enable_seqscan;


-- =============================================================================================
-- BONUS EF-16 : export CSV des documents d'une période, pour le comptable (priorité S)
-- Commande psql (à lancer dans psql, pas dans pgAdmin) ; décommenter pour l'utiliser.
-- Le CSV est un export de sortie : les données métier restent dans PostgreSQL (règle 2).
-- =============================================================================================
-- \copy (SELECT d.numero, d.type_document, d.date_emission, c.code_client, c.nom, t.total_brut_ht, t.montant_remise, t.net_ht, t.montant_tva, t.total_ttc FROM document d JOIN client c ON c.id_client = d.id_client JOIN v_totaux_document t ON t.id_document = d.id_document WHERE d.numero IS NOT NULL AND d.date_emission BETWEEN DATE '2026-01-01' AND DATE '2026-12-31' ORDER BY d.numero) TO 'export_documents_2026.csv' WITH (FORMAT csv, HEADER true)
