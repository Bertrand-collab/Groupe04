<?php

namespace App\Http\Controllers;

use App\Models\Famille;
use Illuminate\Http\Request;

class FamilleController extends Controller
{
    public function index()
    {
        return Famille::all();
    }

    public function show($id)
    {
        return Famille::findOrFail($id);
    }

    public function store(Request $request)
    {
        return Famille::create($request->only([
            'code_famille',
            'libelle',
            'type_famille',
        ]));
    }

    public function update(Request $request, $id)
    {
        $famille = Famille::findOrFail($id);

        $famille->update($request->only([
            'code_famille',
            'libelle',
            'type_famille',
        ]));

        return $famille;
    }

    public function destroy($id)
    {
        $famille = Famille::findOrFail($id);
        $famille->delete();

        return ['message' => 'Famille supprimee'];
    }
}