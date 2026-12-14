<?php

// PROPOSITION de routes/web.php — à comparer avec le vôtre, puis à adopter si vous êtes d'accord.
// Changements : (1) les droits suivent RG-19 : le COMPTABLE gère factures, avoirs et règlements,
// le COMMERCIAL gère clients et devis ; (2) routes des bonus ajoutées ; (3) routes de test retirées.

use App\Http\Controllers\AdresseController;
use App\Http\Controllers\ArticleController;
use App\Http\Controllers\AvoirController;
use App\Http\Controllers\ClientController;
use App\Http\Controllers\ConnexionController;
use App\Http\Controllers\ContenuDevisController;
use App\Http\Controllers\DevisController;
use App\Http\Controllers\EntrepriseController;
use App\Http\Controllers\EnvoiEmailController;
use App\Http\Controllers\ExportController;
use App\Http\Controllers\FactureController;
use App\Http\Controllers\JournalController;
use App\Http\Controllers\PdfController;
use App\Http\Controllers\ReglementController;
use App\Http\Controllers\TableauDeBordController;
use App\Http\Controllers\VerificationController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\FamilleController;
use App\Http\Controllers\RapportsController;

Route::redirect('/', '/connexion');

// ---- Public -------------------------------------------------------------
Route::get('/connexion', [ConnexionController::class, 'afficher'])->name('login');
Route::post('/connexion', [ConnexionController::class, 'connecter']);
Route::post('/deconnexion', [ConnexionController::class, 'deconnecter']);

// Page ouverte par le QR code (EF-18) ; throttle = au plus 30 essais par minute et par adresse IP
Route::get('/verification/{numero}', [VerificationController::class, 'verifier'])
    ->where('numero', '[A-Z]{2,3}-[0-9]{4}-[0-9]{4}')
    ->middleware('throttle:30,1');

// ---- Tous les rôles : consultation --------------------------------------
Route::middleware(['auth', 'role:COMMERCIAL,COMPTABLE,ADMINISTRATEUR'])->group(function () {
    Route::get('/tableau-de-bord', [TableauDeBordController::class, 'afficher']);   // EF-15

    Route::get('/clients', [ClientController::class, 'index']);
    Route::get('/clients/{client}', [ClientController::class, 'voir'])->whereNumber('client');
    Route::get('/articles', [ArticleController::class, 'index']);

    Route::get('/devis', [DevisController::class, 'index']);
    Route::get('/devis/{devis}', [DevisController::class, 'voir'])->whereNumber('devis');
    Route::get('/factures', [FactureController::class, 'index']);
    Route::get('/factures/{facture}', [FactureController::class, 'voir'])->whereNumber('facture');
    Route::get('/avoirs', [AvoirController::class, 'index']);
    Route::get('/avoirs/{avoir}', [AvoirController::class, 'voir'])->whereNumber('avoir');

    Route::get('/devis/{devis}/pdf', [PdfController::class, 'devis'])->whereNumber('devis');
    Route::get('/factures/{facture}/pdf', [PdfController::class, 'facture'])->whereNumber('facture');
    Route::get('/avoirs/{avoir}/pdf', [PdfController::class, 'avoir'])->whereNumber('avoir');

    // Contenu d'un document (sections, lignes, remise) : ContenuDevisController vérifie lui-même
    // le rôle selon le type du document (devis : commercial ; facture/avoir : comptable).
    Route::post('/documents/{document}/sections', [ContenuDevisController::class, 'ajouterSection'])->whereNumber('document');
    Route::post('/documents/{document}/lignes', [ContenuDevisController::class, 'ajouterLigne'])->whereNumber('document');
    Route::put('/documents/{document}/remise', [ContenuDevisController::class, 'remise'])->whereNumber('document');
    Route::delete('/sections/{section}', [ContenuDevisController::class, 'supprimerSection'])->whereNumber('section');
    Route::delete('/lignes/{ligne}', [ContenuDevisController::class, 'supprimerLigne'])->whereNumber('ligne');
});

// ---- COMMERCIAL + ADMINISTRATEUR : clients et devis (RG-19) --------------
Route::middleware(['auth', 'role:COMMERCIAL,ADMINISTRATEUR'])->group(function () {
    Route::get('/clients/creer', [ClientController::class, 'creer']);
    Route::post('/clients', [ClientController::class, 'enregistrer']);
    Route::get('/clients/{client}/modifier', [ClientController::class, 'modifier'])->whereNumber('client');
    Route::put('/clients/{client}', [ClientController::class, 'mettreAjour'])->whereNumber('client');
    Route::post('/clients/{client}/adresses', [AdresseController::class, 'enregistrer'])->whereNumber('client');
    Route::delete('/adresses/{adresse}', [AdresseController::class, 'supprimer'])->whereNumber('adresse');

    Route::get('/clients/{client}/devis/creer', [DevisController::class, 'creer'])->whereNumber('client');
    Route::post('/clients/{client}/devis', [DevisController::class, 'enregistrer'])->whereNumber('client');
    Route::post('/devis/{devis}/emettre', [DevisController::class, 'emettre'])->whereNumber('devis');
    Route::post('/devis/{devis}/statut', [DevisController::class, 'statut'])->whereNumber('devis');
    Route::post('/devis/{devis}/dupliquer', [DevisController::class, 'dupliquer'])->whereNumber('devis');
    Route::post('/devis/{devis}/email', [EnvoiEmailController::class, 'devis'])->whereNumber('devis');   // EF-19
});

