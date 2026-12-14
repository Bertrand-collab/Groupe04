<?php

namespace App\Http\Controllers\EspaceClient;

use App\Http\Controllers\Controller;
use App\Support\Panier;
use Illuminate\Http\Request;

class PanierController extends Controller
{
    public function index()
    {
        $lignes = Panier::lignes();
        $taux   = Panier::tauxEnVigueur();

        return view('espace-client.panier', [
            'lignes' => $lignes,
            'taux'   => $taux,
            'totaux' => Panier::totaux($lignes, $taux),
        ]);
    }

    public function ajouter(Request $request)
    {
        $donnees = $request->validate([
            'id_article' => 'required|integer',
            'quantite'   => 'required|integer|min:1|max:' . Panier::QUANTITE_MAX,
        ]);

        // On vérifie que l'article est bien en vente avant de l'ajouter
        $article = Panier::articlesVendables()->where('id_article', $donnees['id_article'])->first();
        if ($article === null) {
            return back()->with('erreur', 'Cet article n\'est pas disponible.');
        }

        Panier::ajouter($article->id_article, $donnees['quantite']);

        return back()->with('succes', '« ' . $article->designation . ' » ajouté au panier.');
    }

    public function modifier(Request $request, int $id)
    {
        $donnees = $request->validate(['quantite' => 'required|integer|min:0|max:' . Panier::QUANTITE_MAX]);
        Panier::modifier($id, $donnees['quantite']);

        return redirect('/panier');
    }

    public function retirer(int $id)
    {
        Panier::retirer($id);

        return redirect('/panier');
    }

    public function vider()
    {
        Panier::vider();

        return redirect('/panier');
    }
}
