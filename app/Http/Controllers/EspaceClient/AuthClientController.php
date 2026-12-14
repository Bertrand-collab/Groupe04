<?php

namespace App\Http\Controllers\EspaceClient;

use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\CompteClient;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/** Inscription, connexion et déconnexion des clients (guard « client », distinct du personnel). */
class AuthClientController extends Controller
{
    public function formulaireInscription()
    {
        return view('espace-client.inscription');
    }

    public function inscrire(Request $request)
    {
        $donnees = $request->validate([
            'type_client'  => 'required|in:PHYSIQUE,MORALE',
            'nom'          => 'required|max:150',
            'niu'          => 'required_if:type_client,MORALE|nullable|max:40',
            'telephone'    => ['nullable', 'max:20', 'regex:/^[0-9 +().-]{8,20}$/'],
            'email'        => 'required|email|max:150|unique:compte_client,email',
            'mot_de_passe' => 'required|min:8|confirmed',        // « confirmed » exige le champ mot_de_passe_confirmation
            'quartier'     => 'required|max:100',
            'ville'        => 'required|max:100',
            'complement'   => 'nullable|max:150',
            'consentement' => 'accepted',                         // case obligatoire (loi no 2024/017)
        ]);

        // Trois écritures liées : tout réussit ou rien n'est enregistré (transaction)
        $compte = DB::transaction(function () use ($donnees) {
            $client = Client::create([
                'code_client' => 'TMP-' . uniqid(),
                'type_client' => $donnees['type_client'],
                'nom'         => $donnees['nom'],
                'niu'         => $donnees['type_client'] === 'MORALE' ? $donnees['niu'] : null,
                'telephone'   => $donnees['telephone'] ?? null,
                'email'       => $donnees['email'],
            ]);
            $client->code_client = 'CLI-' . str_pad($client->id_client, 4, '0', STR_PAD_LEFT);
            $client->save();

            $client->adresses()->create([
                'type_adresse' => 'FACTURATION',
                'quartier'     => $donnees['quartier'],
                'ville'        => $donnees['ville'],
                'complement'   => $donnees['complement'] ?? null,
            ]);

            return CompteClient::create([
                'id_client'            => $client->id_client,
                'email'                => $donnees['email'],
                'mot_de_passe_hash'    => Hash::make($donnees['mot_de_passe']),   // jamais le mot de passe en clair
                'consentement_donnees' => now(),
            ]);
        });

        Auth::guard('client')->login($compte);
        $request->session()->regenerate();       // nouvel identifiant de session après connexion (sécurité)

        return redirect('/espace-client')->with('succes', 'Bienvenue ! Votre compte est créé.');
    }

    public function formulaireConnexion()
    {
        return view('espace-client.connexion');
    }

    public function connecter(Request $request)
    {
        $identifiants = $request->validate([
            'email'    => 'required|email',
            'password' => 'required',
        ]);
        $identifiants['actif'] = true;     // un compte fermé ne peut pas se connecter

        if (Auth::guard('client')->attempt($identifiants)) {
            $request->session()->regenerate();
            return redirect()->intended('/espace-client');     // retourne là où le client voulait aller
        }

        return back()->withInput($request->only('email'))
            ->withErrors(['email' => 'E-mail ou mot de passe incorrect.']);
    }

    public function deconnecter(Request $request)
    {
        Auth::guard('client')->logout();
        $request->session()->regenerateToken();      // on garde la session (le panier) mais on change le jeton CSRF

        return redirect('/catalogue')->with('succes', 'Vous êtes déconnecté.');
    }
}