// ---- COMPTABLE + ADMINISTRATEUR : factures, avoirs, règlements (RG-19) ---
Route::middleware(['auth', 'role:COMPTABLE,ADMINISTRATEUR'])->group(function () {
    Route::post('/devis/{devis}/facturer', [FactureController::class, 'convertir'])->whereNumber('devis');
    Route::get('/clients/{client}/factures/creer', [FactureController::class, 'creerDirecte'])->whereNumber('client');
    Route::post('/clients/{client}/factures', [FactureController::class, 'enregistrerDirecte'])->whereNumber('client');
    Route::post('/factures/{facture}/emettre', [FactureController::class, 'emettre'])->whereNumber('facture');
    Route::post('/factures/{facture}/rectifier', [FactureController::class, 'rectifier'])->whereNumber('facture');
    Route::delete('/factures/{facture}', [FactureController::class, 'supprimer'])->whereNumber('facture');
    Route::post('/factures/{facture}/email', [EnvoiEmailController::class, 'facture'])->whereNumber('facture');   // EF-19

    Route::post('/factures/{facture}/reglements', [ReglementController::class, 'enregistrer'])->whereNumber('facture');

    Route::post('/factures/{facture}/avoir', [AvoirController::class, 'creer'])->whereNumber('facture');
    Route::post('/avoirs/{avoir}/emettre', [AvoirController::class, 'emettre'])->whereNumber('avoir');
    Route::delete('/avoirs/{avoir}', [AvoirController::class, 'supprimer'])->whereNumber('avoir');
    Route::put('/avoirs/{avoir}/motif', [AvoirController::class, 'motif'])->whereNumber('avoir');
    Route::post('/avoirs/{avoir}/email', [EnvoiEmailController::class, 'avoir'])->whereNumber('avoir');         // EF-19

    Route::get('/exports/documents', [ExportController::class, 'formulaire']);                                   // EF-16
    Route::get('/exports/documents/telecharger', [ExportController::class, 'documents']);

    Route::get('/rapports', [RapportsController::class, 'index']);
    Route::get('/rapports/{code}', [RapportsController::class, 'voir'])->where('code', '[Qq](10|[1-9])');
    Route::get('/rapports/{code}/csv', [RapportsController::class, 'csv'])->where('code', '[Qq](10|[1-9])');

});

// ---- ADMINISTRATEUR seul ---------------------------------------------------
Route::middleware(['auth', 'role:ADMINISTRATEUR'])->group(function () {
    Route::delete('/clients/{client}', [ClientController::class, 'supprimer'])->whereNumber('client');

    Route::get('/articles/creer', [ArticleController::class, 'creer']);
    Route::post('/articles', [ArticleController::class, 'enregistrer']);
    Route::get('/articles/{id}/modifier', [ArticleController::class, 'modifier'])->whereNumber('article');
    Route::put('/articles/{id}', [ArticleController::class, 'mettreAjour'])->whereNumber('article');

    Route::get('/entreprise', [EntrepriseController::class, 'modifier']);
    Route::put('/entreprise', [EntrepriseController::class, 'mettreAJour']);
    Route::post('/entreprise/telephones', [EntrepriseController::class, 'ajouterTelephone']);
    Route::delete('/telephones/{telephone}', [EntrepriseController::class, 'supprimerTelephone'])->whereNumber('telephone');
    Route::post('/entreprise/comptes', [EntrepriseController::class, 'ajouterCompte']);
    Route::delete('/comptes/{compte}', [EntrepriseController::class, 'supprimerCompte'])->whereNumber('compte');

    Route::get('/journal', [JournalController::class, 'index']); // EF-17

    Route::get('/familles', [FamilleController::class, 'index']);
    Route::get('/familles/creer', [FamilleController::class, 'creer']);
    Route::post('/familles', [FamilleController::class, 'enregistrer']);
    Route::get('/familles/{id}/modifier', [FamilleController::class, 'modifier'])->whereNumber('id');
    Route::put('/familles/{id}', [FamilleController::class, 'mettreAJour'])->whereNumber('id');
    Route::post('/familles/{id}/desactiver', [FamilleController::class, 'desactiver'])->whereNumber('id');
    Route::post('/familles/{id}/reactiver', [FamilleController::class, 'reactiver'])->whereNumber('id');
});

require __DIR__ . '/espace_client.php';
