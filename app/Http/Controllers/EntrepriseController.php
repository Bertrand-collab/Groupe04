<?php

namespace App\Http\Controllers;

use App\Models\ComptePaiement;
use App\Models\Entreprise;
use App\Models\Telephone;
use Illuminate\Http\Request;

class EntrepriseController extends Controller
{
    public function modifier()
    {
        $entreprise = Entreprise::courante() ?? new Entreprise();

        return view('entreprise.modifier', [
            'entreprise' => $entreprise,
            'telephones' => $entreprise->exists ? $entreprise->telephones : collect(),
            'comptes'    => $entreprise->exists ? $entreprise->comptes : collect(),
        ]);
    }

    public function mettreAJour(Request $request)
    {
        $donnees = $request->validate([
            'raison_sociale'       => 'required|max:150',
            'sigle'                => 'nullable|max:20',
            'forme_juridique'      => 'required|max:30',
            'capital'              => 'required|integer|min:0',
            'slogan'               => 'nullable|max:255',
            'quartier'             => 'required|max:100',
            'ville'                => 'required|max:100',
            'boite_postale'        => 'nullable|max:30',
            'email'                => 'nullable|email|max:150',
            'site_web'             => 'nullable|max:150',
            'niu'                  => 'required|max:40',
            'rccm'                 => 'required|max:40',
            'signataire_nom'       => 'required|max:100',
            'signataire_qualite'   => 'required|max:100',
            'validite_devis_jours' => 'required|integer|min:1|max:365',
            'delais'               => 'nullable|max:255',
            'modes_paiement'       => 'nullable|max:255',
            'penalites_retard'     => 'nullable|max:255',
            'logo_png'             => 'nullable|image|mimes:png|max:2048',
            'logo_svg'             => 'nullable|file|mimes:svg|max:2048',
            'cachet_png'           => 'nullable|image|mimes:png|max:2048',
            'signature_png'        => 'nullable|image|mimes:png|max:2048',
        ]);

        foreach (['logo_svg', 'logo_png', 'cachet_png', 'signature_png'] as $champ) {
            if ($request->hasFile($champ)) {
                $donnees[$champ] = $request->file($champ)->store('entreprise', 'public');
            } else {
                unset($donnees[$champ]);
            }
        }

        $entreprise = Entreprise::courante() ?? new Entreprise();
        $entreprise->fill($donnees);
        $entreprise->save();

        return redirect('/entreprise')->with('succes', 'Paramètres de l\'entreprise enregistrés.');
    }

    public function ajouterTelephone(Request $request)
    {
        $entreprise = Entreprise::courante();

        if (!$entreprise) {
            return back()->with('erreur', 'Enregistrez d\'abord les paramètres de l\'entreprise.');
        }

        $donnees = $request->validate([
            'numero' => ['required', 'regex:/^\+237 6\d{2}( \d{2}){3}$/'],
        ], [
            'numero.regex' => 'Format attendu : +237 6XX XX XX XX (par exemple +237 600 00 00 01).',
        ]);

        $entreprise->telephones()->create($donnees);

        return redirect('/entreprise')->with('succes', 'Téléphone ajouté.');
    }

    public function supprimerTelephone(Telephone $telephone)
    {
        $telephone->delete();

        return redirect('/entreprise')->with('succes', 'Téléphone supprimé.');
    }

    public function ajouterCompte(Request $request)
    {
        $entreprise = Entreprise::courante();

        if (!$entreprise) {
            return back()->with('erreur', 'Enregistrez d\'abord les paramètres de l\'entreprise.');
        }

        $donnees = $request->validate([
            'type_compte'   => 'required|in:BANQUE,MOBILE_MONEY',
            'etablissement' => 'required|max:100',
            'numero_compte' => 'required|max:40',
        ]);

        $entreprise->comptes()->create($donnees);

        return redirect('/entreprise')->with('succes', 'Compte ajouté.');
    }

    public function supprimerCompte(ComptePaiement $compte)
    {
        $compte->delete();

        return redirect('/entreprise')->with('succes', 'Compte supprimé.');
    }
}