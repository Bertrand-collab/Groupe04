-- ============================================================
--  Projet « Factures & Devis » - ENSPY 2026-2027 - Groupe 04 NEXIS
--  01_schema.sql : STRUCTURE de la base (PostgreSQL 14+)
--  Tables, types, clés primaires, clés étrangères, unicité, valeurs par défaut.
--  Les contraintes de valeurs (CHECK) et les triggers sont dans 02_contraintes_triggers.sql.
--  Les vues et la procédure emettre_document sont dans 03_vues_procedures.sql.
--  Ordre d'exécution : 01, 02, 03, 04 (base vide : createdb factures_devis).
--  Montants en francs CFA : NUMERIC(14,0), sans centimes (EBD-04).
-- ============================================================

-- ------------------------------------------------------------
--  1. IDENTITÉ DE L'ENTREPRISE (RG-1, §4) : table de paramétrage à 1 ligne
-- ------------------------------------------------------------
CREATE TABLE entreprise (
  id_entreprise        INTEGER       NOT NULL DEFAULT 1,
  raison_sociale       VARCHAR(150)  NOT NULL,
  sigle                VARCHAR(20),
  forme_juridique      VARCHAR(30)   NOT NULL,
  capital              NUMERIC(15,0) NOT NULL,
  logo_svg             VARCHAR(255),
  logo_png             VARCHAR(255),
  cachet_png           VARCHAR(255),
  signature_png        VARCHAR(255),
  signataire_nom       VARCHAR(100)  NOT NULL,
  signataire_qualite   VARCHAR(100)  NOT NULL,
  slogan               VARCHAR(255),
  quartier             VARCHAR(100)  NOT NULL,
  ville                VARCHAR(100)  NOT NULL,
  boite_postale        VARCHAR(30),
  email                VARCHAR(150),
  site_web             VARCHAR(150),
  niu                  VARCHAR(40)   NOT NULL,
  rccm                 VARCHAR(40)   NOT NULL,
  validite_devis_jours SMALLINT      NOT NULL DEFAULT 30,
  delais               VARCHAR(255),
  modes_paiement       VARCHAR(255),
  penalites_retard     VARCHAR(255),
  CONSTRAINT pk_entreprise PRIMARY KEY (id_entreprise),
  CONSTRAINT uq_entreprise_raison UNIQUE (raison_sociale)
);

CREATE TABLE telephone (
  id_telephone  INTEGER     GENERATED ALWAYS AS IDENTITY,
  numero        VARCHAR(20) NOT NULL,
  id_entreprise INTEGER     NOT NULL,
  CONSTRAINT pk_telephone PRIMARY KEY (id_telephone),
  CONSTRAINT fk_telephone_entreprise FOREIGN KEY (id_entreprise)
    REFERENCES entreprise (id_entreprise) ON DELETE CASCADE
);

CREATE TABLE compte_paiement (
  id_compte     INTEGER      GENERATED ALWAYS AS IDENTITY,
  type_compte   VARCHAR(12)  NOT NULL,
  etablissement VARCHAR(100) NOT NULL,
  numero_compte VARCHAR(40)  NOT NULL,
  id_entreprise INTEGER      NOT NULL,
  CONSTRAINT pk_compte_paiement PRIMARY KEY (id_compte),
  CONSTRAINT fk_compte_entreprise FOREIGN KEY (id_entreprise)
    REFERENCES entreprise (id_entreprise) ON DELETE CASCADE
);

-- ------------------------------------------------------------
--  2. CLIENTS ET ADRESSES (RG-2, RG-3)
-- ------------------------------------------------------------
CREATE TABLE client (
  id_client   INTEGER      GENERATED ALWAYS AS IDENTITY,
  code_client VARCHAR(20)  NOT NULL,
  type_client VARCHAR(8)   NOT NULL,
  nom         VARCHAR(150) NOT NULL,
  niu         VARCHAR(40),
  telephone   VARCHAR(20),
  email       VARCHAR(150),
  CONSTRAINT pk_client PRIMARY KEY (id_client),
  CONSTRAINT uq_client_code UNIQUE (code_client)
);

