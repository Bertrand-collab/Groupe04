<?php

namespace App\Http\Controllers;

use App\Models\Categorie;
use App\Models\Famille;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class FamilleController extends Controller
{
    public function index()
    {
        $familles = Famille::with('categorie')->withCount('articles')
            ->orderBy('id_categorie')->orderBy('libelle')->get();

        return view('familles.index', compact('familles'));
    }

    public function creer()
    {
        return view('familles.formulaire', [
            'famille' => new Famille(),
            'categories' => Categorie::orderBy('id_categorie')->get(),
            'types' => $this->typesFamille(),
        ]);
    }

    public function enregistrer(Request $request)
    {
        $donnees = $this->valider($request);
        $donnees['est_active'] = true;
        Famille::create($donnees);

        return redirect('/familles')->with('succes', 'Famille créée.');
    }

    public function modifier(int $id)
    {
        $famille = Famille::findOrFail($id);
        return view('familles.formulaire', [
            'famille' => $famille,
            'categories' => Categorie::orderBy('id_categorie')->get(),
            'types' => $this->typesFamille(),
        ]);
    }

    public function mettreAJour(Request $request, int $id)
    {
        $famille = Famille::findOrFail($id);
        $famille->update($this->valider($request, $famille));
        return redirect('/familles')->with('succes', 'Famille mise à jour.');
    }

    public function desactiver(int $id)
    {
        $famille = Famille::findOrFail($id);
        $famille->update(['est_active' => false]);
        return redirect('/familles')->with('succes', 'Famille archivée. Les articles et documents historiques sont conservés.');
    }

    public function reactiver(int $id)
    {
        $famille = Famille::findOrFail($id);
        $famille->update(['est_active' => true]);
        return redirect('/familles')->with('succes', 'Famille réactivée.');
    }

    private function valider(Request $request, ?Famille $famille = null): array
    {
        return $request->validate([
            'code_famille' => [
                'required', 'max:20',
                Rule::unique('famille', 'code_famille')->ignore($famille?->id_famille, 'id_famille'),
            ],
            'libelle' => [
                'required', 'max:80',
                Rule::unique('famille', 'libelle')->ignore($famille?->id_famille, 'id_famille'),
            ],
            'id_categorie' => ['required', 'integer', 'exists:categorie,id_categorie'],
            // Ce champ reste distinct de la catégorie : les triggers l'utilisent
            // pour appliquer le traitement particulier des lignes de main-d'œuvre.
            'type_famille' => ['required', Rule::in(['FOURNITURE', 'PRESTATION', 'MAIN_OEUVRE'])],
        ]);
    }

    private function typesFamille(): array
    {
        return [
            'FOURNITURE' => 'Fourniture',
            'PRESTATION' => 'Prestation',
            'MAIN_OEUVRE' => 'Main-d’œuvre',
        ];
    }
}
