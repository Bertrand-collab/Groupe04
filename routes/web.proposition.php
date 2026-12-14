<?php

use App\Http\Controllers\ConnexionController;
use App\Http\Controllers\ClientController;
use App\Http\Controllers\AdresseController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ArticleController;
use App\Http\Controllers\DevisController;
use App\Http\Controllers\ContenuDevisController;
use App\Http\Controllers\FactureController;
use App\Http\Controllers\ReglementController;
use App\Http\Controllers\AvoirController;
use App\Http\Controllers\EntrepriseController;
use App\Http\Controllers\PdfController;


Route::redirect('/', '/connexion');

// connexion / déconnexion
Route::get('/connexion', [ConnexionController::class, 'afficher'])->name('login');
Route::post('/connexion', [ConnexionController::class, 'connecter']);
Route::post('/deconnexion', [ConnexionController::class, 'deconnecter']);

// tableau de bord : tout utilisateur connecté
Route::middleware('auth')->group(function() {
    Route::get('/tableau-de-bord', function () {
        return view('tableau-de-bord');
    });
});

// Consultation des clients : tout les rôles
Route::middleware(['auth', 'role:COMMERCIAL,COMPTABLE,ADMINISTRATEUR'])->group(function () {
    Route::get('/clients', [ClientController::class, 'index']);
    Route::get('/clients/{client}', [ClientController::class, 'voir'])->whereNumber('client');
    Route::get('/articles', [ArticleController::class, 'index']);

    Route::get('/devis', [DevisController::class, 'index']);
    Route::get('/devis/{devis}', [DevisController::class, 'voir'])->whereNumber('devis');

    Route::get('/factures', [FactureController::class, 'index']);
    Route::get('/factures/{facture}', [FactureController::class, 'voir'])->whereNumber('facture');

    Route::get('/avoirs', [AvoirController::class, 'index']);
    Route::get('/avoirs/{avoir}', [AvoirController::class, 'voir'])->whereNumber('avoir');

    Route::post('/documents/{document}/sections', [ContenuDevisController::class, 'ajouterSection'])->whereNumber('document');
    Route::post('/documents/{document}/lignes', [ContenuDevisController::class, 'ajouterLigne'])->whereNumber('document');
    Route::put('/documents/{document}/remise', [ContenuDevisController::class, 'remise'])->whereNumber('document');
    Route::delete('/sections/{section}', [ContenuDevisController::class, 'supprimerSection'])->whereNumber('section');
    Route::delete('/lignes/{ligne}', [ContenuDevisController::class, 'supprimerLigne'])->whereNumber('ligne');

    Route::get('/devis/{devis}/pdf', [PdfController::class, 'devis'])->whereNumber('devis');
    Route::get('/factures/{facture}/pdf', [PdfController::class, 'facture'])->whereNumber('facture');
    Route::get('/avoirs/{avoir}/pdf', [PdfController::class, 'avoir'])->whereNumber('avoir');
});

// Création, modification, adresse : commercial et administrateur
Route::middleware(['auth', 'role:COMMERCIAL,ADMINISTRATEUR'])->group(function () {
    Route::get('/clients/creer', [ClientController::class, 'creer']);
    Route::post('/clients', [ClientController::class, 'enregistrer']);
    Route::get('/clients/{client}/modifier', [ClientController::class, 'modifier']);
    Route::put('/clients/{client}', [ClientController::class, 'mettreAjour']);

    Route::post('/clients/{client}/adresses', [AdresseController::class, 'enregistrer']);
    Route::delete('/adresses/{adresse}', [AdresseController::class, 'supprimer']);

    Route::get('/clients/{client}/devis/creer', [DevisController::class, 'creer'])->whereNumber('client');
    Route::post('/clients/{client}/devis', [DevisController::class, 'enregistrer'])->whereNumber('client');

    Route::get('/clients/{client}/factures/creer', [FactureController::class, 'creerDirecte'])->whereNumber('client');
    Route::post('/clients/{client}/factures', [FactureController::class, 'enregistrerDirecte'])->whereNumber('client');
    Route::post('/factures/{facture}/rectifier', [FactureController::class, 'rectifier'])->whereNumber('facture');

    Route::post('/devis/{devis}/emettre', [DevisController::class, 'emettre'])->whereNumber('devis');
    Route::post('/devis/{devis}/statut', [DevisController::class, 'statut'])->whereNumber('devis');

    Route::post('/devis/{devis}/facturer', [FactureController::class, 'convertir'])->whereNumber('devis');
    Route::post('/factures/{facture}/emettre', [FactureController::class, 'emettre'])->whereNumber('facture');
    Route::delete('/factures/{facture}', [FactureController::class, 'supprimer'])->whereNumber('facture');

    Route::post('/factures/{facture}/reglements', [ReglementController::class, 'enregistrer'])->whereNumber('facture');

    Route::post('/factures/{facture}/avoir', [AvoirController::class,'creer'])->whereNumber('facture');
    Route::post('/avoirs/{avoir}/emettre', [AvoirController::class, 'emettre'])->whereNumber('avoir');
    Route::delete('/avoirs/{avoir}', [AvoirController::class, 'supprimer'])->whereNumber('avoir');

    Route::put('/avoirs/{avoir}/motif', [AvoirController::class, 'motif'])->whereNumber('avoir');

    Route::post('/devis/{devis}/dupliquer', [DevisController::class, 'dupliquer'])->whereNumber('devis');
});

// Suppression d'un client, création et modification d'un article : administrateur seulement
Route::middleware(['auth', 'role:ADMINISTRATEUR'])->group(function () {
    Route::delete('/clients/{client}', [ClientController::class, 'supprimer']);

    Route::get('/articles/creer', [ArticleController::class, 'creer']);
    Route::post('/articles', [ArticleController::class, 'enregistrer']);
    Route::get('/articles/{article}/modifier', [ArticleController::class, 'modifier']);
    Route::put('/articles/{article}', [ArticleController::class, 'mettreAjour']);

    Route::get('/entreprise', [EntrepriseController::class, 'modifier']);
    Route::put('/entreprise', [EntrepriseController::class, 'mettreAJour']);
    Route::post('/entreprise/telephones', [EntrepriseController::class, 'ajouterTelephone']);
    Route::delete('/telephones/{telephone}', [EntrepriseController::class, 'supprimerTelephone']);
    Route::post('/entreprise/comptes', [EntrepriseController::class, 'ajouterCompte']);
    Route::delete('/comptes/{compte}', [EntrepriseController::class, 'supprimerCompte']);
});


Route::middleware(['auth', 'role:ADMINISTRATEUR'])->group(function () {
    Route::get('/admin-test', function () {
        return 'Zone réservée aux administrateurs.';
    });
});

Route::middleware(['auth', 'role:COMMERCIAL,ADMINISTRATEUR'])->group(function () {
    Route::get('/devis-test', function () {
        return 'Zone devis.';
    });
});










