-- ============================================================
--  04_donnees_test.sql : données de référence (RG-5, RG-6, RG-17)
--  À exécuter après 03_vues_procedures.sql.
--  Le jeu d'essai CT-01 (765 000 / 15 300 / 749 700 / 144 317 / 894 017) sera ajouté ici.
-- ============================================================
INSERT INTO unite (code_unite, libelle) VALUES
  ('U','unité'), ('ml','mètre linéaire'), ('m²','mètre carré'),
  ('RQ','rouleau'), ('FF','forfait'), ('kg','kilogramme'),
  ('h','heure'), ('j','jour');

INSERT INTO famille (code_famille, libelle, type_famille) VALUES
  ('CABLAGE','Câblage','FOURNITURE'),
  ('APPAREILLAGE','Appareillage','FOURNITURE'),
  ('PROTECTION','Protection','FOURNITURE'),
  ('ECLAIRAGE','Éclairage','FOURNITURE'),
  ('MAIN_OEUVRE','Main-d''œuvre','MAIN_OEUVRE');

INSERT INTO taux_tva (taux, date_effet) VALUES (19.25, '2026-01-01');
