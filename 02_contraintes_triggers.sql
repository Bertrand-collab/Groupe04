-- ============================================================
--  02_contraintes_triggers.sql : règles de gestion portées par la base
--  Partie A : contraintes CHECK nommées (une table à la fois, sans regarder les autres)
--  Partie B : triggers (règles qui consultent plusieurs tables)
--  À exécuter après 01_schema.sql.
-- ============================================================

-- ------------------------------------------------------------
--  A. CONTRAINTES CHECK NOMMÉES
-- ------------------------------------------------------------
-- Entreprise (RG-1, §4)
ALTER TABLE entreprise ADD CONSTRAINT ck_entreprise_unique   CHECK (id_entreprise = 1);
ALTER TABLE entreprise ADD CONSTRAINT ck_entreprise_capital  CHECK (capital >= 0);
ALTER TABLE entreprise ADD CONSTRAINT ck_entreprise_validite CHECK (validite_devis_jours > 0);
ALTER TABLE telephone  ADD CONSTRAINT ck_telephone_format    -- +237 6XX XX XX XX
  CHECK (numero ~ '^[+]237 6[0-9]{2}( [0-9]{2}){3}$');
ALTER TABLE compte_paiement ADD CONSTRAINT ck_compte_type
  CHECK (type_compte IN ('BANQUE','MOBILE_MONEY'));

-- Clients et adresses (RG-2, RG-3)
ALTER TABLE client ADD CONSTRAINT ck_client_type CHECK (type_client IN ('PHYSIQUE','MORALE'));
ALTER TABLE client ADD CONSTRAINT ck_client_niu  CHECK (type_client = 'PHYSIQUE' OR niu IS NOT NULL);
ALTER TABLE adresse ADD CONSTRAINT ck_adresse_type
  CHECK (type_adresse IN ('FACTURATION','CHANTIER_LIVRAISON'));

-- Catalogue et TVA (RG-4, RG-6, RG-17)
ALTER TABLE famille ADD CONSTRAINT ck_famille_type
  CHECK (type_famille IN ('FOURNITURE','PRESTATION','MAIN_OEUVRE'));
ALTER TABLE article  ADD CONSTRAINT ck_article_prix CHECK (prix_unitaire_ht > 0);
ALTER TABLE taux_tva ADD CONSTRAINT ck_taux_plage   CHECK (taux BETWEEN 0 AND 100);

-- Documents (RG-7, RG-11, RG-12, RG-14, RG-16, RG-17)
ALTER TABLE document ADD CONSTRAINT ck_document_type
  CHECK (type_document IN ('DEVIS','FACTURE','AVOIR'));
ALTER TABLE document ADD CONSTRAINT ck_document_numero            -- format selon le type (RG-14)
  CHECK (numero IS NULL
    OR (type_document = 'DEVIS'   AND numero ~ '^DEV-[0-9]{4}-[0-9]{4}$')
    OR (type_document = 'FACTURE' AND numero ~ '^FAC-[0-9]{4}-[0-9]{4}$')
    OR (type_document = 'AVOIR'   AND numero ~ '^AV-[0-9]{4}-[0-9]{4}$'));
ALTER TABLE document ADD CONSTRAINT ck_document_emission          -- numéro et date vont ensemble
  CHECK ((numero IS NULL) = (date_emission IS NULL));
ALTER TABLE document ADD CONSTRAINT ck_document_numero_annee      -- l'année du numéro = année d'émission
  CHECK (numero IS NULL OR date_emission IS NULL
         OR split_part(numero, '-', 2) = TO_CHAR(date_emission, 'YYYY'));
ALTER TABLE document ADD CONSTRAINT ck_document_dates
  CHECK (date_emission IS NULL OR date_emission >= date_creation);
ALTER TABLE document ADD CONSTRAINT ck_document_remise            -- RG-16
  CHECK ((remise_type IS NULL AND remise_valeur = 0)
      OR (remise_type IS NOT NULL AND remise_type IN ('POURCENT','MONTANT')
          AND remise_valeur >= 0
          AND (remise_type <> 'POURCENT' OR remise_valeur <= 100)));
