<?php

namespace App\Http\Controllers;

use App\Models\LigneMo;
use Illuminate\Http\Request;

class LigneMoController extends Controller
{
    public function index()
    {
        return LigneMo::all();
    }

    public function show($id)
    {
        return LigneMo::findOrFail($id);
    }

    public function store(Request $request)
    {
        return LigneMo::create($request->only([

        ]));
    }

    public function update(Request $request, $id)
    {
        $item = LigneMo::findOrFail($id);
        $item->update($request->only([

        ]));
        return $item;
    }

    public function destroy($id)
    {
        $item = LigneMo::findOrFail($id);
        $item->delete();
        return ['message' => 'LigneMo supprime'];
    }
}
