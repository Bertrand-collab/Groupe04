# NEXIS-GROUPE - Groupe 04

Application de gestion commerciale : clients, devis, factures, avoirs, règlements, stocks et comptabilité.

Branche de travail : `Nimpa`
Repo : https://github.com/Bertrand-collab/Groupe04

## Structure du projet
NEXIS-GROUPE/
├── Models/ # 21 Models Eloquent
├── Controllers/ # 22 Controllers (21 + Controller.php)
├── migrations/ # Migrations des tables
├── seeders/ # Seeders données de test
├── routes/
│ └── api.php # 21 apiResource = 105 routes API
├── 01_schema.sql
├── 02_contraintes_triggers.sql
├── 03_vues_procedures.sql
├── 04_donnees_test.sql / 04_donnes_test2.sql
├── 05_droits_application.sql
└── 06_requetes_metier.sql

## Models (21)

Adresse, Article, Avoir, Client, ComptePaiement, Compteur, Devis, Document, Entreprise, Facture, Famille, Journal, Ligne, LigneMo, Reglement, Section, TauxTva, Telephone, Unite, User, Utilisateur

## Controllers (21)

Chaque Controller expose les 5 actions standards :

- `index()` - GET /api/{ressource} - Liste tout
- `show($id)` - GET /api/{ressource}/{id} - Affiche un élément
- `store(Request)` - POST /api/{ressource} - Crée
- `update(Request, $id)` - PUT /api/{ressource}/{id} - Modifie
- `destroy($id)` - DELETE /api/{ressource}/{id} - Supprime

## Routes API (105 routes)

Base : `/api/`

| Ressource | Route |
| --- | --- |
| Adresses | `/api/adresses` |
| Articles | `/api/articles` |
| Avoirs | `/api/avoirs` |
| Clients | `/api/clients` |
| ComptePaiements | `/api/compte-paiements` |
| Compteurs | `/api/compteurs` |
| Devis | `/api/devis` |
| Documents | `/api/documents` |
| Entreprises | `/api/entreprises` |
| Factures | `/api/factures` |
| Familles | `/api/familles` |
| Journaux | `/api/journaux` |
| Lignes | `/api/lignes` |
| LigneMos | `/api/ligne-mos` |
| Reglements | `/api/reglements` |
| Sections | `/api/sections` |
| TauxTvas | `/api/taux-tvas` |
| Telephones | `/api/telephones` |
| Unites | `/api/unites` |
| Users | `/api/users` |
| Utilisateurs | `/api/utilisateurs` |

Exemple :
```bash
GET /api/clients
GET /api/clients/1
POST /api/clients
PUT /api/clients/1
DELETE /api/clients/1

Installation (projet Laravel complet)
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
php artisan serve

Base de données
Fichiers SQL fournis à la racine, à exécuter dans l'ordre :
01_schema.sql -> 02_contraintes_triggers.sql -> 03_vues_procedures.sql -> 04_donnees_test.sql -> 05_droits_application.sql -> 06_requetes_metier.sql

Auteur
Groupe 04 - Branche Nimpa

