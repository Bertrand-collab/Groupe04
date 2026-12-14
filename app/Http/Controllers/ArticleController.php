<?php

namespace App\Http\Controllers;

use App\Models\Article;
use App\Models\Famille;
use App\Models\Unite;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class ArticleController extends Controller
{
    public function index()
    {
        $articles = Article::with(['famille.categorie', 'unite'])->orderBy('reference')->get();
        return view('articles.index', compact('articles'));
    }

    public function creer()
    {
        return view('articles.creer', [
            'article' => new Article(),
            'familles' => Famille::where('est_active', true)->with('categorie')->orderBy('libelle')->get(),
            'unites' => Unite::orderBy('libelle')->get(),
        ]);
    }

    public function enregistrer(Request $request)
    {
        $donnees = $this->valider($request);
        $donnees['actif'] = true;
        if ($request->hasFile('photo')) {
            $donnees['photo'] = $request->file('photo')->store('articles', 'public');
        }
        Article::create($donnees);
        return redirect('/articles')->with('succes', 'Article enregistré.');
    }

    public function modifier(int $id)
    {
        $article = Article::findOrFail($id);
        // On conserve la famille actuelle même si elle a été archivée.
        $familles = Famille::with('categorie')->where(function ($q) use ($article) {
            $q->where('est_active', true)->orWhere('id_famille', $article->id_famille);
        })->orderBy('libelle')->get();

        return view('articles.modifier', [
            'article' => $article,
            'familles' => $familles,
            'unites' => Unite::orderBy('libelle')->get(),
        ]);
    }

    public function mettreAjour(Request $request, int $id)
    {
        $article = Article::findOrFail($id);
        $donnees = $this->valider($request, $article);
        $donnees['actif'] = $request->boolean('actif');

        if ($request->hasFile('photo')) {
            $anciennePhoto = $article->photo;
            $donnees['photo'] = $request->file('photo')->store('articles', 'public');
            if ($anciennePhoto) {
                Storage::disk('public')->delete($anciennePhoto);
            }
        }

        $article->update($donnees);
        return redirect('/articles')->with('succes', 'Article modifié : ' . $article->reference);
    }

    private function valider(Request $request, ?Article $article = null): array
    {
        $familleRule = Rule::exists('famille', 'id_famille')->where('est_active', true);
        if ($article) {
            // Une famille archivée reste autorisée si elle est déjà associée à cet article.
            $familleRule = Rule::exists('famille', 'id_famille')->where(function ($q) use ($article) {
                $q->where('est_active', true)->orWhere('id_famille', $article->id_famille);
            });
        }

        return $request->validate([
            'reference' => ['required', 'max:30', Rule::unique('article', 'reference')->ignore($article?->id_article, 'id_article')],
            'designation' => ['required', 'max:200', Rule::unique('article', 'designation')->ignore($article?->id_article, 'id_article')],
            'prix_unitaire_ht' => 'required|integer|min:1',
            'id_famille' => ['required', 'integer', $familleRule],
            'id_unite' => 'required|exists:unite,id_unite',
            'photo' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:3072',
        ]);
    }
}
