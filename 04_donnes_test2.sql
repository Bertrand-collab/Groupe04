
--============================================================================================
--
-- DEVIS: CT-01 DU RAPPORT
--
--============================================================================================

--Etape1: On prépare les données de la base
--1. On vérifie ce qu'on a déjà 
SELECT *FROM entreprise;
SELECT *FROM client;
SELECT *FROM article;

--Puisque c'est  vide on va remplir avec ces données
-- Entreprise NEXIS
INSERT INTO entreprise(raison_sociale,forme_juridique,capital,signataire_nom,signataire_qualite,sigle,niu,rccm,ville,quartier,email)
VALUES ('NEXIS GENERATION TECHNOLOGY','SARL',1000000000000,'NEMPA','SFG','N*GT','M123456789','RC/YAO/2026/B/1234','Yaoundé','Quartier Bastos','contact@nexis.cm') --Données aléatoires juste pour remplir la table entreprise. Plutard on remplira proprement avec les infos de l'entreprise
ON CONFLICT DO NOTHING;

--Client de test
INSERT INTO client(code_client,nom,type_client,niu,telephone,email)
VALUES ('CLI-001','M. Kamga - Bâtiment moderne','MORALE','M987654321','+237 699 11 22 33','kamga@gmail.com')
ON CONFLICT DO NOTHING;

--Adresse du client 
INSERT INTO adresse(type_adresse,quartier,ville,complement,id_client)
VALUES('FACTURATION','Bastos Rue 123','Yaoundé','R-A-S',(SELECT id_client FROM client WHERE code_client='CLI-001'))
ON CONFLICT DO NOTHING;

--Articles de test
INSERT INTO article(reference,designation,prix_unitaire_ht,actif,id_famille,id_unite)
VALUES
('CAB-001','Câble électrique 3x2.5',10000,TRUE,1,1),
('DISJ-001','Disjoncteur 32A',26500,TRUE,3,2)
ON CONFLICT (id_article) DO NOTHING;


SELECT *FROM article;



--Etape2: On crée le devis CT-01 
DO $$
DECLARE
    v_client INT;
	v_adr INT;
	v_doc INT;
	v_sec INT;
BEGIN
     --1. On retrouve ton client Kamga
	 SELECT id_client INTO v_client FROM client WHERE code_client = 'CLI-001' LIMIT 1;

	 --2. On retrouve son adresse
	 SELECT id_adresse INTO v_adr FROM adresse WHERE id_client = v_client LIMIT 1;

	 --3. On crée le DOCUMENT,  et PostgreSQL nous donne son vrai numero dans v_doc
	 INSERT INTO document (type_document ,id_client,id_adresse_facturation,date_creation,id_taux)
	 VALUES('DEVIS',v_client,v_adr,CURRENT_DATE,1)
	 RETURNING id_document INTO v_doc;


	 --4. On crée la SECTION avec ce vrai numero
	 INSERT INTO section(titre,numero_ordre,id_document)
	 VALUES('Fournitures',1,v_doc)
	 RETURNING id_section INTO v_sec;


	 --5. Ligne 1: 10 x 26 500 = 265 000
	 INSERT INTO ligne(id_section,id_article,quantite,prix_unitaire_applique,numero_ordre)
	 VALUES(v_sec,(SELECT id_article FROM article WHERE reference = 'DISJ-001'),10,26500,2);

	 --6. Ligne 2: 50 x 10 000 = 500 000
	 INSERT INTO ligne(id_section,id_article,quantite,prix_unitaire_applique,numero_ordre)
	 VALUES(v_sec,(SELECT id_article FROM article WHERE reference = 'CAB-001'),50,10000,1);


	 RAISE NOTICE 'SUPER ! Document créé : %; Section créé: %',v_doc,v_sec;
END $$;


--===========================================================
--Passage du statut de DEVIS en FACTURE: CT-02  DU RAPPORT
--===========================================================


--Etape 1: Créer la facture

DO $$
DECLARE v_id INT;
BEGIN
    --1. On accepte le devis , sinon le trigger bloque
	UPDATE devis SET statut_devis='ACCEPTE' where id_document=4;
	
	
	--2. On crée le document  FACTURE en copiant le devis
	insert into document (type_document,date_creation,remise_type,remise_valeur,motif_exoneration,id_client,id_adresse_facturation,id_adresse_execution,id_taux)
	VALUES('FACTURE',current_date,'POURCENT',2,NULL,9,9,NULL,1)
	returning id_document into v_id;


	--3. On crée la ligne dans la facture 
	insert into facture (id_document,statut_facture,id_devis_origine)
	values(v_id,'BROUILLON',4);

	raise notice 'Nouvelle facture id = %',v_id;
END $$;

--Etape 2: phase de vérification

DO $$
declare 
  v_id_facture int;
  v_id_section_devis int;
  v_id_section_facture int;
begin
--1. Le devis 4 est déjà accepté, on ne le retouche pas

--2. On crée le document FACTURE en copiant le devis 4
   insert into document (type_document,date_creation,remise_type,remise_valeur,motif_exoneration,id_client,id_adresse_facturation, id_adresse_execution,id_taux)
   select 'FACTURE',current_date,remise_type,remise_valeur,motif_exoneration,id_client,id_adresse_facturation,id_adresse_execution,id_taux
   from document where id_document=4
   returning id_document into v_id_facture;

--3. On crée la ligne dans la facture
   insert into facture(id_document,statut_facture,id_devis_origine)
   values(v_id_facture,'BROUILLON',4);

--4. On copie les sections + lignes 
for v_id_section_devis in select id_section from section where id_document =4 loop
    insert into section (id_document,titre,numero_ordre)
    select v_id_facture, titre,numero_ordre from section where id_section=v_id_section_devis
    returning id_section into v_id_section_facture;

insert into ligne(id_section,numero_ordre,id_article,quantite,prix_unitaire_applique)
select v_id_section_facture,numero_ordre,id_article,quantite,prix_unitaire_applique
from ligne where id_section = v_id_section_devis;
END LOOP;

raise notice 'Nouvelle facture id id= %',v_id_facture;
end$$;



--================================================================================
-- Enregistrement du règlement et passage de la facture au statut PAYEE : CT-03
--================================================================================


 --CT-03a: Règlement partiel

 --Prédictions: Facture 13 émise, FAC-2026-0001,TTC 894017,statut EMISE

 -- Action: Enregistrer un règlement de 400 000, puis un règlement de 494 017
 -- Resultat attendu : 
         -- . Après le 1er, reste= 494 017
		 -- . Après le 2ème , reste= 0 et statut = PAYEE

--Remarque: On constate ici que malgré le solde partiel par notre client, le champ statut ne se met pas à jour automatiquement 
-- Donc sa modification sera manuelle 

--> Le client Kamga paie 400 000 sur 894 017
insert into reglement(date_reglement,montant,mode_reglement,reference,id_facture)
values(current_date,400000,'ESPECES','RG-001 - Avance Kamga',13);

-- Vérification: combien il payé, combien il reste 
select 
    894017 as total_facture,
	coalesce(sum(montant),0) as deja_paye,
	894017 - coalesce(sum(montant),0) as reste_a_payer
from reglement
where id_facture=13;

select *from reglement where id_facture=13;
select *from facture where id_document=13;


--CT-03b: On solde les 494 017

--> Le client Kamga paie le reste 
insert into reglement(date_reglement,montant,mode_reglement,reference,id_facture)
values(current_date,494017,'VIREMENT','RG-002 - Solde Kamga',13);

-- Vérification: le reste doit être 0

select
  894017 as total_facture,
  coalesce(sum(montant),0) as deja_paye,
  894017 - coalesce(sum(montant),0) as reste_a_payer
from reglement
where id_facture=13;

select *from reglement where id_facture=13;

-- Comme le satut ne change pa sà la main, il faut le faire par soi-même

UPDATE facture set statut_facture ="PAYEE" where id_document=13;
select *from facture where id_document=13;