CREATE TABLE adresse (
  id_adresse   INTEGER      GENERATED ALWAYS AS IDENTITY,
  type_adresse VARCHAR(18)  NOT NULL,
  quartier     VARCHAR(100) NOT NULL,
  ville        VARCHAR(100) NOT NULL,
  complement   VARCHAR(150),
  id_client    INTEGER      NOT NULL,
  CONSTRAINT pk_adresse PRIMARY KEY (id_adresse),
  CONSTRAINT fk_adresse_client FOREIGN KEY (id_client) REFERENCES client (id_client)
);

-- ------------------------------------------------------------
--  3. CATALOGUE : FAMILLE, UNITÉ, ARTICLE (RG-4, RG-5, RG-6)
-- ------------------------------------------------------------
CREATE TABLE famille (
  id_famille   INTEGER     GENERATED ALWAYS AS IDENTITY,
  code_famille VARCHAR(20) NOT NULL,
  libelle      VARCHAR(80) NOT NULL,
  type_famille VARCHAR(11) NOT NULL,
  CONSTRAINT pk_famille PRIMARY KEY (id_famille),
  CONSTRAINT uq_famille_code    UNIQUE (code_famille),
  CONSTRAINT uq_famille_libelle UNIQUE (libelle)
);

CREATE TABLE unite (
  id_unite   INTEGER     GENERATED ALWAYS AS IDENTITY,
  code_unite VARCHAR(5)  NOT NULL,
  libelle    VARCHAR(40) NOT NULL,
  CONSTRAINT pk_unite PRIMARY KEY (id_unite),
  CONSTRAINT uq_unite_code UNIQUE (code_unite)
);

CREATE TABLE article (
  id_article       INTEGER       GENERATED ALWAYS AS IDENTITY,
  reference        VARCHAR(30)   NOT NULL,
  designation      VARCHAR(200)  NOT NULL,
  prix_unitaire_ht NUMERIC(14,0) NOT NULL,
  actif            BOOLEAN       NOT NULL DEFAULT TRUE,
  id_famille       INTEGER       NOT NULL,
  id_unite         INTEGER       NOT NULL,
  CONSTRAINT pk_article PRIMARY KEY (id_article),
  CONSTRAINT uq_article_reference   UNIQUE (reference),
  CONSTRAINT uq_article_designation UNIQUE (designation),
  CONSTRAINT fk_article_famille FOREIGN KEY (id_famille) REFERENCES famille (id_famille),
  CONSTRAINT fk_article_unite   FOREIGN KEY (id_unite)   REFERENCES unite (id_unite)
);

-- ------------------------------------------------------------
--  4. TVA daté (RG-17) : on ajoute un taux, on n'en modifie jamais un
-- ------------------------------------------------------------
CREATE TABLE taux_tva (
  id_taux    INTEGER      GENERATED ALWAYS AS IDENTITY,
  taux       NUMERIC(5,2) NOT NULL,
  date_effet DATE         NOT NULL,
  CONSTRAINT pk_taux_tva PRIMARY KEY (id_taux),
  CONSTRAINT uq_taux_date UNIQUE (date_effet)
);

