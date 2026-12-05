-- ============================================================
--  05_droits_application.sql : droits du compte utilisé par l'application Laravel
--  À exécuter en administrateur (postgres) APRÈS 01 à 04 :
--    psql -U postgres -d factures_devis -f 05_droits_application.sql
--  L'application ne se connecte jamais avec le super-utilisateur.
-- ============================================================
DO $$ BEGIN
  IF NOT EXISTS (SELECT 1 FROM pg_roles WHERE rolname = 'devis_app') THEN
    CREATE ROLE devis_app LOGIN PASSWORD 'changeme_2026';   -- à changer
  END IF;
END $$;

GRANT CONNECT ON DATABASE factures_devis TO devis_app;
GRANT USAGE ON SCHEMA public TO devis_app;
GRANT SELECT, INSERT, UPDATE, DELETE ON ALL TABLES IN SCHEMA public TO devis_app;
GRANT USAGE, SELECT ON ALL SEQUENCES IN SCHEMA public TO devis_app;
GRANT EXECUTE ON ALL ROUTINES IN SCHEMA public TO devis_app;   -- dont la procédure emettre_document

-- Le journal est en ajout seul (RG-20) ; un taux de TVA ne se modifie jamais (RG-17)
REVOKE UPDATE, DELETE ON journal  FROM devis_app;
REVOKE UPDATE, DELETE ON taux_tva FROM devis_app;
