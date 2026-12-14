<?php

namespace App\Http\Controllers\EspaceClient;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class ProfilController extends Controller
{
    public function modifier()
    {
        $compte = Auth::guard('client')->user();

        return view('espace-client.profil', ['compte' => $compte, 'client' => $compte->client]);
    }

    public function mettreAJour(Request $request)
    {
        $donnees = $request->validate([
            'nom'       => 'required|max:150',
            'telephone' => ['nullable', 'max:20', 'regex:/^[0-9 +().-]{8,20}$/'],
        ]);

        Auth::guard('client')->user()->client->update($donnees);

        return redirect('/espace-client/profil')->with('succes', 'Profil mis à jour.');
    }

    public function changerMotDePasse(Request $request)
    {
        $donnees = $request->validate([
            'mot_de_passe_actuel' => ['required', 'current_password:client'],   // vérifie l'ancien mot de passe
            'mot_de_passe'        => 'required|min:8|confirmed',
        ]);

        $compte = Auth::guard('client')->user();
        $compte->mot_de_passe_hash = Hash::make($donnees['mot_de_passe']);
        $compte->save();

        return redirect('/espace-client/profil')->with('succes', 'Mot de passe modifié.');
    }
}