ALTER TABLE document ADD CONSTRAINT ck_document_tva               -- RG-17 : un taux OU un motif
  CHECK ((id_taux IS NOT NULL AND motif_exoneration IS NULL)
      OR (id_taux IS NULL     AND motif_exoneration IS NOT NULL));
ALTER TABLE devis ADD CONSTRAINT ck_devis_validite CHECK (duree_validite_jours > 0);
ALTER TABLE devis ADD CONSTRAINT ck_devis_statut                  -- RG-11
  CHECK (statut_devis IN ('BROUILLON','ENVOYE','ACCEPTE','REFUSE','EXPIRE'));
ALTER TABLE facture ADD CONSTRAINT ck_facture_statut              -- RG-12
  CHECK (statut_facture IN ('BROUILLON','EMISE','PARTIELLEMENT_PAYEE','PAYEE','ANNULEE_PAR_AVOIR'));
ALTER TABLE avoir ADD CONSTRAINT ck_avoir_motif CHECK (LENGTH(TRIM(motif)) > 0);

-- Sections et lignes (RG-8, RG-9, RG-10)
ALTER TABLE section ADD CONSTRAINT ck_section_ordre CHECK (numero_ordre > 0);
ALTER TABLE ligne   ADD CONSTRAINT ck_ligne_ordre   CHECK (numero_ordre > 0);
ALTER TABLE ligne   ADD CONSTRAINT ck_ligne_quantite
  CHECK (quantite IS NULL OR quantite > 0);                       -- (vide : main-d'oeuvre, cf. trigger)
ALTER TABLE ligne   ADD CONSTRAINT ck_ligne_prix    CHECK (prix_unitaire_applique > 0);
ALTER TABLE ligne_mo ADD CONSTRAINT ck_ligne_mo_jours      CHECK (nb_jours > 0);
ALTER TABLE ligne_mo ADD CONSTRAINT ck_ligne_mo_personnes  CHECK (nb_personnes > 0);

-- Règlements, utilisateurs, journal, compteur (RG-14, RG-18, RG-19, RG-20)
ALTER TABLE reglement ADD CONSTRAINT ck_reglement_montant CHECK (montant > 0);
ALTER TABLE reglement ADD CONSTRAINT ck_reglement_mode
  CHECK (mode_reglement IN ('ESPECES','VIREMENT','CHEQUE','MOBILE_MONEY'));
ALTER TABLE utilisateur ADD CONSTRAINT ck_utilisateur_role
  CHECK (role IN ('ADMINISTRATEUR','COMMERCIAL','COMPTABLE'));
ALTER TABLE journal ADD CONSTRAINT ck_journal_action
  CHECK (action IN ('CREATION','EMISSION','ANNULATION','SUPPRESSION'));
ALTER TABLE compteur ADD CONSTRAINT ck_compteur_type
  CHECK (type_document IN ('DEVIS','FACTURE','AVOIR'));

-- ------------------------------------------------------------
--  B. TRIGGERS
-- ------------------------------------------------------------

-- RG-3 / RG-7 : les adresses d'un document appartiennent à son client
CREATE FUNCTION fn_document_adresses() RETURNS trigger AS $$
BEGIN
  IF (SELECT id_client FROM adresse WHERE id_adresse = NEW.id_adresse_facturation)
       <> NEW.id_client THEN
    RAISE EXCEPTION 'Adresse de facturation : elle n''appartient pas au client du document';
  END IF;
  IF NEW.id_adresse_execution IS NOT NULL
     AND (SELECT id_client FROM adresse WHERE id_adresse = NEW.id_adresse_execution)
           <> NEW.id_client THEN
    RAISE EXCEPTION 'Lieu d''execution : il n''appartient pas au client du document';
  END IF;
  RETURN NEW;
END $$ LANGUAGE plpgsql;

CREATE TRIGGER trg_document_adresses
  BEFORE INSERT OR UPDATE ON document
  FOR EACH ROW EXECUTE FUNCTION fn_document_adresses();

-- Héritage : un sous-type (devis, facture, avoir) correspond au type de son document
CREATE FUNCTION fn_sous_type_coherent() RETURNS trigger AS $$
DECLARE v_attendu VARCHAR(7); v_type VARCHAR(7);
BEGIN
  v_attendu := CASE TG_TABLE_NAME WHEN 'devis' THEN 'DEVIS'
                                  WHEN 'facture' THEN 'FACTURE' ELSE 'AVOIR' END;
  SELECT type_document INTO v_type FROM document WHERE id_document = NEW.id_document;
  IF v_type IS DISTINCT FROM v_attendu THEN
    RAISE EXCEPTION 'Le document % est de type %, pas %', NEW.id_document, v_type, v_attendu;
  END IF;
  RETURN NEW;
END $$ LANGUAGE plpgsql;

CREATE TRIGGER trg_devis_type   BEFORE INSERT ON devis
  FOR EACH ROW EXECUTE FUNCTION fn_sous_type_coherent();
CREATE TRIGGER trg_facture_type BEFORE INSERT ON facture
  FOR EACH ROW EXECUTE FUNCTION fn_sous_type_coherent();
CREATE TRIGGER trg_avoir_type   BEFORE INSERT ON avoir
  FOR EACH ROW EXECUTE FUNCTION fn_sous_type_coherent();

-- RG-13 : seul un devis ACCEPTE se convertit en facture
CREATE FUNCTION fn_facture_devis_accepte() RETURNS trigger AS $$
BEGIN
  IF NEW.id_devis_origine IS NOT NULL
     AND (SELECT statut_devis FROM devis WHERE id_document = NEW.id_devis_origine) <> 'ACCEPTE' THEN
    RAISE EXCEPTION 'Seul un devis ACCEPTE peut etre converti en facture';
  END IF;
  RETURN NEW;
END $$ LANGUAGE plpgsql;

CREATE TRIGGER trg_facture_devis
  BEFORE INSERT OR UPDATE OF id_devis_origine ON facture
  FOR EACH ROW EXECUTE FUNCTION fn_facture_devis_accepte();

-- RG-15 : un avoir corrige une facture ÉMISE du même client
CREATE FUNCTION fn_avoir_corrige() RETURNS trigger AS $$
BEGIN
  IF (SELECT statut_facture FROM facture WHERE id_document = NEW.id_facture_corrigee) = 'BROUILLON' THEN
    RAISE EXCEPTION 'Un avoir ne peut corriger qu''une facture emise';
  END IF;
  IF (SELECT id_client FROM document WHERE id_document = NEW.id_document)
       <> (SELECT id_client FROM document WHERE id_document = NEW.id_facture_corrigee) THEN
    RAISE EXCEPTION 'L''avoir et la facture corrigee doivent concerner le meme client';
  END IF;
  RETURN NEW;
END $$ LANGUAGE plpgsql;

CREATE TRIGGER trg_avoir_corrige
  BEFORE INSERT OR UPDATE OF id_facture_corrigee ON avoir
  FOR EACH ROW EXECUTE FUNCTION fn_avoir_corrige();

-- RG-9 / RG-10 : quantité vide pour une ligne de main-d'oeuvre, obligatoire sinon
CREATE FUNCTION fn_ligne_quantite_mo() RETURNS trigger AS $$
DECLARE v_type VARCHAR(11);
BEGIN
  SELECT f.type_famille INTO v_type
    FROM article a JOIN famille f ON f.id_famille = a.id_famille
   WHERE a.id_article = NEW.id_article;
  IF v_type = 'MAIN_OEUVRE' AND NEW.quantite IS NOT NULL THEN
    RAISE EXCEPTION 'Ligne de main-d''oeuvre : la quantite doit rester vide (jours x personnes dans LIGNE_MO)';
  END IF;
  IF v_type <> 'MAIN_OEUVRE' THEN
    IF NEW.quantite IS NULL THEN
      RAISE EXCEPTION 'La quantite est obligatoire pour une fourniture ou une prestation';
    END IF;
    IF EXISTS (SELECT 1 FROM ligne_mo WHERE id_ligne = NEW.id_ligne) THEN
      RAISE EXCEPTION 'Cette ligne a un detail de main-d''oeuvre : son article doit rester de main-d''oeuvre';
    END IF;
  END IF;
  RETURN NEW;
END $$ LANGUAGE plpgsql;

CREATE TRIGGER trg_ligne_quantite_mo
  BEFORE INSERT OR UPDATE ON ligne
  FOR EACH ROW EXECUTE FUNCTION fn_ligne_quantite_mo();

CREATE FUNCTION fn_ligne_mo_coherent() RETURNS trigger AS $$
DECLARE v_type VARCHAR(11); v_quantite NUMERIC;
BEGIN
  SELECT f.type_famille, l.quantite INTO v_type, v_quantite
    FROM ligne l
    JOIN article a ON a.id_article = l.id_article
    JOIN famille f ON f.id_famille = a.id_famille
   WHERE l.id_ligne = NEW.id_ligne;
  IF v_type <> 'MAIN_OEUVRE' THEN
    RAISE EXCEPTION 'Le detail jours x personnes ne s''applique qu''a une ligne de main-d''oeuvre';
  END IF;
  IF v_quantite IS NOT NULL THEN
    RAISE EXCEPTION 'Ligne de main-d''oeuvre : la quantite doit rester vide';
  END IF;
  RETURN NEW;
END $$ LANGUAGE plpgsql;

CREATE TRIGGER trg_ligne_mo_coherent
  BEFORE INSERT OR UPDATE ON ligne_mo
  FOR EACH ROW EXECUTE FUNCTION fn_ligne_mo_coherent();

-- RG-15 : immuabilité. Un document est « figé » quand sa facture est émise
-- ou quand son avoir a reçu une date d'émission.
CREATE FUNCTION document_fige(p_id_document INTEGER) RETURNS BOOLEAN AS $$
  SELECT EXISTS (SELECT 1 FROM facture
                  WHERE id_document = p_id_document AND statut_facture <> 'BROUILLON')
      OR EXISTS (SELECT 1 FROM avoir a JOIN document d ON d.id_document = a.id_document
                  WHERE a.id_document = p_id_document AND d.date_emission IS NOT NULL);
$$ LANGUAGE sql STABLE;

CREATE FUNCTION fn_immuable_document() RETURNS trigger AS $$
BEGIN
  IF document_fige(OLD.id_document) THEN
    RAISE EXCEPTION 'Document emis : modification interdite, passer par un avoir (RG-15)';
  END IF;
  RETURN CASE WHEN TG_OP = 'DELETE' THEN OLD ELSE NEW END;
END $$ LANGUAGE plpgsql;

CREATE TRIGGER trg_immuable_document
  BEFORE UPDATE OR DELETE ON document
  FOR EACH ROW EXECUTE FUNCTION fn_immuable_document();

CREATE FUNCTION fn_immuable_facture() RETURNS trigger AS $$
BEGIN
  IF TG_OP = 'DELETE' THEN
    IF OLD.statut_facture <> 'BROUILLON' THEN
      RAISE EXCEPTION 'Facture emise : suppression interdite (RG-15)';
    END IF;
    RETURN OLD;
  END IF;
  IF OLD.statut_facture <> 'BROUILLON' THEN
    IF NEW.statut_facture = 'BROUILLON' THEN
      RAISE EXCEPTION 'Une facture emise ne peut pas redevenir brouillon (RG-15)';
    END IF;
    IF NEW.id_devis_origine IS DISTINCT FROM OLD.id_devis_origine THEN
      RAISE EXCEPTION 'Facture emise : le devis d''origine ne peut plus changer (RG-15)';
    END IF;
  END IF;
  RETURN NEW;
END $$ LANGUAGE plpgsql;

CREATE TRIGGER trg_immuable_facture
  BEFORE UPDATE OR DELETE ON facture
  FOR EACH ROW EXECUTE FUNCTION fn_immuable_facture();

CREATE FUNCTION fn_immuable_avoir() RETURNS trigger AS $$
BEGIN
  IF document_fige(OLD.id_document) THEN
    RAISE EXCEPTION 'Avoir emis : modification interdite (RG-15)';
  END IF;
  RETURN CASE WHEN TG_OP = 'DELETE' THEN OLD ELSE NEW END;
END $$ LANGUAGE plpgsql;

CREATE TRIGGER trg_immuable_avoir
  BEFORE UPDATE OR DELETE ON avoir
  FOR EACH ROW EXECUTE FUNCTION fn_immuable_avoir();

CREATE FUNCTION fn_immuable_section() RETURNS trigger AS $$
BEGIN
  IF TG_OP <> 'DELETE' AND document_fige(NEW.id_document) THEN
    RAISE EXCEPTION 'Document emis : ajout ou modification de section interdit (RG-15)';
  END IF;
  IF TG_OP <> 'INSERT' AND document_fige(OLD.id_document) THEN
    RAISE EXCEPTION 'Document emis : modification ou suppression de section interdite (RG-15)';
  END IF;
  RETURN CASE WHEN TG_OP = 'DELETE' THEN OLD ELSE NEW END;
END $$ LANGUAGE plpgsql;

CREATE TRIGGER trg_immuable_section
  BEFORE INSERT OR UPDATE OR DELETE ON section
  FOR EACH ROW EXECUTE FUNCTION fn_immuable_section();

CREATE FUNCTION fn_immuable_ligne() RETURNS trigger AS $$
BEGIN
  IF TG_OP <> 'DELETE' AND document_fige(
       (SELECT id_document FROM section WHERE id_section = NEW.id_section)) THEN
    RAISE EXCEPTION 'Document emis : ajout ou modification de ligne interdit (RG-15)';
  END IF;
  IF TG_OP <> 'INSERT' AND document_fige(
       (SELECT id_document FROM section WHERE id_section = OLD.id_section)) THEN
    RAISE EXCEPTION 'Document emis : modification ou suppression de ligne interdite (RG-15)';
  END IF;
  RETURN CASE WHEN TG_OP = 'DELETE' THEN OLD ELSE NEW END;
END $$ LANGUAGE plpgsql;

CREATE TRIGGER trg_immuable_ligne
  BEFORE INSERT OR UPDATE OR DELETE ON ligne
  FOR EACH ROW EXECUTE FUNCTION fn_immuable_ligne();

CREATE FUNCTION fn_immuable_ligne_mo() RETURNS trigger AS $$
DECLARE v_id_ligne INTEGER;
BEGIN
  v_id_ligne := CASE WHEN TG_OP = 'DELETE' THEN OLD.id_ligne ELSE NEW.id_ligne END;
  IF document_fige((SELECT s.id_document FROM ligne l
                      JOIN section s ON s.id_section = l.id_section
                     WHERE l.id_ligne = v_id_ligne)) THEN
    RAISE EXCEPTION 'Document emis : le detail de main-d''oeuvre ne peut plus changer (RG-15)';
  END IF;
  RETURN CASE WHEN TG_OP = 'DELETE' THEN OLD ELSE NEW END;
END $$ LANGUAGE plpgsql;

CREATE TRIGGER trg_immuable_ligne_mo
  BEFORE INSERT OR UPDATE OR DELETE ON ligne_mo
  FOR EACH ROW EXECUTE FUNCTION fn_immuable_ligne_mo();

-- RG-18 : la somme des règlements d'une facture ne dépasse pas son total TTC
CREATE FUNCTION fn_reglement_plafond() RETURNS trigger AS $$
DECLARE v_ttc NUMERIC; v_deja NUMERIC;
BEGIN
  SELECT total_ttc INTO v_ttc FROM v_totaux_document WHERE id_document = NEW.id_facture;
  SELECT COALESCE(SUM(montant), 0) INTO v_deja FROM reglement
   WHERE id_facture = NEW.id_facture
     AND (TG_OP = 'INSERT' OR id_reglement <> NEW.id_reglement);
  IF v_deja + NEW.montant > v_ttc THEN
    RAISE EXCEPTION 'Reglement refuse : la somme des reglements (%) depasserait le total TTC (%)',
                    v_deja + NEW.montant, v_ttc;
  END IF;
  RETURN NEW;
END $$ LANGUAGE plpgsql;

CREATE TRIGGER trg_reglement_plafond
  BEFORE INSERT OR UPDATE ON reglement
  FOR EACH ROW EXECUTE FUNCTION fn_reglement_plafond();
