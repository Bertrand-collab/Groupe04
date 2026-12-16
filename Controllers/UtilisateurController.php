<?php

namespace App\Http\Controllers;

use App\Models\Utilisateur;
use Illuminate\Http\Request;

class UtilisateurController extends Controller
{
    public function index()
    {
        return Utilisateur::all();
    }

    public function show($id)
    {
        return Utilisateur::findOrFail($id);
    }

    public function store(Request $request)
    {
        return Utilisateur::create($request->only([

        ]));
    }

    public function update(Request $request, $id)
    {
        $item = Utilisateur::findOrFail($id);
        $item->update($request->only([

        ]));
        return $item;
    }

    public function destroy($id)
    {
        $item = Utilisateur::findOrFail($id);
        $item->delete();
        return ['message' => 'Utilisateur supprime'];
    }
}
