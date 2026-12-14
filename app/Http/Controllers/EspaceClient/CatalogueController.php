<?php

namespace App\Http\Controllers\EspaceClient;

use App\Http\Controllers\Controller;
use App\Models\Article;
use App\Models\Famille;
use App\Support\Panier;
use Illuminate\Http\Request;

/** Catalogue public : visible sans compte. */
class CatalogueController extends Controller
{
    public function index(Request $request)
    {
        $filtres = $request->validate([
            'q'       => 'nullable|max:100',
            'famille' => 'nullable|integer',
        ]);

        $requete = Panier::articlesVendables()->orderBy('designation');

        if (!empty($filtres['q'])) {
            $mot = '%' . $filtres['q'] . '%';
            // ilike = « like » sans tenir compte des majuscules (PostgreSQL)
            $requete->where(fn ($w) => $w->where('designation', 'ilike', $mot)
                ->orWhere('reference', 'ilike', $mot)
                ->orWhere('description', 'ilike', $mot));
        }
        if (!empty($filtres['famille'])) {
            $requete->where('id_famille', $filtres['famille']);
        }

        return view('catalogue.index', [
            'articles' => $requete->paginate(12)->withQueryString(),
            'familles' => Famille::where('type_famille', '<>', 'MAIN_OEUVRE')->orderBy('libelle')->get(),
            'taux'     => Panier::tauxEnVigueur(),
            'filtres'  => $filtres,
        ]);
    }

    public function voir(int $id)
    {
        $article = Panier::articlesVendables()->where('id_article', $id)->firstOrFail();   // 404 si non vendable

        return view('catalogue.voir', [
            'article' => $article,
            'taux'    => Panier::tauxEnVigueur(),
        ]);
    }
}