-- ------------------------------------------------------------
--  5. DOCUMENTS : DOCUMENT (parent) ; DEVIS, FACTURE, AVOIR (sous-types)
-- ------------------------------------------------------------
CREATE TABLE document (
  id_document            INTEGER       GENERATED ALWAYS AS IDENTITY,
  type_document          VARCHAR(7)    NOT NULL,
  numero                 VARCHAR(20),                       -- vide tant que non émis (RG-14)
  date_creation          DATE          NOT NULL DEFAULT CURRENT_DATE,
  date_emission          DATE,                              -- renseignée par emettre_document
  remise_type            VARCHAR(8),
  remise_valeur          NUMERIC(14,0) NOT NULL DEFAULT 0,
  motif_exoneration      VARCHAR(255),
  id_client              INTEGER       NOT NULL,
  id_adresse_facturation INTEGER       NOT NULL,
  id_adresse_execution   INTEGER,
  id_taux                INTEGER,                           -- vide si exonéré
  CONSTRAINT pk_document PRIMARY KEY (id_document),
  CONSTRAINT uq_document_numero UNIQUE (numero),
  CONSTRAINT fk_document_client   FOREIGN KEY (id_client)
    REFERENCES client (id_client),
  CONSTRAINT fk_document_adr_fact FOREIGN KEY (id_adresse_facturation)
    REFERENCES adresse (id_adresse),
  CONSTRAINT fk_document_adr_exec FOREIGN KEY (id_adresse_execution)
    REFERENCES adresse (id_adresse),
  CONSTRAINT fk_document_taux     FOREIGN KEY (id_taux)
    REFERENCES taux_tva (id_taux)
);

CREATE TABLE devis (
  id_document          INTEGER     NOT NULL,
  duree_validite_jours SMALLINT    NOT NULL DEFAULT 30,
  statut_devis         VARCHAR(9)  NOT NULL DEFAULT 'BROUILLON',
  CONSTRAINT pk_devis PRIMARY KEY (id_document),
  CONSTRAINT fk_devis_document FOREIGN KEY (id_document)
    REFERENCES document (id_document) ON DELETE CASCADE
);

CREATE TABLE facture (
  id_document      INTEGER     NOT NULL,
  statut_facture   VARCHAR(19) NOT NULL DEFAULT 'BROUILLON',
  id_devis_origine INTEGER,                                  -- devis converti (RG-13)
  CONSTRAINT pk_facture PRIMARY KEY (id_document),
  CONSTRAINT fk_facture_document FOREIGN KEY (id_document)
    REFERENCES document (id_document) ON DELETE CASCADE,
  CONSTRAINT fk_facture_devis_origine FOREIGN KEY (id_devis_origine)
    REFERENCES devis (id_document)
);

CREATE TABLE avoir (
  id_document         INTEGER      NOT NULL,
  motif               VARCHAR(255) NOT NULL,
  id_facture_corrigee INTEGER      NOT NULL,                 -- CORRIGER (RG-15)
  CONSTRAINT pk_avoir PRIMARY KEY (id_document),
  CONSTRAINT fk_avoir_document FOREIGN KEY (id_document)
    REFERENCES document (id_document) ON DELETE CASCADE,
  CONSTRAINT fk_avoir_facture_corrigee FOREIGN KEY (id_facture_corrigee)
    REFERENCES facture (id_document)
);

-- ------------------------------------------------------------
--  6. STRUCTURE DES DOCUMENTS : SECTION, LIGNE, LIGNE_MO (RG-8, RG-9, RG-10)
-- ------------------------------------------------------------
CREATE TABLE section (
  id_section   INTEGER      GENERATED ALWAYS AS IDENTITY,
  numero_ordre SMALLINT     NOT NULL,
  titre        VARCHAR(150) NOT NULL,
  id_document  INTEGER      NOT NULL,
  CONSTRAINT pk_section PRIMARY KEY (id_section),
  CONSTRAINT uq_section_ordre UNIQUE (id_document, numero_ordre),
  CONSTRAINT fk_section_document FOREIGN KEY (id_document)
    REFERENCES document (id_document) ON DELETE CASCADE
);

CREATE TABLE ligne (
  id_ligne               INTEGER       GENERATED ALWAYS AS IDENTITY,
  numero_ordre           SMALLINT      NOT NULL,
  quantite               NUMERIC(10,2),         -- vide pour une ligne de main-d'oeuvre
  prix_unitaire_applique NUMERIC(14,0) NOT NULL, -- copie figée à l'émission (RG-9)
  id_section             INTEGER       NOT NULL,
  id_article             INTEGER       NOT NULL,
  CONSTRAINT pk_ligne PRIMARY KEY (id_ligne),
  CONSTRAINT uq_ligne_ordre UNIQUE (id_section, numero_ordre),
  CONSTRAINT fk_ligne_section FOREIGN KEY (id_section)
    REFERENCES section (id_section) ON DELETE CASCADE,
  CONSTRAINT fk_ligne_article FOREIGN KEY (id_article)
    REFERENCES article (id_article)
);

