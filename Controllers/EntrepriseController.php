<?php

namespace App\Http\Controllers;

use App\Models\Entreprise;
use Illuminate\Http\Request;

class EntrepriseController extends Controller
{
    public function index()
    {
        return Entreprise::all();
    }

    public function show($id)
    {
        return Entreprise::findOrFail($id);
    }

    public function store(Request $request)
    {
        return Entreprise::create($request->only([

        ]));
    }

    public function update(Request $request, $id)
    {
        $item = Entreprise::findOrFail($id);
        $item->update($request->only([

        ]));
        return $item;
    }

    public function destroy($id)
    {
        $item = Entreprise::findOrFail($id);
        $item->delete();
        return ['message' => 'Entreprise supprime'];
    }
}
