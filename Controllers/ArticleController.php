<?php

namespace App\Http\Controllers;

use App\Models\Article;
use Illuminate\Http\Request;

class ArticleController extends Controller{
    public function index(){
        return Article::all();
    }
    public function show($id){
        return Article::findOrFail($id);
    }
    public function store(Request $request){
        return Article::create($request->only([
            "reference",
            "designation",
            "prix_unitaire_ht",
            "actif",
            "id_famille",
            "id_unite",
        ]));
    }

    public function update(Request $request,$id){
        $article = Article::findOrFail($id);
        $article->update($request->only([
            "reference",
            "designation",
            "prix_unitaire_ht",
            "id_famille",
            "id_unite",
        ]));
        return $article;
    }
    public function destroy($id){
        $article = Article::findOrFail($id);
        $article->delete();
        return ["message"=>"Article supprime"];
    }
}