-- Bon ici, il était question de vérifier que notre base de données est opérationnelle avant de lancer les données test
-- Il en ressort que la base est très interactive malgré le fait que certaines champs malgré les modifications 
-- apportées  nécessite une mise à jour manuelle(C'est le cas de statut_facture de la table facture). Dans cette suite,
-- Il est question d'inserer des données test.

--==================================================================================================================

--======================================================
--  04_donnees_test.sql
--======================================================


-- =============================================================================================
-- Projet « Factures & Devis » - ENSPY 2026-2027 - Groupe 04 - NEXIS GENERATION TECHNOLOGY
-- 04_donnees_test.sql : jeu de données fictif (EBD-12)
--   25 clients (34 adresses) | 80 articles en 8 familles | 30 devis | 20 factures
--   2 avoirs (en plus des 20 factures) | 25 règlements | 3 utilisateurs
-- À exécuter après 01_schema.sql, 02_contraintes_triggers.sql et 03_vues_fonctions.sql.
-- Toutes les données sont FICTIVES (cahier des charges, §4).
--
-- Principes :
--  * Script REJOUABLE : la section 0 vide toutes les tables avant de recharger.
--  * Identifiants explicites (OVERRIDING SYSTEM VALUE) : id_document 1-30 = devis, 31-50 = factures,
--    51-52 = avoirs. Les séquences sont recalées à la fin (section 12).
--  * emettre_document() n'est PAS utilisée ici (elle date tout du jour même) : les numéros et dates
--    d'émission sont insérés directement, en ordre chronologique, sans trou. La table compteur est
--    ensuite alignée (section 11), donc la prochaine émission réelle continuera la numérotation.
--  * Les factures sont insérées en BROUILLON, remplies de leurs lignes, puis passées à leur statut
--    final : le déclencheur d'immuabilité (RG-15) interdit d'ajouter des lignes à une facture émise.
--  * Les montants respectent les règles du §8 (arrondi half-up) ; le devis n° 1 est le jeu CT-01
--    (765 000 / 15 300 / 749 700 / 144 317 / 894 017).
--  * Mots de passe de test des utilisateurs : Admin@2026, Commercial@2026, Comptable@2026
-- =============================================================================================

BEGIN;

-- ---------------------------------------------------------------------------------------------
-- 0. REMISE À ZÉRO (base de test uniquement : efface toutes les données existantes)
--    TRUNCATE ne déclenche pas les triggers d'immuabilité.
-- ---------------------------------------------------------------------------------------------
TRUNCATE TABLE journal, reglement, ligne_mo, ligne, section, avoir, facture, devis, document,
               article, famille, unite, taux_tva, adresse, client, compte_paiement, telephone,
               entreprise, utilisateur, compteur
RESTART IDENTITY CASCADE;

-- ---------------------------------------------------------------------------------------------
-- 1. RÉFÉRENTIELS : unités (RG-5), familles (RG-6), taux de TVA (RG-17)
-- ---------------------------------------------------------------------------------------------
INSERT INTO unite (id_unite, code_unite, libelle) OVERRIDING SYSTEM VALUE VALUES
  (1, 'U', 'unité'),
  (2, 'ml', 'mètre linéaire'),
  (3, 'm2', 'mètre carré'),
  (4, 'RQ', 'rouleau'),
  (5, 'FF', 'forfait'),
  (6, 'kg', 'kilogramme'),
  (7, 'h', 'heure'),
  (8, 'j', 'jour');

INSERT INTO famille (id_famille, code_famille, libelle, type_famille) OVERRIDING SYSTEM VALUE VALUES
  (1, 'MATERIEL_INFO', 'Matériel informatique', 'FOURNITURE'),
  (2, 'PERIPHERIQUES', 'Périphériques et accessoires', 'FOURNITURE'),
  (3, 'RESEAU', 'Équipements réseau', 'FOURNITURE'),
  (4, 'CABLAGE_RESEAU', 'Câblage et connectique réseau', 'FOURNITURE'),
  (5, 'LOGICIELS', 'Logiciels et licences', 'FOURNITURE'),
  (6, 'ELECTRICITE', 'Électricité et énergie', 'FOURNITURE'),
  (7, 'PRESTATIONS', 'Prestations et services', 'PRESTATION'),
  (8, 'MAIN_OEUVRE', 'Main-d''œuvre', 'MAIN_OEUVRE');

INSERT INTO taux_tva (id_taux, taux, date_effet) OVERRIDING SYSTEM VALUE VALUES (1, 19.25, '2026-01-01');

-- ---------------------------------------------------------------------------------------------
-- 2. ENTREPRISE ÉMETTRICE (RG-1, §4) : identité reprise du rapport d'avancement n° 1
-- ---------------------------------------------------------------------------------------------
INSERT INTO entreprise (id_entreprise, raison_sociale, sigle, forme_juridique, capital,
  logo_svg, logo_png, cachet_png, signature_png, signataire_nom, signataire_qualite, slogan,
  quartier, ville, boite_postale, email, site_web, niu, rccm, validite_devis_jours,
  delais, modes_paiement, penalites_retard)
VALUES (1, 'NEXIS GENERATION TECHNOLOGY', 'NGT', 'SARL', 10000000,
  'assets/logo_ngt.svg', 'assets/logo_ngt.png', 'assets/cachet_ngt.png', 'assets/signature_ngt.png',
  'Gérard ATANGANA', 'Gérant',          -- signataire fictif : à adapter à votre signature
  'Technologie et technique au service de vos projets.',
  'Bastos', 'Yaoundé', 'BP 010', 'NGT@gmail.com', NULL,
  'M0102600001234X (fictif)', 'RC/YAO/2026/B/123456 (fictif)', 30,
  'Les délais de livraison et d''exécution sont précisés dans chaque devis et confirmés lors de son acceptation.',
  'Espèces, virement bancaire, chèque ou Mobile Money, selon les modalités indiquées sur la facture.',
  'Pénalité de 5 % du montant TTC impayé en cas de retard de paiement, sous réserve des dispositions légales applicables.');

-- Le CHECK ck_telephone_format n'accepte pas d'espaces après « +237 6XX » : numéros saisis sans espaces.
INSERT INTO telephone (numero, id_entreprise) VALUES ('+237 601010101', 1), ('+237 610101010', 1);

INSERT INTO compte_paiement (type_compte, etablissement, numero_compte, id_entreprise) VALUES
  ('BANQUE', 'Afriland First Bank - Yaoundé', '10005-00001-12345678901-23', 1),
  ('MOBILE_MONEY', 'Mobile Money', '+237 601 010 101', 1),
  ('MOBILE_MONEY', 'Orange Money', '+237 610 101 010', 1);

-- ---------------------------------------------------------------------------------------------
-- 3. UTILISATEURS (RG-19) : mots de passe hachés en bcrypt
-- ---------------------------------------------------------------------------------------------
INSERT INTO utilisateur (login, mot_de_passe_hash, nom_complet, role, actif) VALUES
  ('admin', '$2b$12$QWw2AigdyR5WlPcJkRhEieK8XlqsAOjCBbikxjWevENdBRE0dSDUW', 'Hervé ESSOMBA', 'ADMINISTRATEUR', TRUE),
  ('commercial', '$2b$12$jOky2Mqy89UyJoRoBqPbOOzZKwN.5sq0qBVRVs59T0FFzwD0KPlTK', 'Patricia MENDOMO', 'COMMERCIAL', TRUE),
  ('comptable', '$2b$12$XNx2WbbbYS01sMdWQMh3Fu4us5Khbx/cx80.aK7WbUm1xT.H9hTjy', 'Joël TAGNE', 'COMPTABLE', TRUE);

-- ---------------------------------------------------------------------------------------------
-- 4. CLIENTS (RG-2) et ADRESSES (RG-3) : 15 personnes morales (NIU obligatoire), 10 personnes physiques
--    Téléphones et NIU manifestement fictifs ; e-mails sur le domaine réservé .example
-- ---------------------------------------------------------------------------------------------
INSERT INTO client (id_client, code_client, type_client, nom, niu, telephone, email) OVERRIDING SYSTEM VALUE VALUES
  (1, 'CLI-001', 'MORALE', 'Bâtiment Moderne SARL', 'M029900000001Z (fictif)', '+237 600 00 00 01', 'contact@batiment-moderne.example'),
  (2, 'CLI-002', 'MORALE', 'Pharmacie Espoir de Mfandena', 'M029900000002Z (fictif)', '+237 600 00 00 02', 'contact@pharmacie-espoir.example'),
  (3, 'CLI-003', 'MORALE', 'Lycée Bilingue Les Cèdres', 'M029900000003Z (fictif)', '+237 600 00 00 03', 'contact@lycee-cedres.example'),
  (4, 'CLI-004', 'MORALE', 'Clinique Les Palmiers', 'M029900000004Z (fictif)', '+237 600 00 00 04', 'contact@clinique-palmiers.example'),
  (5, 'CLI-005', 'MORALE', 'Fiduciaire Équilibre SARL', 'M029900000005Z (fictif)', '+237 600 00 00 05', 'contact@fiduciaire-equilibre.example'),
  (6, 'CLI-006', 'MORALE', 'Résidence Les Orchidées', 'M029900000006Z (fictif)', '+237 600 00 00 06', 'contact@residence-orchidees.example'),
  (7, 'CLI-007', 'MORALE', 'Boulangerie Pâtisserie Le Fournil', 'M029900000007Z (fictif)', '+237 600 00 00 07', 'contact@boulangerie-fournil.example'),
  (8, 'CLI-008', 'MORALE', 'Transports Express Centre SA', 'M029900000008Z (fictif)', '+237 600 00 00 08', 'contact@transports-express.example'),
  (9, 'CLI-009', 'MORALE', 'ONG Avenir Solidaire', 'M029900000009Z (fictif)', '+237 600 00 00 09', 'contact@ong-avenir.example'),
  (10, 'CLI-010', 'MORALE', 'Imprimerie Moderne du Centre', 'M029900000010Z (fictif)', '+237 600 00 00 10', 'contact@imprimerie-moderne.example'),
  (11, 'CLI-011', 'MORALE', 'Agence Immobilière Toit & Moi', 'M029900000011Z (fictif)', '+237 600 00 00 11', 'contact@toit-et-moi.example'),
  (12, 'CLI-012', 'MORALE', 'Institut Supérieur Horizon Plus', 'M029900000012Z (fictif)', '+237 600 00 00 12', 'contact@institut-horizon.example'),
  (13, 'CLI-013', 'MORALE', 'Groupe Scolaire Les Étoiles', 'M029900000013Z (fictif)', '+237 600 00 00 13', 'contact@groupe-etoiles.example'),
  (14, 'CLI-014', 'MORALE', 'Cabinet Juridique Équité & Droit', 'M029900000014Z (fictif)', '+237 600 00 00 14', 'contact@equite-droit.example'),
  (15, 'CLI-015', 'MORALE', 'Supermarché Prix Doux', 'M029900000015Z (fictif)', '+237 600 00 00 15', 'contact@prix-doux.example'),
  (16, 'CLI-016', 'PHYSIQUE', 'Mme Estelle NGUEMO', NULL, '+237 600 00 00 16', 'e.nguemo@client.example'),
  (17, 'CLI-017', 'PHYSIQUE', 'M. Pascal ETOUNDI', NULL, '+237 600 00 00 17', 'p.etoundi@client.example'),
  (18, 'CLI-018', 'PHYSIQUE', 'Dr Samuel BIYONG', NULL, '+237 600 00 00 18', 's.biyong@client.example'),
  (19, 'CLI-019', 'PHYSIQUE', 'Mme Rose-Marie ABENA', NULL, '+237 600 00 00 19', 'rm.abena@client.example'),
  (20, 'CLI-020', 'PHYSIQUE', 'M. Cyrille NDJOMO', NULL, '+237 600 00 00 20', 'c.ndjomo@client.example'),
  (21, 'CLI-021', 'PHYSIQUE', 'Mme Léa TCHAMDA', NULL, '+237 600 00 00 21', 'l.tchamda@client.example'),
  (22, 'CLI-022', 'PHYSIQUE', 'M. Frédéric MBOUDA', NULL, '+237 600 00 00 22', 'f.mbouda@client.example'),
  (23, 'CLI-023', 'PHYSIQUE', 'Mme Sandrine EKANI', NULL, '+237 600 00 00 23', 's.ekani@client.example'),
  (24, 'CLI-024', 'PHYSIQUE', 'M. Olivier NJOCK', NULL, '+237 600 00 00 24', 'o.njock@client.example'),
  (25, 'CLI-025', 'PHYSIQUE', 'Mme Aïcha HAMADOU', NULL, '+237 600 00 00 25', 'a.hamadou@client.example');

INSERT INTO adresse (id_adresse, type_adresse, quartier, ville, complement, id_client) OVERRIDING SYSTEM VALUE VALUES
  (1, 'FACTURATION', 'Mendong', 'Yaoundé', 'BP 1234, face station-service', 1),
  (2, 'CHANTIER_LIVRAISON', 'Odza', 'Yaoundé', 'Chantier immeuble R+2 (lot électricité)', 1),
  (3, 'FACTURATION', 'Mfandena', 'Yaoundé', 'Face carrefour Mfandena', 2),
  (4, 'FACTURATION', 'Biyem-Assi', 'Yaoundé', 'BP 5120', 3),
  (5, 'CHANTIER_LIVRAISON', 'Biyem-Assi', 'Yaoundé', 'Salle informatique, bloc B', 3),
  (6, 'FACTURATION', 'Nlongkak', 'Yaoundé', 'Rue des Palmiers', 4),
  (7, 'CHANTIER_LIVRAISON', 'Nlongkak', 'Yaoundé', 'Bâtiment annexe, service administratif', 4),
  (8, 'FACTURATION', 'Bastos', 'Yaoundé', 'Immeuble Les Arcades, 2e étage', 5),
  (9, 'FACTURATION', 'Golf', 'Yaoundé', 'BP 2210', 6),
  (10, 'CHANTIER_LIVRAISON', 'Golf', 'Yaoundé', 'Résidence de 24 chambres', 6),
  (11, 'FACTURATION', 'Essos', 'Yaoundé', 'Carrefour Essos', 7),
  (12, 'FACTURATION', 'Mvan', 'Yaoundé', 'Gare routière de Mvan', 8),
  (13, 'CHANTIER_LIVRAISON', 'Bonabéri', 'Douala', 'Agence de Douala', 8),
  (14, 'FACTURATION', 'Mimboman', 'Yaoundé', 'BP 3305', 9),
  (15, 'CHANTIER_LIVRAISON', 'Centre-ville', 'Bertoua', 'Antenne de Bertoua', 9),
  (16, 'FACTURATION', 'Ngousso', 'Yaoundé', 'Route de Ngousso', 10),
  (17, 'FACTURATION', 'Bonapriso', 'Douala', 'Rue Njo-Njo', 11),
  (18, 'FACTURATION', 'Ekounou', 'Yaoundé', 'BP 7788', 12),
  (19, 'CHANTIER_LIVRAISON', 'Ekounou', 'Yaoundé', 'Campus, bâtiments A et B', 12),
  (20, 'FACTURATION', 'Odza', 'Yaoundé', 'Derrière le marché', 13),
  (21, 'CHANTIER_LIVRAISON', 'Odza', 'Yaoundé', 'Complexe scolaire', 13),
  (22, 'FACTURATION', 'Bastos', 'Yaoundé', 'Rue des Ambassades', 14),
  (23, 'FACTURATION', 'Mokolo', 'Yaoundé', 'Marché Mokolo', 15),
  (24, 'CHANTIER_LIVRAISON', 'Mokolo', 'Yaoundé', 'Magasin principal', 15),
  (25, 'FACTURATION', 'Emana', 'Yaoundé', 'Rue 2.045', 16),
  (26, 'FACTURATION', 'Nsimeyong', 'Yaoundé', 'Près du lycée', 17),
  (27, 'FACTURATION', 'Elig-Essono', 'Yaoundé', 'Cabinet médical', 18),
  (28, 'FACTURATION', 'Akwa', 'Douala', 'Rue Joss', 19),
  (29, 'FACTURATION', 'Tamdja', 'Bafoussam', 'Carrefour Tamdja', 20),
  (30, 'FACTURATION', 'Kamkop', 'Bafoussam', 'Rue du marché', 21),
  (31, 'FACTURATION', 'Melen', 'Yaoundé', 'Rue 1.870', 22),
  (32, 'FACTURATION', 'Mvog-Ada', 'Yaoundé', 'Près de l''église', 23),
  (33, 'FACTURATION', 'Deido', 'Douala', 'Rue des Manguiers', 24),
  (34, 'FACTURATION', 'Joli Soir', 'Ngaoundéré', 'Face au marché', 25);

-- ---------------------------------------------------------------------------------------------
-- 5. CATALOGUE (RG-4) : 80 articles, 8 familles. MI-/PE-/RE-/CR-/LO-/EL- = fournitures,
--    PR- = prestations, MO- = main-d'œuvre (prix journalier). EL-001 à EL-005 et MO-001/002 = jeu CT-01.
--    PE-010 est marqué inactif (article retiré du catalogue).
-- ---------------------------------------------------------------------------------------------
INSERT INTO article (id_article, reference, designation, prix_unitaire_ht, actif, id_famille, id_unite) OVERRIDING SYSTEM VALUE VALUES
  (1, 'MI-001', 'Ordinateur portable 15,6" Core i5, 8 Go, SSD 256 Go', 385000, TRUE, 1, 1),
  (2, 'MI-002', 'Ordinateur portable 15,6" Core i7, 16 Go, SSD 512 Go', 560000, TRUE, 1, 1),
  (3, 'MI-003', 'Ordinateur de bureau Core i5, 8 Go, SSD 256 Go', 330000, TRUE, 1, 1),
  (4, 'MI-004', 'Ordinateur tout-en-un 23,8" Core i5, 8 Go', 450000, TRUE, 1, 1),
  (5, 'MI-005', 'Station de travail Core i9, 32 Go, SSD 1 To', 1150000, TRUE, 1, 1),
  (6, 'MI-006', 'Serveur tour Xeon, 32 Go, 2 x 2 To', 1850000, TRUE, 1, 1),
  (7, 'MI-007', 'Serveur rack 1U Xeon, 64 Go, 4 x 1 To', 2950000, TRUE, 1, 1),
  (8, 'MI-008', 'Disque dur externe 2 To USB 3.0', 52000, TRUE, 1, 1),
  (9, 'MI-009', 'Disque SSD interne 512 Go SATA', 45000, TRUE, 1, 1),
  (10, 'MI-010', 'Barrette mémoire DDR4 8 Go', 28000, TRUE, 1, 1),
  (11, 'MI-011', 'Tablette 10,4" 4 Go / 64 Go', 135000, TRUE, 1, 1),
  (12, 'MI-012', 'Serveur de stockage NAS 2 baies (sans disque)', 195000, TRUE, 1, 1),
  (13, 'PE-001', 'Écran 24" Full HD HDMI', 95000, TRUE, 2, 1),
  (14, 'PE-002', 'Écran 27" Full HD IPS', 145000, TRUE, 2, 1),
  (15, 'PE-003', 'Clavier USB AZERTY', 8500, TRUE, 2, 1),
  (16, 'PE-004', 'Souris optique USB', 4500, TRUE, 2, 1),
  (17, 'PE-005', 'Imprimante laser monochrome A4', 125000, TRUE, 2, 1),
  (18, 'PE-006', 'Imprimante multifonction jet d''encre', 110000, TRUE, 2, 1),
  (19, 'PE-007', 'Toner noir compatible', 32000, TRUE, 2, 1),
  (20, 'PE-008', 'Webcam Full HD avec microphone', 22000, TRUE, 2, 1),
  (21, 'PE-009', 'Casque audio USB avec microphone', 17500, TRUE, 2, 1),
  (22, 'PE-010', 'Sac à dos pour ordinateur portable', 15000, FALSE, 2, 1),
  (23, 'RE-001', 'Routeur Wi-Fi 6 double bande', 68000, TRUE, 3, 1),
  (24, 'RE-002', 'Switch 8 ports Gigabit non manageable', 28000, TRUE, 3, 1),
  (25, 'RE-003', 'Switch 24 ports Gigabit manageable', 185000, TRUE, 3, 1),
  (26, 'RE-004', 'Point d''accès Wi-Fi 6 plafonnier PoE', 78000, TRUE, 3, 1),
  (27, 'RE-005', 'Pare-feu matériel UTM 8 ports', 450000, TRUE, 3, 1),
  (28, 'RE-006', 'Baie de brassage murale 9U', 95000, TRUE, 3, 1),
  (29, 'RE-007', 'Panneau de brassage 24 ports RJ45', 42000, TRUE, 3, 1),
  (30, 'RE-008', 'Modem routeur 4G LTE', 55000, TRUE, 3, 1),
  (31, 'RE-009', 'Caméra IP 4 Mpx PoE', 62000, TRUE, 3, 1),
  (32, 'RE-010', 'Enregistreur réseau NVR 8 voies', 135000, TRUE, 3, 1),
  (33, 'CR-001', 'Câble réseau UTP cat. 6, bobine de 305 m', 78000, TRUE, 4, 4),
  (34, 'CR-002', 'Câble réseau UTP cat. 6 (au mètre)', 350, TRUE, 4, 2),
  (35, 'CR-003', 'Cordon de brassage RJ45 cat. 6, 2 m', 2500, TRUE, 4, 1),
  (36, 'CR-004', 'Prise murale RJ45 cat. 6', 3500, TRUE, 4, 1),
  (37, 'CR-005', 'Connecteurs RJ45 cat. 6 (lot de 100)', 18000, TRUE, 4, 1),
  (38, 'CR-006', 'Goulotte PVC 40 x 25 mm', 1900, TRUE, 4, 2),
  (39, 'CR-007', 'Câble fibre optique monomode 4 brins', 1200, TRUE, 4, 2),
  (40, 'CR-008', 'Jarretière fibre optique SC/LC, 3 m', 9000, TRUE, 4, 1),
  (41, 'CR-009', 'Boîtier de répartition optique 12 ports', 38000, TRUE, 4, 1),
  (42, 'CR-010', 'Câble HDMI 5 m', 8500, TRUE, 4, 1),
  (43, 'LO-001', 'Licence système d''exploitation poste de travail', 95000, TRUE, 5, 1),
  (44, 'LO-002', 'Licence suite bureautique, 1 poste (perpétuelle)', 110000, TRUE, 5, 1),
  (45, 'LO-003', 'Licence antivirus entreprise, 1 poste / 1 an', 14500, TRUE, 5, 1),
  (46, 'LO-004', 'Licence antivirus entreprise, 10 postes / 1 an', 115000, TRUE, 5, 1),
  (47, 'LO-005', 'Licence système d''exploitation serveur', 650000, TRUE, 5, 1),
  (48, 'LO-006', 'Licence logiciel de sauvegarde serveur', 240000, TRUE, 5, 1),
  (49, 'LO-007', 'Abonnement messagerie professionnelle, 1 utilisateur / 1 an', 36000, TRUE, 5, 1),
  (50, 'LO-008', 'Certificat SSL pour nom de domaine / 1 an', 45000, TRUE, 5, 1),
  (51, 'EL-001', 'Disjoncteur DPN 16A', 4500, TRUE, 6, 1),
  (52, 'EL-002', 'Câble TH 2,5 mm2', 25000, TRUE, 6, 4),
  (53, 'EL-003', 'Interrupteur va-et-vient', 1500, TRUE, 6, 1),
  (54, 'EL-004', 'Prise de courant 2P+T', 1500, TRUE, 6, 1),
  (55, 'EL-005', 'Piquet de terre 2 m', 20000, TRUE, 6, 1),
  (56, 'EL-006', 'Onduleur 1000 VA line-interactive', 85000, TRUE, 6, 1),
  (57, 'EL-007', 'Onduleur 3 kVA en ligne, format tour', 480000, TRUE, 6, 1),
  (58, 'EL-008', 'Parafoudre monophasé', 38000, TRUE, 6, 1),
  (59, 'EL-009', 'Coffret électrique 12 modules', 24000, TRUE, 6, 1),
  (60, 'EL-010', 'Multiprise parafoudre 6 prises', 9500, TRUE, 6, 1),
  (61, 'PR-001', 'Installation et configuration d''un poste de travail', 15000, TRUE, 7, 1),
  (62, 'PR-002', 'Installation et paramétrage d''un serveur', 180000, TRUE, 7, 5),
  (63, 'PR-003', 'Déploiement d''un réseau local (forfait par site)', 350000, TRUE, 7, 5),
  (64, 'PR-004', 'Audit de sécurité informatique', 450000, TRUE, 7, 5),
  (65, 'PR-005', 'Contrat de maintenance annuelle (par poste)', 60000, TRUE, 7, 1),
  (66, 'PR-006', 'Intervention de dépannage sur site', 25000, TRUE, 7, 5),
  (67, 'PR-007', 'Formation bureautique (session d''une journée)', 120000, TRUE, 7, 8),
  (68, 'PR-008', 'Formation des utilisateurs à la sécurité informatique', 150000, TRUE, 7, 8),
  (69, 'PR-009', 'Développement d''une application web sur mesure', 1500000, TRUE, 7, 5),
  (70, 'PR-010', 'Hébergement et maintenance d''un site web / 1 an', 180000, TRUE, 7, 5),
  (71, 'MO-001', 'Saignées et passage des gaines', 10000, TRUE, 8, 8),
  (72, 'MO-002', 'Pose des appareillages, câblage, mise en service', 12500, TRUE, 8, 8),
  (73, 'MO-003', 'Technicien informatique (journée)', 20000, TRUE, 8, 8),
  (74, 'MO-004', 'Technicien réseau (journée)', 25000, TRUE, 8, 8),
  (75, 'MO-005', 'Ingénieur systèmes et réseaux (journée)', 60000, TRUE, 8, 8),
  (76, 'MO-006', 'Développeur logiciel (journée)', 50000, TRUE, 8, 8),
  (77, 'MO-007', 'Formateur (journée)', 45000, TRUE, 8, 8),
  (78, 'MO-008', 'Électricien (journée)', 15000, TRUE, 8, 8),
  (79, 'MO-009', 'Chef de projet (journée)', 75000, TRUE, 8, 8),
  (80, 'MO-010', 'Aide-technicien (journée)', 7500, TRUE, 8, 8);

-- ---------------------------------------------------------------------------------------------
-- 6. DEVIS (30) : 14 acceptés, 6 envoyés, 4 refusés, 3 expirés, 3 brouillons (sans numéro, RG-14)
-- ---------------------------------------------------------------------------------------------
-- DEV-2026-0001 | CLI-001 | ACCEPTE | brut 765000, TTC 894017
INSERT INTO document (id_document, type_document, numero, date_creation, date_emission, remise_type, remise_valeur,
  motif_exoneration, id_client, id_adresse_facturation, id_adresse_execution, id_taux) OVERRIDING SYSTEM VALUE
VALUES (1, 'DEVIS', 'DEV-2026-0001', '2026-01-12', '2026-01-14', 'POURCENT', 2, NULL, 1, 1, 2, 1);
INSERT INTO devis (id_document, duree_validite_jours, statut_devis) VALUES (1, 30, 'ACCEPTE');
INSERT INTO section (id_section, numero_ordre, titre, id_document) OVERRIDING SYSTEM VALUE VALUES
  (1, 1, 'I – Fournitures', 1),
  (2, 2, 'II – Main-d''œuvre', 1);
INSERT INTO ligne (id_ligne, numero_ordre, quantite, prix_unitaire_applique, id_section, id_article) OVERRIDING SYSTEM VALUE VALUES
  (1, 1, 13, 4500, 1, 51),  -- EL-001
  (2, 2, 9, 25000, 1, 52),  -- EL-002
  (3, 3, 23, 1500, 1, 53),  -- EL-003
  (4, 4, 28, 1500, 1, 54),  -- EL-004
  (5, 5, 4, 20000, 1, 55),  -- EL-005
  (6, 1, NULL, 10000, 2, 71),  -- MO-001
  (7, 2, NULL, 12500, 2, 72);  -- MO-002
INSERT INTO ligne_mo (id_ligne, nb_jours, nb_personnes) VALUES
  (6, 5, 3),
  (7, 7, 2);

-- DEV-2026-0002 | CLI-002 | ACCEPTE | brut 1185000, TTC 1413113
INSERT INTO document (id_document, type_document, numero, date_creation, date_emission, remise_type, remise_valeur,
  motif_exoneration, id_client, id_adresse_facturation, id_adresse_execution, id_taux) OVERRIDING SYSTEM VALUE
VALUES (2, 'DEVIS', 'DEV-2026-0002', '2026-01-26', '2026-01-27', NULL, 0, NULL, 2, 3, NULL, 1);
INSERT INTO devis (id_document, duree_validite_jours, statut_devis) VALUES (2, 30, 'ACCEPTE');
INSERT INTO section (id_section, numero_ordre, titre, id_document) OVERRIDING SYSTEM VALUE VALUES
  (3, 1, 'I – Fournitures', 2),
  (4, 2, 'II – Prestations', 2);
INSERT INTO ligne (id_ligne, numero_ordre, quantite, prix_unitaire_applique, id_section, id_article) OVERRIDING SYSTEM VALUE VALUES
  (8, 1, 2, 325000, 3, 3),  -- MI-003
  (9, 2, 2, 95000, 3, 13),  -- PE-001
  (10, 3, 1, 125000, 3, 17),  -- PE-005
  (11, 4, 2, 95000, 3, 43),  -- LO-001
  (12, 1, 2, 15000, 4, 61);  -- PR-001

-- DEV-2026-0003 | CLI-003 | ACCEPTE | brut 5769000, TTC 6535556
INSERT INTO document (id_document, type_document, numero, date_creation, date_emission, remise_type, remise_valeur,
  motif_exoneration, id_client, id_adresse_facturation, id_adresse_execution, id_taux) OVERRIDING SYSTEM VALUE
VALUES (3, 'DEVIS', 'DEV-2026-0003', '2026-02-06', '2026-02-09', 'POURCENT', 5, NULL, 3, 4, 5, 1);
INSERT INTO devis (id_document, duree_validite_jours, statut_devis) VALUES (3, 45, 'ACCEPTE');
INSERT INTO section (id_section, numero_ordre, titre, id_document) OVERRIDING SYSTEM VALUE VALUES
  (5, 1, 'I – Fournitures : salle informatique', 3),
  (6, 2, 'II – Installation et main-d''œuvre', 3);
INSERT INTO ligne (id_ligne, numero_ordre, quantite, prix_unitaire_applique, id_section, id_article) OVERRIDING SYSTEM VALUE VALUES
  (13, 1, 12, 320000, 5, 3),  -- MI-003
  (14, 2, 12, 95000, 5, 13),  -- PE-001
  (15, 3, 12, 8500, 5, 15),  -- PE-003
  (16, 4, 12, 4500, 5, 16),  -- PE-004
  (17, 5, 1, 185000, 5, 25),  -- RE-003
  (18, 6, 12, 2500, 5, 35),  -- CR-003
  (19, 7, 4, 9500, 5, 60),  -- EL-010
  (20, 1, 12, 15000, 6, 61),  -- PR-001
  (21, 2, NULL, 20000, 6, 73);  -- MO-003
INSERT INTO ligne_mo (id_ligne, nb_jours, nb_personnes) VALUES
  (21, 5, 2);

-- DEV-2026-0004 | CLI-016 | REFUSE | brut 685000, TTC 816863
INSERT INTO document (id_document, type_document, numero, date_creation, date_emission, remise_type, remise_valeur,
  motif_exoneration, id_client, id_adresse_facturation, id_adresse_execution, id_taux) OVERRIDING SYSTEM VALUE
VALUES (4, 'DEVIS', 'DEV-2026-0004', '2026-02-15', '2026-02-16', NULL, 0, NULL, 16, 25, NULL, 1);
INSERT INTO devis (id_document, duree_validite_jours, statut_devis) VALUES (4, 30, 'REFUSE');
INSERT INTO section (id_section, numero_ordre, titre, id_document) OVERRIDING SYSTEM VALUE VALUES
  (7, 1, 'I – Fournitures', 4);
INSERT INTO ligne (id_ligne, numero_ordre, quantite, prix_unitaire_applique, id_section, id_article) OVERRIDING SYSTEM VALUE VALUES
  (22, 1, 1, 560000, 7, 2),  -- MI-002
  (23, 2, 1, 110000, 7, 44),  -- LO-002
  (24, 3, 1, 15000, 7, 22);  -- PE-010

-- DEV-2026-0005 | CLI-004 | ACCEPTE | brut 3098000, TTC 3583534
INSERT INTO document (id_document, type_document, numero, date_creation, date_emission, remise_type, remise_valeur,
  motif_exoneration, id_client, id_adresse_facturation, id_adresse_execution, id_taux) OVERRIDING SYSTEM VALUE
VALUES (5, 'DEVIS', 'DEV-2026-0005', '2026-02-20', '2026-02-23', 'POURCENT', 3, NULL, 4, 6, 7, 1);
INSERT INTO devis (id_document, duree_validite_jours, statut_devis) VALUES (5, 30, 'ACCEPTE');
INSERT INTO section (id_section, numero_ordre, titre, id_document) OVERRIDING SYSTEM VALUE VALUES
  (8, 1, 'I – Fournitures', 5),
  (9, 2, 'II – Main-d''œuvre', 5);
INSERT INTO ligne (id_ligne, numero_ordre, quantite, prix_unitaire_applique, id_section, id_article) OVERRIDING SYSTEM VALUE VALUES
  (25, 1, 1, 1850000, 8, 6),  -- MI-006
  (26, 2, 2, 185000, 8, 25),  -- RE-003
  (27, 3, 1, 95000, 8, 28),  -- RE-006
  (28, 4, 1, 42000, 8, 29),  -- RE-007
  (29, 5, 2, 78000, 8, 33),  -- CR-001
  (30, 6, 30, 3500, 8, 36),  -- CR-004
  (31, 1, NULL, 25000, 9, 74),  -- MO-004
  (32, 2, NULL, 60000, 9, 75);  -- MO-005
INSERT INTO ligne_mo (id_ligne, nb_jours, nb_personnes) VALUES
  (31, 6, 2),
  (32, 3, 1);

-- DEV-2026-0006 | CLI-020 | EXPIRE | brut 380000, TTC 453150
INSERT INTO document (id_document, type_document, numero, date_creation, date_emission, remise_type, remise_valeur,
  motif_exoneration, id_client, id_adresse_facturation, id_adresse_execution, id_taux) OVERRIDING SYSTEM VALUE
VALUES (6, 'DEVIS', 'DEV-2026-0006', '2026-03-09', '2026-03-10', NULL, 0, NULL, 20, 29, NULL, 1);
INSERT INTO devis (id_document, duree_validite_jours, statut_devis) VALUES (6, 30, 'EXPIRE');
INSERT INTO section (id_section, numero_ordre, titre, id_document) OVERRIDING SYSTEM VALUE VALUES
  (10, 1, 'I – Fournitures', 6);
INSERT INTO ligne (id_ligne, numero_ordre, quantite, prix_unitaire_applique, id_section, id_article) OVERRIDING SYSTEM VALUE VALUES
  (33, 1, 2, 135000, 10, 11),  -- MI-011
  (34, 2, 1, 110000, 10, 18);  -- PE-006

-- DEV-2026-0007 | CLI-005 | ACCEPTE | brut 3175000, TTC 3756375
INSERT INTO document (id_document, type_document, numero, date_creation, date_emission, remise_type, remise_valeur,
  motif_exoneration, id_client, id_adresse_facturation, id_adresse_execution, id_taux) OVERRIDING SYSTEM VALUE
VALUES (7, 'DEVIS', 'DEV-2026-0007', '2026-03-16', '2026-03-18', 'MONTANT', 25000, NULL, 5, 8, NULL, 1);
INSERT INTO devis (id_document, duree_validite_jours, statut_devis) VALUES (7, 30, 'ACCEPTE');
INSERT INTO section (id_section, numero_ordre, titre, id_document) OVERRIDING SYSTEM VALUE VALUES
  (11, 1, 'I – Fournitures', 7),
  (12, 2, 'II – Prestations', 7);
INSERT INTO ligne (id_ligne, numero_ordre, quantite, prix_unitaire_applique, id_section, id_article) OVERRIDING SYSTEM VALUE VALUES
  (35, 1, 6, 385000, 11, 1),  -- MI-001
  (36, 2, 6, 110000, 11, 44),  -- LO-002
  (37, 3, 1, 115000, 11, 46),  -- LO-004
  (38, 1, 6, 15000, 12, 61);  -- PR-001

-- DEV-2026-0008 | CLI-006 | ACCEPTE | brut 1948000, TTC 2276530
INSERT INTO document (id_document, type_document, numero, date_creation, date_emission, remise_type, remise_valeur,
  motif_exoneration, id_client, id_adresse_facturation, id_adresse_execution, id_taux) OVERRIDING SYSTEM VALUE
VALUES (8, 'DEVIS', 'DEV-2026-0008', '2026-03-27', '2026-03-30', 'POURCENT', 2, NULL, 6, 9, 10, 1);
INSERT INTO devis (id_document, duree_validite_jours, statut_devis) VALUES (8, 60, 'ACCEPTE');
INSERT INTO section (id_section, numero_ordre, titre, id_document) OVERRIDING SYSTEM VALUE VALUES
  (13, 1, 'I – Fournitures', 8),
  (14, 2, 'II – Main-d''œuvre', 8);
INSERT INTO ligne (id_ligne, numero_ordre, quantite, prix_unitaire_applique, id_section, id_article) OVERRIDING SYSTEM VALUE VALUES
  (39, 1, 6, 78000, 13, 26),  -- RE-004
  (40, 2, 1, 68000, 13, 23),  -- RE-001
  (41, 3, 2, 28000, 13, 24),  -- RE-002
  (42, 4, 8, 62000, 13, 31),  -- RE-009
  (43, 5, 1, 135000, 13, 32),  -- RE-010
  (44, 6, 2, 78000, 13, 33),  -- CR-001
  (45, 7, 14, 3500, 13, 36),  -- CR-004
  (46, 1, NULL, 25000, 14, 74),  -- MO-004
  (47, 2, NULL, 7500, 14, 80);  -- MO-010
INSERT INTO ligne_mo (id_ligne, nb_jours, nb_personnes) VALUES
  (46, 8, 2),
  (47, 8, 2);

-- DEV-2026-0009 | CLI-007 | REFUSE | brut 470000, TTC 560475
INSERT INTO document (id_document, type_document, numero, date_creation, date_emission, remise_type, remise_valeur,
  motif_exoneration, id_client, id_adresse_facturation, id_adresse_execution, id_taux) OVERRIDING SYSTEM VALUE
VALUES (9, 'DEVIS', 'DEV-2026-0009', '2026-04-07', '2026-04-08', NULL, 0, NULL, 7, 11, NULL, 1);
INSERT INTO devis (id_document, duree_validite_jours, statut_devis) VALUES (9, 30, 'REFUSE');
INSERT INTO section (id_section, numero_ordre, titre, id_document) OVERRIDING SYSTEM VALUE VALUES
  (15, 1, 'I – Fournitures', 9),
  (16, 2, 'II – Prestations', 9);
INSERT INTO ligne (id_ligne, numero_ordre, quantite, prix_unitaire_applique, id_section, id_article) OVERRIDING SYSTEM VALUE VALUES
  (48, 1, 1, 330000, 15, 3),  -- MI-003
  (49, 2, 1, 125000, 15, 17),  -- PE-005
  (50, 1, 1, 15000, 16, 61);  -- PR-001

-- DEV-2026-0010 | CLI-008 | ACCEPTE | brut 1717000, TTC 2047523
INSERT INTO document (id_document, type_document, numero, date_creation, date_emission, remise_type, remise_valeur,
  motif_exoneration, id_client, id_adresse_facturation, id_adresse_execution, id_taux) OVERRIDING SYSTEM VALUE
VALUES (10, 'DEVIS', 'DEV-2026-0010', '2026-04-17', '2026-04-20', NULL, 0, NULL, 8, 12, NULL, 1);
INSERT INTO devis (id_document, duree_validite_jours, statut_devis) VALUES (10, 30, 'ACCEPTE');
INSERT INTO section (id_section, numero_ordre, titre, id_document) OVERRIDING SYSTEM VALUE VALUES
  (17, 1, 'I – Fournitures', 10),
  (18, 2, 'II – Prestations', 10),
  (19, 3, 'III – Main-d''œuvre', 10);
INSERT INTO ligne (id_ligne, numero_ordre, quantite, prix_unitaire_applique, id_section, id_article) OVERRIDING SYSTEM VALUE VALUES
  (51, 1, 1, 450000, 17, 27),  -- RE-005
  (52, 2, 1, 185000, 17, 25),  -- RE-003
  (53, 3, 1, 42000, 17, 29),  -- RE-007
  (54, 1, 1, 450000, 18, 64),  -- PR-004
  (55, 2, 1, 350000, 18, 63),  -- PR-003
  (56, 1, NULL, 60000, 19, 75);  -- MO-005
INSERT INTO ligne_mo (id_ligne, nb_jours, nb_personnes) VALUES
  (56, 4, 1);

-- DEV-2026-0011 | CLI-017 | EXPIRE | brut 705000, TTC 840713
INSERT INTO document (id_document, type_document, numero, date_creation, date_emission, remise_type, remise_valeur,
  motif_exoneration, id_client, id_adresse_facturation, id_adresse_execution, id_taux) OVERRIDING SYSTEM VALUE
VALUES (11, 'DEVIS', 'DEV-2026-0011', '2026-05-03', '2026-05-04', NULL, 0, NULL, 17, 26, NULL, 1);
INSERT INTO devis (id_document, duree_validite_jours, statut_devis) VALUES (11, 30, 'EXPIRE');
INSERT INTO section (id_section, numero_ordre, titre, id_document) OVERRIDING SYSTEM VALUE VALUES
  (20, 1, 'I – Fournitures', 11);
INSERT INTO ligne (id_ligne, numero_ordre, quantite, prix_unitaire_applique, id_section, id_article) OVERRIDING SYSTEM VALUE VALUES
  (57, 1, 1, 560000, 20, 2),  -- MI-002
  (58, 2, 1, 145000, 20, 14);  -- PE-002

-- DEV-2026-0012 | CLI-010 | ACCEPTE | brut 4341000, TTC 4969577
INSERT INTO document (id_document, type_document, numero, date_creation, date_emission, remise_type, remise_valeur,
  motif_exoneration, id_client, id_adresse_facturation, id_adresse_execution, id_taux) OVERRIDING SYSTEM VALUE
VALUES (12, 'DEVIS', 'DEV-2026-0012', '2026-05-08', '2026-05-12', 'POURCENT', 4, NULL, 10, 16, NULL, 1);
INSERT INTO devis (id_document, duree_validite_jours, statut_devis) VALUES (12, 30, 'ACCEPTE');
INSERT INTO section (id_section, numero_ordre, titre, id_document) OVERRIDING SYSTEM VALUE VALUES
  (21, 1, 'I – Fournitures', 12),
  (22, 2, 'II – Prestations', 12);
INSERT INTO ligne (id_ligne, numero_ordre, quantite, prix_unitaire_applique, id_section, id_article) OVERRIDING SYSTEM VALUE VALUES
  (59, 1, 3, 1150000, 21, 5),  -- MI-005
  (60, 2, 3, 145000, 21, 14),  -- PE-002
  (61, 3, 3, 52000, 21, 8),  -- MI-008
  (62, 4, 3, 85000, 21, 56),  -- EL-006
  (63, 1, 3, 15000, 22, 61);  -- PR-001

-- DEV-2026-0013 | CLI-011 | ACCEPTE | brut 2335000, TTC 2784488
INSERT INTO document (id_document, type_document, numero, date_creation, date_emission, remise_type, remise_valeur,
  motif_exoneration, id_client, id_adresse_facturation, id_adresse_execution, id_taux) OVERRIDING SYSTEM VALUE
VALUES (13, 'DEVIS', 'DEV-2026-0013', '2026-05-22', '2026-05-26', NULL, 0, NULL, 11, 17, NULL, 1);
INSERT INTO devis (id_document, duree_validite_jours, statut_devis) VALUES (13, 30, 'ACCEPTE');
INSERT INTO section (id_section, numero_ordre, titre, id_document) OVERRIDING SYSTEM VALUE VALUES
  (23, 1, 'I – Prestations', 13),
  (24, 2, 'II – Fournitures', 13),
  (25, 3, 'III – Main-d''œuvre', 13);
INSERT INTO ligne (id_ligne, numero_ordre, quantite, prix_unitaire_applique, id_section, id_article) OVERRIDING SYSTEM VALUE VALUES
  (64, 1, 1, 1500000, 23, 69),  -- PR-009
  (65, 2, 1, 180000, 23, 70),  -- PR-010
  (66, 1, 1, 45000, 24, 50),  -- LO-008
  (67, 2, 10, 36000, 24, 49),  -- LO-007
  (68, 1, NULL, 50000, 25, 76);  -- MO-006
INSERT INTO ligne_mo (id_ligne, nb_jours, nb_personnes) VALUES
  (68, 5, 1);

-- DEV-2026-0014 | CLI-012 | ACCEPTE | brut 2808000, TTC 3248084
INSERT INTO document (id_document, type_document, numero, date_creation, date_emission, remise_type, remise_valeur,
  motif_exoneration, id_client, id_adresse_facturation, id_adresse_execution, id_taux) OVERRIDING SYSTEM VALUE
VALUES (14, 'DEVIS', 'DEV-2026-0014', '2026-06-04', '2026-06-09', 'POURCENT', 3, NULL, 12, 18, 19, 1);
INSERT INTO devis (id_document, duree_validite_jours, statut_devis) VALUES (14, 45, 'ACCEPTE');
INSERT INTO section (id_section, numero_ordre, titre, id_document) OVERRIDING SYSTEM VALUE VALUES
  (26, 1, 'I – Fournitures', 14),
  (27, 2, 'II – Main-d''œuvre', 14);
INSERT INTO ligne (id_ligne, numero_ordre, quantite, prix_unitaire_applique, id_section, id_article) OVERRIDING SYSTEM VALUE VALUES
  (69, 1, 3, 185000, 26, 25),  -- RE-003
  (70, 2, 8, 78000, 26, 26),  -- RE-004
  (71, 3, 3, 78000, 26, 33),  -- CR-001
  (72, 4, 60, 3500, 26, 36),  -- CR-004
  (73, 5, 150, 1900, 26, 38),  -- CR-006
  (74, 1, NULL, 25000, 27, 74),  -- MO-004
  (75, 2, NULL, 7500, 27, 80);  -- MO-010
INSERT INTO ligne_mo (id_ligne, nb_jours, nb_personnes) VALUES
  (74, 10, 3),
  (75, 10, 2);

-- DEV-2026-0015 | CLI-018 | REFUSE | brut 560000, TTC 667800
INSERT INTO document (id_document, type_document, numero, date_creation, date_emission, remise_type, remise_valeur,
  motif_exoneration, id_client, id_adresse_facturation, id_adresse_execution, id_taux) OVERRIDING SYSTEM VALUE
VALUES (15, 'DEVIS', 'DEV-2026-0015', '2026-06-22', '2026-06-23', NULL, 0, NULL, 18, 27, NULL, 1);
INSERT INTO devis (id_document, duree_validite_jours, statut_devis) VALUES (15, 30, 'REFUSE');
INSERT INTO section (id_section, numero_ordre, titre, id_document) OVERRIDING SYSTEM VALUE VALUES
  (28, 1, 'I – Fournitures', 15);
INSERT INTO ligne (id_ligne, numero_ordre, quantite, prix_unitaire_applique, id_section, id_article) OVERRIDING SYSTEM VALUE VALUES
  (76, 1, 1, 450000, 28, 4),  -- MI-004
  (77, 2, 1, 110000, 28, 18);  -- PE-006

-- DEV-2026-0016 | CLI-009 | ACCEPTE | brut 8585000, TTC 8585000
INSERT INTO document (id_document, type_document, numero, date_creation, date_emission, remise_type, remise_valeur,
  motif_exoneration, id_client, id_adresse_facturation, id_adresse_execution, id_taux) OVERRIDING SYSTEM VALUE
VALUES (16, 'DEVIS', 'DEV-2026-0016', '2026-07-03', '2026-07-07', NULL, 0, 'Exonération de TVA : projet financé par un bailleur de fonds international (convention fictive n° CF-2026-014)', 9, 14, 15, NULL);
INSERT INTO devis (id_document, duree_validite_jours, statut_devis) VALUES (16, 30, 'ACCEPTE');
INSERT INTO section (id_section, numero_ordre, titre, id_document) OVERRIDING SYSTEM VALUE VALUES
  (29, 1, 'I – Fournitures', 16),
  (30, 2, 'II – Prestations', 16);
INSERT INTO ligne (id_ligne, numero_ordre, quantite, prix_unitaire_applique, id_section, id_article) OVERRIDING SYSTEM VALUE VALUES
  (78, 1, 10, 550000, 29, 2),  -- MI-002
  (79, 2, 10, 145000, 29, 14),  -- PE-002
  (80, 3, 10, 110000, 29, 44),  -- LO-002
  (81, 4, 10, 14500, 29, 45),  -- LO-003
  (82, 1, 10, 15000, 30, 61),  -- PR-001
  (83, 2, 2, 120000, 30, 67);  -- PR-007

-- DEV-2026-0017 | CLI-013 | ACCEPTE | brut 1159000, TTC 1382108
INSERT INTO document (id_document, type_document, numero, date_creation, date_emission, remise_type, remise_valeur,
  motif_exoneration, id_client, id_adresse_facturation, id_adresse_execution, id_taux) OVERRIDING SYSTEM VALUE
VALUES (17, 'DEVIS', 'DEV-2026-0017', '2026-07-17', '2026-07-21', NULL, 0, NULL, 13, 20, NULL, 1);
INSERT INTO devis (id_document, duree_validite_jours, statut_devis) VALUES (17, 30, 'ACCEPTE');
INSERT INTO section (id_section, numero_ordre, titre, id_document) OVERRIDING SYSTEM VALUE VALUES
  (31, 1, 'I – Fournitures', 17),
  (32, 2, 'II – Main-d''œuvre', 17);
INSERT INTO ligne (id_ligne, numero_ordre, quantite, prix_unitaire_applique, id_section, id_article) OVERRIDING SYSTEM VALUE VALUES
  (84, 1, 1, 480000, 31, 57),  -- EL-007
  (85, 2, 4, 85000, 31, 56),  -- EL-006
  (86, 3, 2, 38000, 31, 58),  -- EL-008
  (87, 4, 2, 24000, 31, 59),  -- EL-009
  (88, 5, 10, 9500, 31, 60),  -- EL-010
  (89, 1, NULL, 15000, 32, 78);  -- MO-008
INSERT INTO ligne_mo (id_ligne, nb_jours, nb_personnes) VALUES
  (89, 4, 2);

-- DEV-2026-0018 | CLI-014 | ACCEPTE | brut 696000, TTC 788481
INSERT INTO document (id_document, type_document, numero, date_creation, date_emission, remise_type, remise_valeur,
  motif_exoneration, id_client, id_adresse_facturation, id_adresse_execution, id_taux) OVERRIDING SYSTEM VALUE
VALUES (18, 'DEVIS', 'DEV-2026-0018', '2026-08-03', '2026-08-04', 'POURCENT', 5, NULL, 14, 22, NULL, 1);
INSERT INTO devis (id_document, duree_validite_jours, statut_devis) VALUES (18, 30, 'ACCEPTE');
INSERT INTO section (id_section, numero_ordre, titre, id_document) OVERRIDING SYSTEM VALUE VALUES
  (33, 1, 'I – Prestations', 18),
  (34, 2, 'II – Fournitures', 18);
INSERT INTO ligne (id_ligne, numero_ordre, quantite, prix_unitaire_applique, id_section, id_article) OVERRIDING SYSTEM VALUE VALUES
  (90, 1, 8, 60000, 33, 65),  -- PR-005
  (91, 2, 4, 25000, 33, 66),  -- PR-006
  (92, 1, 8, 14500, 34, 45);  -- LO-003

-- DEV-2026-0019 | CLI-019 | REFUSE | brut 480000, TTC 572400
INSERT INTO document (id_document, type_document, numero, date_creation, date_emission, remise_type, remise_valeur,
  motif_exoneration, id_client, id_adresse_facturation, id_adresse_execution, id_taux) OVERRIDING SYSTEM VALUE
VALUES (19, 'DEVIS', 'DEV-2026-0019', '2026-08-31', '2026-09-01', NULL, 0, NULL, 19, 28, NULL, 1);
INSERT INTO devis (id_document, duree_validite_jours, statut_devis) VALUES (19, 30, 'REFUSE');
INSERT INTO section (id_section, numero_ordre, titre, id_document) OVERRIDING SYSTEM VALUE VALUES
  (35, 1, 'I – Fournitures', 19);
INSERT INTO ligne (id_ligne, numero_ordre, quantite, prix_unitaire_applique, id_section, id_article) OVERRIDING SYSTEM VALUE VALUES
  (93, 1, 1, 385000, 35, 1),  -- MI-001
  (94, 2, 1, 95000, 35, 43);  -- LO-001

-- DEV-2026-0020 | CLI-015 | ACCEPTE | brut 1318000, TTC 1571715
INSERT INTO document (id_document, type_document, numero, date_creation, date_emission, remise_type, remise_valeur,
  motif_exoneration, id_client, id_adresse_facturation, id_adresse_execution, id_taux) OVERRIDING SYSTEM VALUE
VALUES (20, 'DEVIS', 'DEV-2026-0020', '2026-09-18', '2026-09-22', NULL, 0, NULL, 15, 23, 24, 1);
INSERT INTO devis (id_document, duree_validite_jours, statut_devis) VALUES (20, 30, 'ACCEPTE');
INSERT INTO section (id_section, numero_ordre, titre, id_document) OVERRIDING SYSTEM VALUE VALUES
  (36, 1, 'I – Fournitures', 20),
  (37, 2, 'II – Main-d''œuvre', 20);
INSERT INTO ligne (id_ligne, numero_ordre, quantite, prix_unitaire_applique, id_section, id_article) OVERRIDING SYSTEM VALUE VALUES
  (95, 1, 12, 62000, 36, 31),  -- RE-009
  (96, 2, 2, 135000, 36, 32),  -- RE-010
  (97, 3, 2, 52000, 36, 8),  -- MI-008
  (98, 1, NULL, 25000, 37, 74);  -- MO-004
INSERT INTO ligne_mo (id_ligne, nb_jours, nb_personnes) VALUES
  (98, 4, 2);

-- DEV-2026-0021 | CLI-021 | EXPIRE | brut 520000, TTC 620100
INSERT INTO document (id_document, type_document, numero, date_creation, date_emission, remise_type, remise_valeur,
  motif_exoneration, id_client, id_adresse_facturation, id_adresse_execution, id_taux) OVERRIDING SYSTEM VALUE
VALUES (21, 'DEVIS', 'DEV-2026-0021', '2026-10-02', '2026-10-05', NULL, 0, NULL, 21, 30, NULL, 1);
INSERT INTO devis (id_document, duree_validite_jours, statut_devis) VALUES (21, 30, 'EXPIRE');
INSERT INTO section (id_section, numero_ordre, titre, id_document) OVERRIDING SYSTEM VALUE VALUES
  (38, 1, 'I – Fournitures', 21);
INSERT INTO ligne (id_ligne, numero_ordre, quantite, prix_unitaire_applique, id_section, id_article) OVERRIDING SYSTEM VALUE VALUES
  (99, 1, 1, 330000, 38, 3),  -- MI-003
  (100, 2, 1, 95000, 38, 13),  -- PE-001
  (101, 3, 1, 95000, 38, 43);  -- LO-001

-- DEV-2026-0022 | CLI-022 | ENVOYE | brut 2420000, TTC 2885850
INSERT INTO document (id_document, type_document, numero, date_creation, date_emission, remise_type, remise_valeur,
  motif_exoneration, id_client, id_adresse_facturation, id_adresse_execution, id_taux) OVERRIDING SYSTEM VALUE
VALUES (22, 'DEVIS', 'DEV-2026-0022', '2026-11-06', '2026-11-09', NULL, 0, NULL, 22, 31, NULL, 1);
INSERT INTO devis (id_document, duree_validite_jours, statut_devis) VALUES (22, 30, 'ENVOYE');
INSERT INTO section (id_section, numero_ordre, titre, id_document) OVERRIDING SYSTEM VALUE VALUES
  (39, 1, 'I – Fournitures', 22),
  (40, 2, 'II – Prestations', 22);
INSERT INTO ligne (id_ligne, numero_ordre, quantite, prix_unitaire_applique, id_section, id_article) OVERRIDING SYSTEM VALUE VALUES
  (102, 1, 4, 385000, 39, 1),  -- MI-001
  (103, 2, 4, 95000, 39, 13),  -- PE-001
  (104, 3, 4, 110000, 39, 44),  -- LO-002
  (105, 1, 4, 15000, 40, 61);  -- PR-001

-- DEV-2026-0023 | CLI-023 | ENVOYE | brut 522000, TTC 610035
INSERT INTO document (id_document, type_document, numero, date_creation, date_emission, remise_type, remise_valeur,
  motif_exoneration, id_client, id_adresse_facturation, id_adresse_execution, id_taux) OVERRIDING SYSTEM VALUE
VALUES (23, 'DEVIS', 'DEV-2026-0023', '2026-11-13', '2026-11-16', 'POURCENT', 2, NULL, 23, 32, NULL, 1);
INSERT INTO devis (id_document, duree_validite_jours, statut_devis) VALUES (23, 30, 'ENVOYE');
INSERT INTO section (id_section, numero_ordre, titre, id_document) OVERRIDING SYSTEM VALUE VALUES
  (41, 1, 'I – Fournitures', 23),
  (42, 2, 'II – Main-d''œuvre', 23);
INSERT INTO ligne (id_ligne, numero_ordre, quantite, prix_unitaire_applique, id_section, id_article) OVERRIDING SYSTEM VALUE VALUES
  (106, 1, 1, 68000, 41, 23),  -- RE-001
  (107, 2, 3, 78000, 41, 26),  -- RE-004
  (108, 3, 1, 78000, 41, 33),  -- CR-001
  (109, 4, 12, 3500, 41, 36),  -- CR-004
  (110, 1, NULL, 25000, 42, 74);  -- MO-004
INSERT INTO ligne_mo (id_ligne, nb_jours, nb_personnes) VALUES
  (110, 2, 2);

-- DEV-2026-0024 | CLI-004 | ENVOYE | brut 1430000, TTC 1705275
INSERT INTO document (id_document, type_document, numero, date_creation, date_emission, remise_type, remise_valeur,
  motif_exoneration, id_client, id_adresse_facturation, id_adresse_execution, id_taux) OVERRIDING SYSTEM VALUE
VALUES (24, 'DEVIS', 'DEV-2026-0024', '2026-11-20', '2026-11-23', NULL, 0, NULL, 4, 6, NULL, 1);
INSERT INTO devis (id_document, duree_validite_jours, statut_devis) VALUES (24, 30, 'ENVOYE');
INSERT INTO section (id_section, numero_ordre, titre, id_document) OVERRIDING SYSTEM VALUE VALUES
  (43, 1, 'I – Prestations', 24),
  (44, 2, 'II – Fournitures', 24);
INSERT INTO ligne (id_ligne, numero_ordre, quantite, prix_unitaire_applique, id_section, id_article) OVERRIDING SYSTEM VALUE VALUES
  (111, 1, 20, 60000, 43, 65),  -- PR-005
  (112, 1, 2, 115000, 44, 46);  -- LO-004

-- DEV-2026-0025 | CLI-024 | ENVOYE | brut 1039000, TTC 1239008
INSERT INTO document (id_document, type_document, numero, date_creation, date_emission, remise_type, remise_valeur,
  motif_exoneration, id_client, id_adresse_facturation, id_adresse_execution, id_taux) OVERRIDING SYSTEM VALUE
VALUES (25, 'DEVIS', 'DEV-2026-0025', '2026-11-25', '2026-11-27', NULL, 0, NULL, 24, 33, NULL, 1);
INSERT INTO devis (id_document, duree_validite_jours, statut_devis) VALUES (25, 30, 'ENVOYE');
INSERT INTO section (id_section, numero_ordre, titre, id_document) OVERRIDING SYSTEM VALUE VALUES
  (45, 1, 'I – Fournitures', 25);
INSERT INTO ligne (id_ligne, numero_ordre, quantite, prix_unitaire_applique, id_section, id_article) OVERRIDING SYSTEM VALUE VALUES
  (113, 1, 2, 450000, 45, 4),  -- MI-004
  (114, 2, 1, 110000, 45, 18),  -- PE-006
  (115, 3, 2, 14500, 45, 45);  -- LO-003

-- DEV-2026-0026 | CLI-025 | ENVOYE | brut 718000, TTC 856215
INSERT INTO document (id_document, type_document, numero, date_creation, date_emission, remise_type, remise_valeur,
  motif_exoneration, id_client, id_adresse_facturation, id_adresse_execution, id_taux) OVERRIDING SYSTEM VALUE
VALUES (26, 'DEVIS', 'DEV-2026-0026', '2026-11-30', '2026-12-01', NULL, 0, NULL, 25, 34, NULL, 1);
INSERT INTO devis (id_document, duree_validite_jours, statut_devis) VALUES (26, 15, 'ENVOYE');
INSERT INTO section (id_section, numero_ordre, titre, id_document) OVERRIDING SYSTEM VALUE VALUES
  (46, 1, 'I – Fournitures', 26);
INSERT INTO ligne (id_ligne, numero_ordre, quantite, prix_unitaire_applique, id_section, id_article) OVERRIDING SYSTEM VALUE VALUES
  (116, 1, 1, 560000, 46, 2),  -- MI-002
  (117, 2, 1, 145000, 46, 14),  -- PE-002
  (118, 3, 1, 8500, 46, 15),  -- PE-003
  (119, 4, 1, 4500, 46, 16);  -- PE-004

-- DEV-2026-0027 | CLI-002 | ENVOYE | brut 208000, TTC 248040
INSERT INTO document (id_document, type_document, numero, date_creation, date_emission, remise_type, remise_valeur,
  motif_exoneration, id_client, id_adresse_facturation, id_adresse_execution, id_taux) OVERRIDING SYSTEM VALUE
VALUES (27, 'DEVIS', 'DEV-2026-0027', '2026-12-02', '2026-12-03', NULL, 0, NULL, 2, 3, NULL, 1);
INSERT INTO devis (id_document, duree_validite_jours, statut_devis) VALUES (27, 30, 'ENVOYE');
INSERT INTO section (id_section, numero_ordre, titre, id_document) OVERRIDING SYSTEM VALUE VALUES
  (47, 1, 'I – Fournitures', 27);
INSERT INTO ligne (id_ligne, numero_ordre, quantite, prix_unitaire_applique, id_section, id_article) OVERRIDING SYSTEM VALUE VALUES
  (120, 1, 2, 85000, 47, 56),  -- EL-006
  (121, 2, 4, 9500, 47, 60);  -- EL-010

-- brouillon | CLI-005 | BROUILLON | brut 960000, TTC 1144800
INSERT INTO document (id_document, type_document, numero, date_creation, date_emission, remise_type, remise_valeur,
  motif_exoneration, id_client, id_adresse_facturation, id_adresse_execution, id_taux) OVERRIDING SYSTEM VALUE
VALUES (28, 'DEVIS', NULL, '2026-12-02', NULL, NULL, 0, NULL, 5, 8, NULL, 1);
INSERT INTO devis (id_document, duree_validite_jours, statut_devis) VALUES (28, 30, 'BROUILLON');
INSERT INTO section (id_section, numero_ordre, titre, id_document) OVERRIDING SYSTEM VALUE VALUES
  (48, 1, 'I – Fournitures', 28);
INSERT INTO ligne (id_ligne, numero_ordre, quantite, prix_unitaire_applique, id_section, id_article) OVERRIDING SYSTEM VALUE VALUES
  (122, 1, 2, 385000, 48, 1),  -- MI-001
  (123, 2, 2, 95000, 48, 43);  -- LO-001

-- brouillon | CLI-016 | BROUILLON | brut 135000, TTC 160988
INSERT INTO document (id_document, type_document, numero, date_creation, date_emission, remise_type, remise_valeur,
  motif_exoneration, id_client, id_adresse_facturation, id_adresse_execution, id_taux) OVERRIDING SYSTEM VALUE
VALUES (29, 'DEVIS', NULL, '2026-12-04', NULL, NULL, 0, NULL, 16, 25, NULL, 1);
INSERT INTO devis (id_document, duree_validite_jours, statut_devis) VALUES (29, 30, 'BROUILLON');
INSERT INTO section (id_section, numero_ordre, titre, id_document) OVERRIDING SYSTEM VALUE VALUES
  (49, 1, 'I – Fournitures', 29);
INSERT INTO ligne (id_ligne, numero_ordre, quantite, prix_unitaire_applique, id_section, id_article) OVERRIDING SYSTEM VALUE VALUES
  (124, 1, 1, 135000, 49, 11);  -- MI-011

-- brouillon | CLI-011 | BROUILLON | brut 1650000, TTC 1967625
INSERT INTO document (id_document, type_document, numero, date_creation, date_emission, remise_type, remise_valeur,
  motif_exoneration, id_client, id_adresse_facturation, id_adresse_execution, id_taux) OVERRIDING SYSTEM VALUE
VALUES (30, 'DEVIS', NULL, '2026-12-05', NULL, NULL, 0, NULL, 11, 17, NULL, 1);
INSERT INTO devis (id_document, duree_validite_jours, statut_devis) VALUES (30, 30, 'BROUILLON');
INSERT INTO section (id_section, numero_ordre, titre, id_document) OVERRIDING SYSTEM VALUE VALUES
  (50, 1, 'I – Prestations', 30),
  (51, 2, 'II – Main-d''œuvre', 30);
INSERT INTO ligne (id_ligne, numero_ordre, quantite, prix_unitaire_applique, id_section, id_article) OVERRIDING SYSTEM VALUE VALUES
  (125, 1, 1, 1500000, 50, 69),  -- PR-009
  (126, 1, NULL, 50000, 51, 76);  -- MO-006
INSERT INTO ligne_mo (id_ligne, nb_jours, nb_personnes) VALUES
  (126, 3, 1);

-- ---------------------------------------------------------------------------------------------
-- 7. FACTURES (20) : insérées en BROUILLON avec leurs lignes, statuts finaux fixés en fin de section
--    Factures 2 et 3 du devis n° 3 (et du devis n° 8) = situations ; factures n° 10 et 13 = erreurs
--    corrigées par les avoirs de la section 8 ; 2 factures de vente directe (sans devis d'origine).
-- ---------------------------------------------------------------------------------------------
-- FAC-2026-0001 | CLI-001 | devis DEV-2026-0001 | TTC 894017
INSERT INTO document (id_document, type_document, numero, date_creation, date_emission, remise_type, remise_valeur,
  motif_exoneration, id_client, id_adresse_facturation, id_adresse_execution, id_taux) OVERRIDING SYSTEM VALUE
VALUES (31, 'FACTURE', 'FAC-2026-0001', '2026-01-28', '2026-01-28', 'POURCENT', 2, NULL, 1, 1, 2, 1);
INSERT INTO facture (id_document, statut_facture, id_devis_origine) VALUES (31, 'BROUILLON', 1);
INSERT INTO section (id_section, numero_ordre, titre, id_document) OVERRIDING SYSTEM VALUE VALUES
  (52, 1, 'I – Fournitures', 31),
  (53, 2, 'II – Main-d''œuvre', 31);
INSERT INTO ligne (id_ligne, numero_ordre, quantite, prix_unitaire_applique, id_section, id_article) OVERRIDING SYSTEM VALUE VALUES
  (127, 1, 13, 4500, 52, 51),  -- EL-001
  (128, 2, 9, 25000, 52, 52),  -- EL-002
  (129, 3, 23, 1500, 52, 53),  -- EL-003
  (130, 4, 28, 1500, 52, 54),  -- EL-004
  (131, 5, 4, 20000, 52, 55),  -- EL-005
  (132, 1, NULL, 10000, 53, 71),  -- MO-001
  (133, 2, NULL, 12500, 53, 72);  -- MO-002
INSERT INTO ligne_mo (id_ligne, nb_jours, nb_personnes) VALUES
  (132, 5, 3),
  (133, 7, 2);

-- FAC-2026-0002 | CLI-002 | devis DEV-2026-0002 | TTC 1413113
INSERT INTO document (id_document, type_document, numero, date_creation, date_emission, remise_type, remise_valeur,
  motif_exoneration, id_client, id_adresse_facturation, id_adresse_execution, id_taux) OVERRIDING SYSTEM VALUE
VALUES (32, 'FACTURE', 'FAC-2026-0002', '2026-02-10', '2026-02-10', NULL, 0, NULL, 2, 3, NULL, 1);
INSERT INTO facture (id_document, statut_facture, id_devis_origine) VALUES (32, 'BROUILLON', 2);
INSERT INTO section (id_section, numero_ordre, titre, id_document) OVERRIDING SYSTEM VALUE VALUES
  (54, 1, 'I – Fournitures', 32),
  (55, 2, 'II – Prestations', 32);
INSERT INTO ligne (id_ligne, numero_ordre, quantite, prix_unitaire_applique, id_section, id_article) OVERRIDING SYSTEM VALUE VALUES
  (134, 1, 2, 325000, 54, 3),  -- MI-003
  (135, 2, 2, 95000, 54, 13),  -- PE-001
  (136, 3, 1, 125000, 54, 17),  -- PE-005
  (137, 4, 2, 95000, 54, 43),  -- LO-001
  (138, 1, 2, 15000, 55, 61);  -- PR-001

-- FAC-2026-0003 | CLI-003 | devis DEV-2026-0003 | TTC 6105063
INSERT INTO document (id_document, type_document, numero, date_creation, date_emission, remise_type, remise_valeur,
  motif_exoneration, id_client, id_adresse_facturation, id_adresse_execution, id_taux) OVERRIDING SYSTEM VALUE
VALUES (33, 'FACTURE', 'FAC-2026-0003', '2026-02-25', '2026-02-25', 'POURCENT', 5, NULL, 3, 4, 5, 1);
INSERT INTO facture (id_document, statut_facture, id_devis_origine) VALUES (33, 'BROUILLON', 3);
INSERT INTO section (id_section, numero_ordre, titre, id_document) OVERRIDING SYSTEM VALUE VALUES
  (56, 1, 'I – Fournitures : salle informatique', 33);
INSERT INTO ligne (id_ligne, numero_ordre, quantite, prix_unitaire_applique, id_section, id_article) OVERRIDING SYSTEM VALUE VALUES
  (139, 1, 12, 320000, 56, 3),  -- MI-003
  (140, 2, 12, 95000, 56, 13),  -- PE-001
  (141, 3, 12, 8500, 56, 15),  -- PE-003
  (142, 4, 12, 4500, 56, 16),  -- PE-004
  (143, 5, 1, 185000, 56, 25),  -- RE-003
  (144, 6, 12, 2500, 56, 35),  -- CR-003
  (145, 7, 4, 9500, 56, 60);  -- EL-010

-- FAC-2026-0004 | CLI-004 | devis DEV-2026-0005 | TTC 3583534
INSERT INTO document (id_document, type_document, numero, date_creation, date_emission, remise_type, remise_valeur,
  motif_exoneration, id_client, id_adresse_facturation, id_adresse_execution, id_taux) OVERRIDING SYSTEM VALUE
VALUES (34, 'FACTURE', 'FAC-2026-0004', '2026-03-12', '2026-03-12', 'POURCENT', 3, NULL, 4, 6, 7, 1);
INSERT INTO facture (id_document, statut_facture, id_devis_origine) VALUES (34, 'BROUILLON', 5);
INSERT INTO section (id_section, numero_ordre, titre, id_document) OVERRIDING SYSTEM VALUE VALUES
  (57, 1, 'I – Fournitures', 34),
  (58, 2, 'II – Main-d''œuvre', 34);
INSERT INTO ligne (id_ligne, numero_ordre, quantite, prix_unitaire_applique, id_section, id_article) OVERRIDING SYSTEM VALUE VALUES
  (146, 1, 1, 1850000, 57, 6),  -- MI-006
  (147, 2, 2, 185000, 57, 25),  -- RE-003
  (148, 3, 1, 95000, 57, 28),  -- RE-006
  (149, 4, 1, 42000, 57, 29),  -- RE-007
  (150, 5, 2, 78000, 57, 33),  -- CR-001
  (151, 6, 30, 3500, 57, 36),  -- CR-004
  (152, 1, NULL, 25000, 58, 74),  -- MO-004
  (153, 2, NULL, 60000, 58, 75);  -- MO-005
INSERT INTO ligne_mo (id_ligne, nb_jours, nb_personnes) VALUES
  (152, 6, 2),
  (153, 3, 1);

-- FAC-2026-0005 | CLI-003 | devis DEV-2026-0003 | TTC 430493
INSERT INTO document (id_document, type_document, numero, date_creation, date_emission, remise_type, remise_valeur,
  motif_exoneration, id_client, id_adresse_facturation, id_adresse_execution, id_taux) OVERRIDING SYSTEM VALUE
VALUES (35, 'FACTURE', 'FAC-2026-0005', '2026-03-20', '2026-03-20', 'POURCENT', 5, NULL, 3, 4, 5, 1);
INSERT INTO facture (id_document, statut_facture, id_devis_origine) VALUES (35, 'BROUILLON', 3);
INSERT INTO section (id_section, numero_ordre, titre, id_document) OVERRIDING SYSTEM VALUE VALUES
  (59, 1, 'I – Installation et main-d''œuvre', 35);
INSERT INTO ligne (id_ligne, numero_ordre, quantite, prix_unitaire_applique, id_section, id_article) OVERRIDING SYSTEM VALUE VALUES
  (154, 1, 12, 15000, 59, 61),  -- PR-001
  (155, 2, NULL, 20000, 59, 73);  -- MO-003
INSERT INTO ligne_mo (id_ligne, nb_jours, nb_personnes) VALUES
  (155, 5, 2);

-- FAC-2026-0006 | CLI-005 | devis DEV-2026-0007 | TTC 3756375
INSERT INTO document (id_document, type_document, numero, date_creation, date_emission, remise_type, remise_valeur,
  motif_exoneration, id_client, id_adresse_facturation, id_adresse_execution, id_taux) OVERRIDING SYSTEM VALUE
VALUES (36, 'FACTURE', 'FAC-2026-0006', '2026-04-03', '2026-04-03', 'MONTANT', 25000, NULL, 5, 8, NULL, 1);
INSERT INTO facture (id_document, statut_facture, id_devis_origine) VALUES (36, 'BROUILLON', 7);
INSERT INTO section (id_section, numero_ordre, titre, id_document) OVERRIDING SYSTEM VALUE VALUES
  (60, 1, 'I – Fournitures', 36),
  (61, 2, 'II – Prestations', 36);
INSERT INTO ligne (id_ligne, numero_ordre, quantite, prix_unitaire_applique, id_section, id_article) OVERRIDING SYSTEM VALUE VALUES
  (156, 1, 6, 385000, 60, 1),  -- MI-001
  (157, 2, 6, 110000, 60, 44),  -- LO-002
  (158, 3, 1, 115000, 60, 46),  -- LO-004
  (159, 1, 6, 15000, 61, 61);  -- PR-001

-- FAC-2026-0007 | CLI-006 | devis DEV-2026-0008 | TTC 1668832
INSERT INTO document (id_document, type_document, numero, date_creation, date_emission, remise_type, remise_valeur,
  motif_exoneration, id_client, id_adresse_facturation, id_adresse_execution, id_taux) OVERRIDING SYSTEM VALUE
VALUES (37, 'FACTURE', 'FAC-2026-0007', '2026-04-14', '2026-04-14', 'POURCENT', 2, NULL, 6, 9, 10, 1);
INSERT INTO facture (id_document, statut_facture, id_devis_origine) VALUES (37, 'BROUILLON', 8);
INSERT INTO section (id_section, numero_ordre, titre, id_document) OVERRIDING SYSTEM VALUE VALUES
  (62, 1, 'I – Fournitures', 37);
INSERT INTO ligne (id_ligne, numero_ordre, quantite, prix_unitaire_applique, id_section, id_article) OVERRIDING SYSTEM VALUE VALUES
  (160, 1, 6, 78000, 62, 26),  -- RE-004
  (161, 2, 1, 68000, 62, 23),  -- RE-001
  (162, 3, 2, 28000, 62, 24),  -- RE-002
  (163, 4, 8, 62000, 62, 31),  -- RE-009
  (164, 5, 1, 135000, 62, 32),  -- RE-010
  (165, 6, 2, 78000, 62, 33),  -- CR-001
  (166, 7, 14, 3500, 62, 36);  -- CR-004

-- FAC-2026-0008 | CLI-008 | devis DEV-2026-0010 | TTC 2047523
INSERT INTO document (id_document, type_document, numero, date_creation, date_emission, remise_type, remise_valeur,
  motif_exoneration, id_client, id_adresse_facturation, id_adresse_execution, id_taux) OVERRIDING SYSTEM VALUE
VALUES (38, 'FACTURE', 'FAC-2026-0008', '2026-05-06', '2026-05-06', NULL, 0, NULL, 8, 12, NULL, 1);
INSERT INTO facture (id_document, statut_facture, id_devis_origine) VALUES (38, 'BROUILLON', 10);
INSERT INTO section (id_section, numero_ordre, titre, id_document) OVERRIDING SYSTEM VALUE VALUES
  (63, 1, 'I – Fournitures', 38),
  (64, 2, 'II – Prestations', 38),
  (65, 3, 'III – Main-d''œuvre', 38);
INSERT INTO ligne (id_ligne, numero_ordre, quantite, prix_unitaire_applique, id_section, id_article) OVERRIDING SYSTEM VALUE VALUES
  (167, 1, 1, 450000, 63, 27),  -- RE-005
  (168, 2, 1, 185000, 63, 25),  -- RE-003
  (169, 3, 1, 42000, 63, 29),  -- RE-007
  (170, 1, 1, 450000, 64, 64),  -- PR-004
  (171, 2, 1, 350000, 64, 63),  -- PR-003
  (172, 1, NULL, 60000, 65, 75);  -- MO-005
INSERT INTO ligne_mo (id_ligne, nb_jours, nb_personnes) VALUES
  (172, 4, 1);

-- FAC-2026-0009 | CLI-006 | devis DEV-2026-0008 | TTC 607698
INSERT INTO document (id_document, type_document, numero, date_creation, date_emission, remise_type, remise_valeur,
  motif_exoneration, id_client, id_adresse_facturation, id_adresse_execution, id_taux) OVERRIDING SYSTEM VALUE
VALUES (39, 'FACTURE', 'FAC-2026-0009', '2026-05-20', '2026-05-20', 'POURCENT', 2, NULL, 6, 9, 10, 1);
INSERT INTO facture (id_document, statut_facture, id_devis_origine) VALUES (39, 'BROUILLON', 8);
INSERT INTO section (id_section, numero_ordre, titre, id_document) OVERRIDING SYSTEM VALUE VALUES
  (66, 1, 'I – Main-d''œuvre', 39);
INSERT INTO ligne (id_ligne, numero_ordre, quantite, prix_unitaire_applique, id_section, id_article) OVERRIDING SYSTEM VALUE VALUES
  (173, 1, NULL, 25000, 66, 74),  -- MO-004
  (174, 2, NULL, 7500, 66, 80);  -- MO-010
INSERT INTO ligne_mo (id_ligne, nb_jours, nb_personnes) VALUES
  (173, 8, 2),
  (174, 8, 2);

-- FAC-2026-0010 | CLI-010 | devis DEV-2026-0012 | TTC 6286097
INSERT INTO document (id_document, type_document, numero, date_creation, date_emission, remise_type, remise_valeur,
  motif_exoneration, id_client, id_adresse_facturation, id_adresse_execution, id_taux) OVERRIDING SYSTEM VALUE
VALUES (40, 'FACTURE', 'FAC-2026-0010', '2026-05-28', '2026-05-28', 'POURCENT', 4, NULL, 10, 16, NULL, 1);
INSERT INTO facture (id_document, statut_facture, id_devis_origine) VALUES (40, 'BROUILLON', 12);
INSERT INTO section (id_section, numero_ordre, titre, id_document) OVERRIDING SYSTEM VALUE VALUES
  (67, 1, 'I – Fournitures', 40),
  (68, 2, 'II – Prestations', 40);
INSERT INTO ligne (id_ligne, numero_ordre, quantite, prix_unitaire_applique, id_section, id_article) OVERRIDING SYSTEM VALUE VALUES
  (175, 1, 4, 1150000, 67, 5),  -- MI-005
  (176, 2, 3, 145000, 67, 14),  -- PE-002
  (177, 3, 3, 52000, 67, 8),  -- MI-008
  (178, 4, 3, 85000, 67, 56),  -- EL-006
  (179, 1, 3, 15000, 68, 61);  -- PR-001

-- FAC-2026-0011 | CLI-010 | devis DEV-2026-0012 | TTC 4969577
INSERT INTO document (id_document, type_document, numero, date_creation, date_emission, remise_type, remise_valeur,
  motif_exoneration, id_client, id_adresse_facturation, id_adresse_execution, id_taux) OVERRIDING SYSTEM VALUE
VALUES (41, 'FACTURE', 'FAC-2026-0011', '2026-06-04', '2026-06-04', 'POURCENT', 4, NULL, 10, 16, NULL, 1);
INSERT INTO facture (id_document, statut_facture, id_devis_origine) VALUES (41, 'BROUILLON', 12);
INSERT INTO section (id_section, numero_ordre, titre, id_document) OVERRIDING SYSTEM VALUE VALUES
  (69, 1, 'I – Fournitures', 41),
  (70, 2, 'II – Prestations', 41);
INSERT INTO ligne (id_ligne, numero_ordre, quantite, prix_unitaire_applique, id_section, id_article) OVERRIDING SYSTEM VALUE VALUES
  (180, 1, 3, 1150000, 69, 5),  -- MI-005
  (181, 2, 3, 145000, 69, 14),  -- PE-002
  (182, 3, 3, 52000, 69, 8),  -- MI-008
  (183, 4, 3, 85000, 69, 56),  -- EL-006
  (184, 1, 3, 15000, 70, 61);  -- PR-001

-- FAC-2026-0012 | CLI-011 | devis DEV-2026-0013 | TTC 2784488
INSERT INTO document (id_document, type_document, numero, date_creation, date_emission, remise_type, remise_valeur,
  motif_exoneration, id_client, id_adresse_facturation, id_adresse_execution, id_taux) OVERRIDING SYSTEM VALUE
VALUES (42, 'FACTURE', 'FAC-2026-0012', '2026-06-10', '2026-06-10', NULL, 0, NULL, 11, 17, NULL, 1);
INSERT INTO facture (id_document, statut_facture, id_devis_origine) VALUES (42, 'BROUILLON', 13);
INSERT INTO section (id_section, numero_ordre, titre, id_document) OVERRIDING SYSTEM VALUE VALUES
  (71, 1, 'I – Prestations', 42),
  (72, 2, 'II – Fournitures', 42),
  (73, 3, 'III – Main-d''œuvre', 42);
INSERT INTO ligne (id_ligne, numero_ordre, quantite, prix_unitaire_applique, id_section, id_article) OVERRIDING SYSTEM VALUE VALUES
  (185, 1, 1, 1500000, 71, 69),  -- PR-009
  (186, 2, 1, 180000, 71, 70),  -- PR-010
  (187, 1, 1, 45000, 72, 50),  -- LO-008
  (188, 2, 10, 36000, 72, 49),  -- LO-007
  (189, 1, NULL, 50000, 73, 76);  -- MO-006
INSERT INTO ligne_mo (id_ligne, nb_jours, nb_personnes) VALUES
  (189, 5, 1);

-- FAC-2026-0013 | CLI-012 | devis DEV-2026-0014 | TTC 3268905
INSERT INTO document (id_document, type_document, numero, date_creation, date_emission, remise_type, remise_valeur,
  motif_exoneration, id_client, id_adresse_facturation, id_adresse_execution, id_taux) OVERRIDING SYSTEM VALUE
VALUES (43, 'FACTURE', 'FAC-2026-0013', '2026-06-24', '2026-06-24', 'POURCENT', 3, NULL, 12, 18, 19, 1);
INSERT INTO facture (id_document, statut_facture, id_devis_origine) VALUES (43, 'BROUILLON', 14);
INSERT INTO section (id_section, numero_ordre, titre, id_document) OVERRIDING SYSTEM VALUE VALUES
  (74, 1, 'I – Fournitures', 43),
  (75, 2, 'II – Main-d''œuvre', 43);
INSERT INTO ligne (id_ligne, numero_ordre, quantite, prix_unitaire_applique, id_section, id_article) OVERRIDING SYSTEM VALUE VALUES
  (190, 1, 3, 185000, 74, 25),  -- RE-003
  (191, 2, 8, 78000, 74, 26),  -- RE-004
  (192, 3, 3, 78000, 74, 33),  -- CR-001
  (193, 4, 60, 3800, 74, 36),  -- CR-004
  (194, 5, 150, 1900, 74, 38),  -- CR-006
  (195, 1, NULL, 25000, 75, 74),  -- MO-004
  (196, 2, NULL, 7500, 75, 80);  -- MO-010
INSERT INTO ligne_mo (id_ligne, nb_jours, nb_personnes) VALUES
  (195, 10, 3),
  (196, 10, 2);

-- FAC-2026-0014 | CLI-012 | devis DEV-2026-0014 | TTC 3248084
INSERT INTO document (id_document, type_document, numero, date_creation, date_emission, remise_type, remise_valeur,
  motif_exoneration, id_client, id_adresse_facturation, id_adresse_execution, id_taux) OVERRIDING SYSTEM VALUE
VALUES (44, 'FACTURE', 'FAC-2026-0014', '2026-07-02', '2026-07-02', 'POURCENT', 3, NULL, 12, 18, 19, 1);
INSERT INTO facture (id_document, statut_facture, id_devis_origine) VALUES (44, 'BROUILLON', 14);
INSERT INTO section (id_section, numero_ordre, titre, id_document) OVERRIDING SYSTEM VALUE VALUES
  (76, 1, 'I – Fournitures', 44),
  (77, 2, 'II – Main-d''œuvre', 44);
INSERT INTO ligne (id_ligne, numero_ordre, quantite, prix_unitaire_applique, id_section, id_article) OVERRIDING SYSTEM VALUE VALUES
  (197, 1, 3, 185000, 76, 25),  -- RE-003
  (198, 2, 8, 78000, 76, 26),  -- RE-004
  (199, 3, 3, 78000, 76, 33),  -- CR-001
  (200, 4, 60, 3500, 76, 36),  -- CR-004
  (201, 5, 150, 1900, 76, 38),  -- CR-006
  (202, 1, NULL, 25000, 77, 74),  -- MO-004
  (203, 2, NULL, 7500, 77, 80);  -- MO-010
INSERT INTO ligne_mo (id_ligne, nb_jours, nb_personnes) VALUES
  (202, 10, 3),
  (203, 10, 2);

-- FAC-2026-0015 | CLI-009 | devis DEV-2026-0016 | TTC 8585000
INSERT INTO document (id_document, type_document, numero, date_creation, date_emission, remise_type, remise_valeur,
  motif_exoneration, id_client, id_adresse_facturation, id_adresse_execution, id_taux) OVERRIDING SYSTEM VALUE
VALUES (45, 'FACTURE', 'FAC-2026-0015', '2026-07-20', '2026-07-20', NULL, 0, 'Exonération de TVA : projet financé par un bailleur de fonds international (convention fictive n° CF-2026-014)', 9, 14, 15, NULL);
INSERT INTO facture (id_document, statut_facture, id_devis_origine) VALUES (45, 'BROUILLON', 16);
INSERT INTO section (id_section, numero_ordre, titre, id_document) OVERRIDING SYSTEM VALUE VALUES
  (78, 1, 'I – Fournitures', 45),
  (79, 2, 'II – Prestations', 45);
INSERT INTO ligne (id_ligne, numero_ordre, quantite, prix_unitaire_applique, id_section, id_article) OVERRIDING SYSTEM VALUE VALUES
  (204, 1, 10, 550000, 78, 2),  -- MI-002
  (205, 2, 10, 145000, 78, 14),  -- PE-002
  (206, 3, 10, 110000, 78, 44),  -- LO-002
  (207, 4, 10, 14500, 78, 45),  -- LO-003
  (208, 1, 10, 15000, 79, 61),  -- PR-001
  (209, 2, 2, 120000, 79, 67);  -- PR-007

-- FAC-2026-0016 | CLI-013 | devis DEV-2026-0017 | TTC 1382108
INSERT INTO document (id_document, type_document, numero, date_creation, date_emission, remise_type, remise_valeur,
  motif_exoneration, id_client, id_adresse_facturation, id_adresse_execution, id_taux) OVERRIDING SYSTEM VALUE
VALUES (46, 'FACTURE', 'FAC-2026-0016', '2026-08-05', '2026-08-05', NULL, 0, NULL, 13, 20, NULL, 1);
INSERT INTO facture (id_document, statut_facture, id_devis_origine) VALUES (46, 'BROUILLON', 17);
INSERT INTO section (id_section, numero_ordre, titre, id_document) OVERRIDING SYSTEM VALUE VALUES
  (80, 1, 'I – Fournitures', 46),
  (81, 2, 'II – Main-d''œuvre', 46);
INSERT INTO ligne (id_ligne, numero_ordre, quantite, prix_unitaire_applique, id_section, id_article) OVERRIDING SYSTEM VALUE VALUES
  (210, 1, 1, 480000, 80, 57),  -- EL-007
  (211, 2, 4, 85000, 80, 56),  -- EL-006
  (212, 3, 2, 38000, 80, 58),  -- EL-008
  (213, 4, 2, 24000, 80, 59),  -- EL-009
  (214, 5, 10, 9500, 80, 60),  -- EL-010
  (215, 1, NULL, 15000, 81, 78);  -- MO-008
INSERT INTO ligne_mo (id_ligne, nb_jours, nb_personnes) VALUES
  (215, 4, 2);

-- FAC-2026-0017 | CLI-014 | devis DEV-2026-0018 | TTC 788481
INSERT INTO document (id_document, type_document, numero, date_creation, date_emission, remise_type, remise_valeur,
  motif_exoneration, id_client, id_adresse_facturation, id_adresse_execution, id_taux) OVERRIDING SYSTEM VALUE
VALUES (47, 'FACTURE', 'FAC-2026-0017', '2026-08-20', '2026-08-20', 'POURCENT', 5, NULL, 14, 22, NULL, 1);
INSERT INTO facture (id_document, statut_facture, id_devis_origine) VALUES (47, 'BROUILLON', 18);
INSERT INTO section (id_section, numero_ordre, titre, id_document) OVERRIDING SYSTEM VALUE VALUES
  (82, 1, 'I – Prestations', 47),
  (83, 2, 'II – Fournitures', 47);
INSERT INTO ligne (id_ligne, numero_ordre, quantite, prix_unitaire_applique, id_section, id_article) OVERRIDING SYSTEM VALUE VALUES
  (216, 1, 8, 60000, 82, 65),  -- PR-005
  (217, 2, 4, 25000, 82, 66),  -- PR-006
  (218, 1, 8, 14500, 83, 45);  -- LO-003

-- FAC-2026-0018 | CLI-016 | vente directe | TTC 590288
INSERT INTO document (id_document, type_document, numero, date_creation, date_emission, remise_type, remise_valeur,
  motif_exoneration, id_client, id_adresse_facturation, id_adresse_execution, id_taux) OVERRIDING SYSTEM VALUE
VALUES (48, 'FACTURE', 'FAC-2026-0018', '2026-10-14', '2026-10-14', NULL, 0, NULL, 16, 25, NULL, 1);
INSERT INTO facture (id_document, statut_facture, id_devis_origine) VALUES (48, 'BROUILLON', NULL);
INSERT INTO section (id_section, numero_ordre, titre, id_document) OVERRIDING SYSTEM VALUE VALUES
  (84, 1, 'I – Fournitures', 48),
  (85, 2, 'II – Prestations', 48);
INSERT INTO ligne (id_ligne, numero_ordre, quantite, prix_unitaire_applique, id_section, id_article) OVERRIDING SYSTEM VALUE VALUES
  (219, 1, 1, 385000, 84, 1),  -- MI-001
  (220, 2, 1, 95000, 84, 43),  -- LO-001
  (221, 1, 1, 15000, 85, 61);  -- PR-001

-- FAC-2026-0019 | CLI-007 | vente directe | TTC 560475
INSERT INTO document (id_document, type_document, numero, date_creation, date_emission, remise_type, remise_valeur,
  motif_exoneration, id_client, id_adresse_facturation, id_adresse_execution, id_taux) OVERRIDING SYSTEM VALUE
VALUES (49, 'FACTURE', 'FAC-2026-0019', '2026-11-25', '2026-11-25', NULL, 0, NULL, 7, 11, NULL, 1);
INSERT INTO facture (id_document, statut_facture, id_devis_origine) VALUES (49, 'BROUILLON', NULL);
INSERT INTO section (id_section, numero_ordre, titre, id_document) OVERRIDING SYSTEM VALUE VALUES
  (86, 1, 'I – Fournitures', 49),
  (87, 2, 'II – Prestations', 49);
INSERT INTO ligne (id_ligne, numero_ordre, quantite, prix_unitaire_applique, id_section, id_article) OVERRIDING SYSTEM VALUE VALUES
  (222, 1, 1, 330000, 86, 3),  -- MI-003
  (223, 2, 1, 125000, 86, 17),  -- PE-005
  (224, 1, 1, 15000, 87, 61);  -- PR-001

-- brouillon | CLI-015 | devis DEV-2026-0020 | TTC 1571715
INSERT INTO document (id_document, type_document, numero, date_creation, date_emission, remise_type, remise_valeur,
  motif_exoneration, id_client, id_adresse_facturation, id_adresse_execution, id_taux) OVERRIDING SYSTEM VALUE
VALUES (50, 'FACTURE', NULL, '2026-12-04', NULL, NULL, 0, NULL, 15, 23, 24, 1);
INSERT INTO facture (id_document, statut_facture, id_devis_origine) VALUES (50, 'BROUILLON', 20);
INSERT INTO section (id_section, numero_ordre, titre, id_document) OVERRIDING SYSTEM VALUE VALUES
  (88, 1, 'I – Fournitures', 50),
  (89, 2, 'II – Main-d''œuvre', 50);
INSERT INTO ligne (id_ligne, numero_ordre, quantite, prix_unitaire_applique, id_section, id_article) OVERRIDING SYSTEM VALUE VALUES
  (225, 1, 12, 62000, 88, 31),  -- RE-009
  (226, 2, 2, 135000, 88, 32),  -- RE-010
  (227, 3, 2, 52000, 88, 8),  -- MI-008
  (228, 1, NULL, 25000, 89, 74);  -- MO-004
INSERT INTO ligne_mo (id_ligne, nb_jours, nb_personnes) VALUES
  (228, 4, 2);

-- Statuts finaux (RG-12). Les factures 10 et 13 restent EMISE jusqu'à l'insertion de leur avoir.
UPDATE facture SET statut_facture = 'EMISE' WHERE id_document IN (38, 39, 40, 40, 43, 43, 49);
UPDATE facture SET statut_facture = 'PARTIELLEMENT_PAYEE' WHERE id_document IN (35, 36, 45);
UPDATE facture SET statut_facture = 'PAYEE' WHERE id_document IN (31, 32, 33, 34, 37, 41, 42, 44, 46, 47, 48);

-- ---------------------------------------------------------------------------------------------
-- 8. AVOIRS (2, en plus des 20 factures) : chacun annule intégralement une facture erronée (RG-15)
--    L'avoir est inséré, puis la facture corrigée passe à ANNULEE_PAR_AVOIR (comme emettre_document).
-- ---------------------------------------------------------------------------------------------
-- AV-2026-0001 | annule FAC-2026-0010 | CLI-010 | TTC 6286097
INSERT INTO document (id_document, type_document, numero, date_creation, date_emission, remise_type, remise_valeur,
  motif_exoneration, id_client, id_adresse_facturation, id_adresse_execution, id_taux) OVERRIDING SYSTEM VALUE
VALUES (51, 'AVOIR', 'AV-2026-0001', '2026-06-03', '2026-06-03', 'POURCENT', 4, NULL, 10, 16, NULL, 1);
INSERT INTO section (id_section, numero_ordre, titre, id_document) OVERRIDING SYSTEM VALUE VALUES
  (90, 1, 'I – Fournitures', 51),
  (91, 2, 'II – Prestations', 51);
INSERT INTO ligne (id_ligne, numero_ordre, quantite, prix_unitaire_applique, id_section, id_article) OVERRIDING SYSTEM VALUE VALUES
  (229, 1, 4, 1150000, 90, 5),  -- MI-005
  (230, 2, 3, 145000, 90, 14),  -- PE-002
  (231, 3, 3, 52000, 90, 8),  -- MI-008
  (232, 4, 3, 85000, 90, 56),  -- EL-006
  (233, 1, 3, 15000, 91, 61);  -- PR-001
INSERT INTO avoir (id_document, motif, id_facture_corrigee) VALUES (51, 'Erreur de quantité (4 stations de travail facturées au lieu de 3) : annulation de la facture et réémission d''une facture corrigée', 40);

-- AV-2026-0002 | annule FAC-2026-0013 | CLI-012 | TTC 3268905
INSERT INTO document (id_document, type_document, numero, date_creation, date_emission, remise_type, remise_valeur,
  motif_exoneration, id_client, id_adresse_facturation, id_adresse_execution, id_taux) OVERRIDING SYSTEM VALUE
VALUES (52, 'AVOIR', 'AV-2026-0002', '2026-07-01', '2026-07-01', 'POURCENT', 3, NULL, 12, 18, 19, 1);
INSERT INTO section (id_section, numero_ordre, titre, id_document) OVERRIDING SYSTEM VALUE VALUES
  (92, 1, 'I – Fournitures', 52),
  (93, 2, 'II – Main-d''œuvre', 52);
INSERT INTO ligne (id_ligne, numero_ordre, quantite, prix_unitaire_applique, id_section, id_article) OVERRIDING SYSTEM VALUE VALUES
  (234, 1, 3, 185000, 92, 25),  -- RE-003
  (235, 2, 8, 78000, 92, 26),  -- RE-004
  (236, 3, 3, 78000, 92, 33),  -- CR-001
  (237, 4, 60, 3800, 92, 36),  -- CR-004
  (238, 5, 150, 1900, 92, 38),  -- CR-006
  (239, 1, NULL, 25000, 93, 74),  -- MO-004
  (240, 2, NULL, 7500, 93, 80);  -- MO-010
INSERT INTO ligne_mo (id_ligne, nb_jours, nb_personnes) VALUES
  (239, 10, 3),
  (240, 10, 2);
INSERT INTO avoir (id_document, motif, id_facture_corrigee) VALUES (52, 'Prix unitaire erroné sur les prises murales RJ45 (3 800 au lieu de 3 500) : annulation de la facture et réémission d''une facture corrigée', 43);

UPDATE facture SET statut_facture = 'ANNULEE_PAR_AVOIR' WHERE id_document IN (40, 43);

-- ---------------------------------------------------------------------------------------------
-- 9. RÈGLEMENTS (25) (RG-18) : le déclencheur trg_reglement_plafond vérifie que la somme ne dépasse pas le TTC
-- ---------------------------------------------------------------------------------------------
INSERT INTO reglement (date_reglement, montant, mode_reglement, reference, id_facture) VALUES
  ('2026-01-30', 400000, 'ESPECES', 'REC-ESP-0001', 31),
  ('2026-02-12', 494017, 'VIREMENT', 'VIR-2026-0001', 31),
  ('2026-02-12', 706557, 'MOBILE_MONEY', 'MM-2026-0212-0007', 32),
  ('2026-02-26', 706556, 'MOBILE_MONEY', 'MM-2026-0226-0011', 32),
  ('2026-03-02', 3052532, 'VIREMENT', 'VIR-2026-0002', 33),
  ('2026-03-16', 3052531, 'VIREMENT', 'VIR-2026-0003', 33),
  ('2026-03-18', 1791767, 'CHEQUE', 'CHQ-0045123', 34),
  ('2026-04-02', 1791767, 'VIREMENT', 'VIR-2026-0004', 34),
  ('2026-04-10', 172197, 'VIREMENT', 'VIR-2026-0005', 35),
  ('2026-04-20', 1126913, 'CHEQUE', 'CHQ-0078841', 36),
  ('2026-04-25', 1001299, 'VIREMENT', 'VIR-2026-0006', 37),
  ('2026-05-12', 667533, 'ESPECES', 'REC-ESP-0002', 37),
  ('2026-06-15', 3478704, 'VIREMENT', 'VIR-2026-0007', 41),
  ('2026-06-18', 1392244, 'MOBILE_MONEY', 'OM-2026-0618-0031', 42),
  ('2026-06-30', 1490873, 'VIREMENT', 'VIR-2026-0008', 41),
  ('2026-07-02', 1392244, 'MOBILE_MONEY', 'OM-2026-0702-0044', 42),
  ('2026-07-10', 1624042, 'VIREMENT', 'VIR-2026-0009', 44),
  ('2026-07-28', 1624042, 'VIREMENT', 'VIR-2026-0010', 44),
  ('2026-08-12', 552843, 'VIREMENT', 'VIR-2026-0012', 46),
  ('2026-08-15', 4292500, 'VIREMENT', 'VIR-2026-0011', 45),
  ('2026-09-01', 414632, 'CHEQUE', 'CHQ-0091207', 46),
  ('2026-09-03', 788481, 'VIREMENT', 'VIR-2026-0013', 47),
  ('2026-09-20', 414633, 'ESPECES', 'REC-ESP-0003', 46),
  ('2026-10-14', 354173, 'MOBILE_MONEY', 'MM-2026-1014-0002', 48),
  ('2026-10-28', 236115, 'MOBILE_MONEY', 'MM-2026-1028-0009', 48);

-- ---------------------------------------------------------------------------------------------
-- 10. JOURNAL D'AUDIT (RG-20) : création et émission de chaque document, annulation par avoir
--     Utilisateurs : 2 = commercial (devis), 3 = comptable (factures, avoirs)
-- ---------------------------------------------------------------------------------------------
INSERT INTO journal (action, type_objet, id_objet, date_heure, id_utilisateur) VALUES
  ('CREATION', 'DEVIS', 1, '2026-01-12 09:00:00', 2),
  ('EMISSION', 'DEVIS', 1, '2026-01-14 10:30:00', 2),
  ('CREATION', 'DEVIS', 2, '2026-01-26 09:00:00', 2),
  ('EMISSION', 'DEVIS', 2, '2026-01-27 10:30:00', 2),
  ('CREATION', 'FACTURE', 31, '2026-01-28 11:00:00', 3),
  ('EMISSION', 'FACTURE', 31, '2026-01-28 11:30:00', 3),
  ('CREATION', 'DEVIS', 3, '2026-02-06 09:00:00', 2),
  ('EMISSION', 'DEVIS', 3, '2026-02-09 10:30:00', 2),
  ('CREATION', 'FACTURE', 32, '2026-02-10 11:00:00', 3),
  ('EMISSION', 'FACTURE', 32, '2026-02-10 11:30:00', 3),
  ('CREATION', 'DEVIS', 4, '2026-02-15 09:00:00', 2),
  ('EMISSION', 'DEVIS', 4, '2026-02-16 10:30:00', 2),
  ('CREATION', 'DEVIS', 5, '2026-02-20 09:00:00', 2),
  ('EMISSION', 'DEVIS', 5, '2026-02-23 10:30:00', 2),
  ('CREATION', 'FACTURE', 33, '2026-02-25 11:00:00', 3),
  ('EMISSION', 'FACTURE', 33, '2026-02-25 11:30:00', 3),
  ('CREATION', 'DEVIS', 6, '2026-03-09 09:00:00', 2),
  ('EMISSION', 'DEVIS', 6, '2026-03-10 10:30:00', 2),
  ('CREATION', 'FACTURE', 34, '2026-03-12 11:00:00', 3),
  ('EMISSION', 'FACTURE', 34, '2026-03-12 11:30:00', 3),
  ('CREATION', 'DEVIS', 7, '2026-03-16 09:00:00', 2),
  ('EMISSION', 'DEVIS', 7, '2026-03-18 10:30:00', 2),
  ('CREATION', 'FACTURE', 35, '2026-03-20 11:00:00', 3),
  ('EMISSION', 'FACTURE', 35, '2026-03-20 11:30:00', 3),
  ('CREATION', 'DEVIS', 8, '2026-03-27 09:00:00', 2),
  ('EMISSION', 'DEVIS', 8, '2026-03-30 10:30:00', 2),
  ('CREATION', 'FACTURE', 36, '2026-04-03 11:00:00', 3),
  ('EMISSION', 'FACTURE', 36, '2026-04-03 11:30:00', 3),
  ('CREATION', 'DEVIS', 9, '2026-04-07 09:00:00', 2),
  ('EMISSION', 'DEVIS', 9, '2026-04-08 10:30:00', 2),
  ('CREATION', 'FACTURE', 37, '2026-04-14 11:00:00', 3),
  ('EMISSION', 'FACTURE', 37, '2026-04-14 11:30:00', 3),
  ('CREATION', 'DEVIS', 10, '2026-04-17 09:00:00', 2),
  ('EMISSION', 'DEVIS', 10, '2026-04-20 10:30:00', 2),
  ('CREATION', 'DEVIS', 11, '2026-05-03 09:00:00', 2),
  ('EMISSION', 'DEVIS', 11, '2026-05-04 10:30:00', 2),
  ('CREATION', 'FACTURE', 38, '2026-05-06 11:00:00', 3),
  ('EMISSION', 'FACTURE', 38, '2026-05-06 11:30:00', 3),
  ('CREATION', 'DEVIS', 12, '2026-05-08 09:00:00', 2),
  ('EMISSION', 'DEVIS', 12, '2026-05-12 10:30:00', 2),
  ('CREATION', 'FACTURE', 39, '2026-05-20 11:00:00', 3),
  ('EMISSION', 'FACTURE', 39, '2026-05-20 11:30:00', 3),
  ('CREATION', 'DEVIS', 13, '2026-05-22 09:00:00', 2),
  ('EMISSION', 'DEVIS', 13, '2026-05-26 10:30:00', 2),
  ('CREATION', 'FACTURE', 40, '2026-05-28 11:00:00', 3),
  ('EMISSION', 'FACTURE', 40, '2026-05-28 11:30:00', 3),
  ('CREATION', 'AVOIR', 51, '2026-06-03 11:00:00', 3),
  ('EMISSION', 'AVOIR', 51, '2026-06-03 11:30:00', 3),
  ('ANNULATION', 'FACTURE', 40, '2026-06-03 11:35:00', 3),
  ('CREATION', 'DEVIS', 14, '2026-06-04 09:00:00', 2),
  ('CREATION', 'FACTURE', 41, '2026-06-04 11:00:00', 3),
  ('EMISSION', 'FACTURE', 41, '2026-06-04 11:30:00', 3),
  ('EMISSION', 'DEVIS', 14, '2026-06-09 10:30:00', 2),
  ('CREATION', 'FACTURE', 42, '2026-06-10 11:00:00', 3),
  ('EMISSION', 'FACTURE', 42, '2026-06-10 11:30:00', 3),
  ('CREATION', 'DEVIS', 15, '2026-06-22 09:00:00', 2),
  ('EMISSION', 'DEVIS', 15, '2026-06-23 10:30:00', 2),
  ('CREATION', 'FACTURE', 43, '2026-06-24 11:00:00', 3),
  ('EMISSION', 'FACTURE', 43, '2026-06-24 11:30:00', 3),
  ('CREATION', 'AVOIR', 52, '2026-07-01 11:00:00', 3),
  ('EMISSION', 'AVOIR', 52, '2026-07-01 11:30:00', 3),
  ('ANNULATION', 'FACTURE', 43, '2026-07-01 11:35:00', 3),
  ('CREATION', 'FACTURE', 44, '2026-07-02 11:00:00', 3),
  ('EMISSION', 'FACTURE', 44, '2026-07-02 11:30:00', 3),
  ('CREATION', 'DEVIS', 16, '2026-07-03 09:00:00', 2),
  ('EMISSION', 'DEVIS', 16, '2026-07-07 10:30:00', 2),
  ('CREATION', 'DEVIS', 17, '2026-07-17 09:00:00', 2),
  ('CREATION', 'FACTURE', 45, '2026-07-20 11:00:00', 3),
  ('EMISSION', 'FACTURE', 45, '2026-07-20 11:30:00', 3),
  ('EMISSION', 'DEVIS', 17, '2026-07-21 10:30:00', 2),
  ('CREATION', 'DEVIS', 18, '2026-08-03 09:00:00', 2),
  ('EMISSION', 'DEVIS', 18, '2026-08-04 10:30:00', 2),
  ('CREATION', 'FACTURE', 46, '2026-08-05 11:00:00', 3),
  ('EMISSION', 'FACTURE', 46, '2026-08-05 11:30:00', 3),
  ('CREATION', 'FACTURE', 47, '2026-08-20 11:00:00', 3),
  ('EMISSION', 'FACTURE', 47, '2026-08-20 11:30:00', 3),
  ('CREATION', 'DEVIS', 19, '2026-08-31 09:00:00', 2),
  ('EMISSION', 'DEVIS', 19, '2026-09-01 10:30:00', 2),
  ('CREATION', 'DEVIS', 20, '2026-09-18 09:00:00', 2),
  ('EMISSION', 'DEVIS', 20, '2026-09-22 10:30:00', 2),
  ('CREATION', 'DEVIS', 21, '2026-10-02 09:00:00', 2),
  ('EMISSION', 'DEVIS', 21, '2026-10-05 10:30:00', 2),
  ('CREATION', 'FACTURE', 48, '2026-10-14 11:00:00', 3),
  ('EMISSION', 'FACTURE', 48, '2026-10-14 11:30:00', 3),
  ('CREATION', 'DEVIS', 22, '2026-11-06 09:00:00', 2),
  ('EMISSION', 'DEVIS', 22, '2026-11-09 10:30:00', 2),
  ('CREATION', 'DEVIS', 23, '2026-11-13 09:00:00', 2),
  ('EMISSION', 'DEVIS', 23, '2026-11-16 10:30:00', 2),
  ('CREATION', 'DEVIS', 24, '2026-11-20 09:00:00', 2),
  ('EMISSION', 'DEVIS', 24, '2026-11-23 10:30:00', 2),
  ('CREATION', 'DEVIS', 25, '2026-11-25 09:00:00', 2),
  ('CREATION', 'FACTURE', 49, '2026-11-25 11:00:00', 3),
  ('EMISSION', 'FACTURE', 49, '2026-11-25 11:30:00', 3),
  ('EMISSION', 'DEVIS', 25, '2026-11-27 10:30:00', 2),
  ('CREATION', 'DEVIS', 26, '2026-11-30 09:00:00', 2),
  ('EMISSION', 'DEVIS', 26, '2026-12-01 10:30:00', 2),
  ('CREATION', 'DEVIS', 27, '2026-12-02 09:00:00', 2),
  ('CREATION', 'DEVIS', 28, '2026-12-02 09:00:00', 2),
  ('EMISSION', 'DEVIS', 27, '2026-12-03 10:30:00', 2),
  ('CREATION', 'DEVIS', 29, '2026-12-04 09:00:00', 2),
  ('CREATION', 'FACTURE', 50, '2026-12-04 11:00:00', 3),
  ('CREATION', 'DEVIS', 30, '2026-12-05 09:00:00', 2);

-- ----------------------------------------------------------------------------------------------------------------------
-- 11. COMPTEURS (RG-14) : alignés sur le dernier numéro attribué, pour que emettre_document continue sans trou
-- ----------------------------------------------------------------------------------------------------------------------
INSERT INTO compteur (type_document, annee, dernier_numero) VALUES ('DEVIS', 2026, 27), ('FACTURE', 2026, 19), ('AVOIR', 2026, 2);

-- ---------------------------------------------------------------------------------------------
-- 12. SÉQUENCES : recalées sur les identifiants explicites
-- ---------------------------------------------------------------------------------------------
SELECT setval(pg_get_serial_sequence('unite', 'id_unite'), (SELECT MAX(id_unite) FROM unite));
SELECT setval(pg_get_serial_sequence('famille', 'id_famille'), (SELECT MAX(id_famille) FROM famille));
SELECT setval(pg_get_serial_sequence('taux_tva', 'id_taux'), (SELECT MAX(id_taux) FROM taux_tva));
SELECT setval(pg_get_serial_sequence('client', 'id_client'), (SELECT MAX(id_client) FROM client));
SELECT setval(pg_get_serial_sequence('adresse', 'id_adresse'), (SELECT MAX(id_adresse) FROM adresse));
SELECT setval(pg_get_serial_sequence('article', 'id_article'), (SELECT MAX(id_article) FROM article));
SELECT setval(pg_get_serial_sequence('document', 'id_document'), (SELECT MAX(id_document) FROM document));
SELECT setval(pg_get_serial_sequence('section', 'id_section'), (SELECT MAX(id_section) FROM section));
SELECT setval(pg_get_serial_sequence('ligne', 'id_ligne'), (SELECT MAX(id_ligne) FROM ligne));

-- ---------------------------------------------------------------------------------------------
-- 13. CONTRÔLES : « obtenu » doit être égal à « attendu » (EBD-12)
-- ---------------------------------------------------------------------------------------------
SELECT 'clients' AS element, COUNT(*) AS obtenu, 25 AS attendu FROM client
UNION ALL SELECT 'articles', COUNT(*), 80 FROM article
UNION ALL SELECT 'familles (6 au moins)', COUNT(*), 8 FROM famille
UNION ALL SELECT 'devis', COUNT(*), 30 FROM devis
UNION ALL SELECT 'factures', COUNT(*), 20 FROM facture
UNION ALL SELECT 'avoirs', COUNT(*), 2 FROM avoir
UNION ALL SELECT 'reglements', COUNT(*), 25 FROM reglement
UNION ALL SELECT 'utilisateurs', COUNT(*), 3 FROM utilisateur;

-- Devis de référence CT-01 : 765000 / 15300 / 749700 / 144317 / 894017
SELECT * FROM v_totaux_document WHERE id_document = 1;

-- Aucune facture ne doit être sur-payée (solde_restant >= 0)
SELECT d.numero, s.total_ttc, s.total_regle, s.solde_restant, f.statut_facture
FROM v_solde_facture s JOIN document d USING (id_document) JOIN facture f USING (id_document)
ORDER BY d.numero NULLS LAST;

COMMIT;


--=========================================================================================================================