CREATE TABLE ligne_mo (
  id_ligne     INTEGER      NOT NULL,
  nb_jours     NUMERIC(6,2) NOT NULL,
  nb_personnes SMALLINT     NOT NULL,
  CONSTRAINT pk_ligne_mo PRIMARY KEY (id_ligne),
  CONSTRAINT fk_ligne_mo_ligne FOREIGN KEY (id_ligne)
    REFERENCES ligne (id_ligne) ON DELETE CASCADE
);

-- ------------------------------------------------------------
--  7. RÈGLEMENTS (RG-18) : ils ne concernent que les factures
-- ------------------------------------------------------------
CREATE TABLE reglement (
  id_reglement   INTEGER       GENERATED ALWAYS AS IDENTITY,
  date_reglement DATE          NOT NULL,
  montant        NUMERIC(14,0) NOT NULL,
  mode_reglement VARCHAR(12)   NOT NULL,
  reference      VARCHAR(60),
  id_facture     INTEGER       NOT NULL,
  CONSTRAINT pk_reglement PRIMARY KEY (id_reglement),
  CONSTRAINT fk_reglement_facture FOREIGN KEY (id_facture)
    REFERENCES facture (id_document)
);

-- ------------------------------------------------------------
--  8. UTILISATEURS, JOURNAL (RG-19, RG-20) ET COMPTEUR (table physique, RG-14)
-- ------------------------------------------------------------
CREATE TABLE utilisateur (
  id_utilisateur    INTEGER      GENERATED ALWAYS AS IDENTITY,
  login             VARCHAR(50)  NOT NULL,
  mot_de_passe_hash VARCHAR(255) NOT NULL,
  nom_complet       VARCHAR(100) NOT NULL,
  role              VARCHAR(14)  NOT NULL,
  actif             BOOLEAN      NOT NULL DEFAULT TRUE,
  CONSTRAINT pk_utilisateur PRIMARY KEY (id_utilisateur),
  CONSTRAINT uq_utilisateur_login UNIQUE (login)
);

CREATE TABLE journal (
  id_journal     BIGINT      GENERATED ALWAYS AS IDENTITY,
  action         VARCHAR(11) NOT NULL,
  type_objet     VARCHAR(30) NOT NULL,
  id_objet       INTEGER     NOT NULL,        -- sans clé étrangère : la trace survit à l'objet
  date_heure     TIMESTAMP   NOT NULL DEFAULT CURRENT_TIMESTAMP,
  id_utilisateur INTEGER     NOT NULL,
  CONSTRAINT pk_journal PRIMARY KEY (id_journal),
  CONSTRAINT fk_journal_utilisateur FOREIGN KEY (id_utilisateur)
    REFERENCES utilisateur (id_utilisateur)
);

-- Pas une entité du domaine (D13) : table technique, uniquement au niveau physique.
CREATE TABLE compteur (
  type_document  VARCHAR(7) NOT NULL,
  annee          SMALLINT   NOT NULL,
  dernier_numero INTEGER    NOT NULL DEFAULT 0,
  CONSTRAINT pk_compteur PRIMARY KEY (type_document, annee)
);

-- PostgreSQL n'indexe pas automatiquement les clés étrangères
CREATE INDEX ix_adresse_client       ON adresse (id_client);
CREATE INDEX ix_article_famille      ON article (id_famille);
CREATE INDEX ix_document_client      ON document (id_client);
CREATE INDEX ix_facture_devis        ON facture (id_devis_origine);
CREATE INDEX ix_avoir_facture        ON avoir (id_facture_corrigee);
CREATE INDEX ix_ligne_article        ON ligne (id_article);
CREATE INDEX ix_reglement_facture    ON reglement (id_facture);
CREATE INDEX ix_journal_objet        ON journal (type_objet, id_objet);
