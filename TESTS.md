### Test 5 : Connexion BDD PostgreSQL - OK (16/12/2026)
- PHP : pdo_pgsql présent
- PostgreSQL : 18.6, port 5432, LISTENING
- Base : Nexis_db
- Test PDO : ✅ Connexion PostgreSQL OK
- Tables trouvées : 33 tables, dont 21 tables métier + 4 vues (v_montant_ligne, v_solde_facture, v_sous_total_section, v_totaux_document) + tables système Laravel (migrations, jobs, cache, sessions, users)
- Conclusion : les packages Laravel illuminate/database via pdo_pgsql communiquent bien avec la base.