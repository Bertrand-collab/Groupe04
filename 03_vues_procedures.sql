-- ============================================================
--  03_vues_procedures.sql : attributs calculés (nature C) et émission
--  À exécuter après 02_contraintes_triggers.sql.
--  Aucun total n'est stocké ni recalculé en PHP : l'application lit ces vues.
-- ============================================================

-- Montant d'une ligne (RG-9, RG-10), arrondi au franc CFA
CREATE VIEW v_montant_ligne AS
SELECT l.id_ligne, s.id_section, s.id_document,
       ROUND(CASE WHEN m.id_ligne IS NOT NULL                              -- main-d'oeuvre
                  THEN m.nb_jours * m.nb_personnes * l.prix_unitaire_applique
                  ELSE l.quantite * l.prix_unitaire_applique END, 0)::NUMERIC(14,0) AS montant_ligne
FROM ligne l
JOIN section s       ON s.id_section = l.id_section
LEFT JOIN ligne_mo m ON m.id_ligne   = l.id_ligne;

-- Sous-total d'une section (RG-8)
CREATE VIEW v_sous_total_section AS
SELECT s.id_section, s.id_document,
       COALESCE(SUM(ml.montant_ligne), 0)::NUMERIC(14,0) AS sous_total_section
FROM section s
LEFT JOIN v_montant_ligne ml ON ml.id_section = s.id_section
GROUP BY s.id_section, s.id_document;

-- Totaux d'un document : total brut, remise, net, TVA, TTC (RG-8, RG-16, RG-17)
CREATE VIEW v_totaux_document AS
WITH brut AS (
  SELECT d.id_document,
         COALESCE((SELECT SUM(st.sous_total_section) FROM v_sous_total_section st
                    WHERE st.id_document = d.id_document), 0) AS total_brut_ht
  FROM document d
), base AS (
  SELECT d.id_document, b.total_brut_ht,
         CASE d.remise_type
              WHEN 'POURCENT' THEN ROUND(b.total_brut_ht * d.remise_valeur / 100, 0)
              WHEN 'MONTANT'  THEN d.remise_valeur
              ELSE 0 END AS montant_remise,
         COALESCE(t.taux, 0) AS taux
  FROM document d
  JOIN brut b ON b.id_document = d.id_document
  LEFT JOIN taux_tva t ON t.id_taux = d.id_taux
)
SELECT id_document,
       total_brut_ht::NUMERIC(14,0)                                          AS total_brut_ht,
       montant_remise::NUMERIC(14,0)                                         AS montant_remise,
       (total_brut_ht - montant_remise)::NUMERIC(14,0)                       AS net_ht,
       ROUND((total_brut_ht - montant_remise) * taux / 100, 0)::NUMERIC(14,0) AS montant_tva,
       ((total_brut_ht - montant_remise)
         + ROUND((total_brut_ht - montant_remise) * taux / 100, 0))::NUMERIC(14,0) AS total_ttc
FROM base;

-- Total réglé et solde restant d'une facture (RG-18)
CREATE VIEW v_solde_facture AS
SELECT f.id_document, t.total_ttc,
       COALESCE(SUM(r.montant), 0)::NUMERIC(14,0)                AS total_regle,
       (t.total_ttc - COALESCE(SUM(r.montant), 0))::NUMERIC(14,0) AS solde_restant
FROM facture f
JOIN v_totaux_document t ON t.id_document = f.id_document
LEFT JOIN reglement r    ON r.id_facture  = f.id_document
GROUP BY f.id_document, t.total_ttc;

-- ------------------------------------------------------------
--  Émission d'un document (RG-14, RG-15, RG-16)
--  Usage (dans une transaction) : CALL emettre_document(42);
--  - vérifie que le document peut être émis ;
--  - attribue le numéro unique, séquentiel et sans trou, par type et par année ;
--  - renseigne date_emission ;
--  - passe le statut : devis -> ENVOYE ; facture -> EMISE ;
--    avoir -> la facture corrigée devient ANNULEE_PAR_AVOIR.
-- ------------------------------------------------------------
CREATE PROCEDURE emettre_document(p_id_document INTEGER)
LANGUAGE plpgsql AS $$
DECLARE
  v_type    VARCHAR(7);
  v_numero  VARCHAR(20);
  v_annee   SMALLINT;
  v_n       INTEGER;
  v_brut    NUMERIC;
  v_remise  NUMERIC;
BEGIN
  SELECT type_document, numero INTO v_type, v_numero
    FROM document WHERE id_document = p_id_document FOR UPDATE;
  IF NOT FOUND THEN
    RAISE EXCEPTION 'Document % introuvable', p_id_document;
  END IF;
  IF v_numero IS NOT NULL THEN
    RAISE EXCEPTION 'Le document % est deja emis (%)', p_id_document, v_numero;
  END IF;

  IF NOT EXISTS (SELECT 1 FROM v_montant_ligne WHERE id_document = p_id_document) THEN
    RAISE EXCEPTION 'Un document sans ligne ne peut pas etre emis';
  END IF;

  IF EXISTS (SELECT 1 FROM ligne l
               JOIN section s ON s.id_section = l.id_section
               JOIN article a ON a.id_article = l.id_article
               JOIN famille f ON f.id_famille = a.id_famille
              WHERE s.id_document = p_id_document AND f.type_famille = 'MAIN_OEUVRE'
                AND NOT EXISTS (SELECT 1 FROM ligne_mo m WHERE m.id_ligne = l.id_ligne)) THEN
    RAISE EXCEPTION 'Une ligne de main-d''oeuvre n''a pas son detail jours x personnes';
  END IF;

  SELECT total_brut_ht, montant_remise INTO v_brut, v_remise
    FROM v_totaux_document WHERE id_document = p_id_document;
  IF v_remise > v_brut THEN                                           -- RG-16
    RAISE EXCEPTION 'La remise (%) depasse le total brut HT (%)', v_remise, v_brut;
  END IF;

  -- numérotation sans trou : l'INSERT ... ON CONFLICT verrouille la ligne du compteur
  v_annee := EXTRACT(YEAR FROM CURRENT_DATE);
  INSERT INTO compteur (type_document, annee, dernier_numero)
       VALUES (v_type, v_annee, 1)
  ON CONFLICT (type_document, annee)
       DO UPDATE SET dernier_numero = compteur.dernier_numero + 1
  RETURNING dernier_numero INTO v_n;

  v_numero := CASE v_type WHEN 'DEVIS' THEN 'DEV' WHEN 'FACTURE' THEN 'FAC' ELSE 'AV' END
              || '-' || v_annee || '-' || LPAD(v_n::TEXT, 4, '0');

  UPDATE document SET numero = v_numero, date_emission = CURRENT_DATE
   WHERE id_document = p_id_document;

  IF v_type = 'DEVIS' THEN
    UPDATE devis SET statut_devis = 'ENVOYE' WHERE id_document = p_id_document;
  ELSIF v_type = 'FACTURE' THEN
    UPDATE facture SET statut_facture = 'EMISE' WHERE id_document = p_id_document;
  ELSE
    UPDATE facture SET statut_facture = 'ANNULEE_PAR_AVOIR'
     WHERE id_document = (SELECT id_facture_corrigee FROM avoir WHERE id_document = p_id_document);
  END IF;
END $$;
