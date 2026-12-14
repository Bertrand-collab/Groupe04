<?php

// Routes du catalogue, du panier et de l'espace client.
// Installation : à la fin de routes/web.php, ajouter la ligne
//     require __DIR__ . '/espace_client.php';

use App\Http\Controllers\CommandesEnLigneController;
use App\Http\Controllers\EspaceClient\AdresseClientController;
use App\Http\Controllers\EspaceClient\AuthClientController;
use App\Http\Controllers\EspaceClient\CatalogueController;
use App\Http\Controllers\EspaceClient\CommandeController;
use App\Http\Controllers\EspaceClient\EspaceClientController;
use App\Http\Controllers\EspaceClient\PaiementController;
use App\Http\Controllers\EspaceClient\PanierController;
use App\Http\Controllers\EspaceClient\ProfilController;
use Illuminate\Support\Facades\Route;

// ---- Public : n'importe quel visiteur ------------------------------------
Route::get('/catalogue', [CatalogueController::class, 'index']);
Route::get('/catalogue/{id}', [CatalogueController::class, 'voir'])->whereNumber('id');

Route::get('/panier', [PanierController::class, 'index']);
Route::post('/panier/ajouter', [PanierController::class, 'ajouter']);
Route::post('/panier/vider', [PanierController::class, 'vider']);
Route::put('/panier/{id}', [PanierController::class, 'modifier'])->whereNumber('id');
Route::delete('/panier/{id}', [PanierController::class, 'retirer'])->whereNumber('id');

// ---- Espace client --------------------------------------------------------
Route::prefix('espace-client')->group(function () {

    // Visiteur non connecté seulement (« guest:client »). throttle:6,1 = 6 essais par minute et par IP.
    Route::middleware('guest:client')->group(function () {
        Route::get('/inscription', [AuthClientController::class, 'formulaireInscription']);
        Route::post('/inscription', [AuthClientController::class, 'inscrire'])->middleware('throttle:10,1');
        Route::get('/connexion', [AuthClientController::class, 'formulaireConnexion']);
        Route::post('/connexion', [AuthClientController::class, 'connecter'])->middleware('throttle:6,1');
    });

    // Client connecté seulement (« auth:client »)
    Route::middleware('auth:client')->group(function () {
        Route::post('/deconnexion', [AuthClientController::class, 'deconnecter']);

        Route::get('/', [EspaceClientController::class, 'accueil']);

        Route::get('/commande', [CommandeController::class, 'formulaire']);
        Route::post('/commande', [CommandeController::class, 'valider']);

        Route::get('/devis', [EspaceClientController::class, 'devis']);
        Route::get('/devis/{devis}', [EspaceClientController::class, 'voirDevis'])->whereNumber('devis');
        Route::post('/devis/{devis}/reponse', [EspaceClientController::class, 'repondreDevis'])->whereNumber('devis');
        Route::get('/devis/{devis}/pdf', [EspaceClientController::class, 'pdfDevis'])->whereNumber('devis');

        Route::get('/factures', [EspaceClientController::class, 'factures']);
        Route::get('/factures/{facture}', [EspaceClientController::class, 'voirFacture'])->whereNumber('facture');
        Route::get('/factures/{facture}/pdf', [EspaceClientController::class, 'pdfFacture'])->whereNumber('facture');
        Route::get('/factures/{facture}/payer', [PaiementController::class, 'formulaire'])->whereNumber('facture');
        Route::post('/factures/{facture}/payer', [PaiementController::class, 'payer'])->whereNumber('facture');

        Route::get('/commandes', [EspaceClientController::class, 'commandes']);

        Route::get('/adresses', [AdresseClientController::class, 'index']);
        Route::post('/adresses', [AdresseClientController::class, 'enregistrer']);
        Route::delete('/adresses/{adresse}', [AdresseClientController::class, 'supprimer'])->whereNumber('adresse');

        Route::get('/profil', [ProfilController::class, 'modifier']);
        Route::put('/profil', [ProfilController::class, 'mettreAJour']);
        Route::put('/profil/mot-de-passe', [ProfilController::class, 'changerMotDePasse']);
    });
});

// ---- Personnel : suivi des commandes en ligne (comptable et administrateur) -
Route::middleware(['auth', 'role:COMPTABLE,ADMINISTRATEUR'])->group(function () {
    Route::get('/commandes-en-ligne', [CommandesEnLigneController::class, 'index']);
    Route::post('/commandes-en-ligne/{id}/statut', [CommandesEnLigneController::class, 'statut'])->whereNumber('id');
});
