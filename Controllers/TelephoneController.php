<?php

namespace App\Http\Controllers;

use App\Models\Telephone;
use Illuminate\Http\Request;

class TelephoneController extends Controller
{
    public function index()
    {
        return Telephone::all();
    }

    public function show($id)
    {
        return Telephone::findOrFail($id);
    }

    public function store(Request $request)
    {
        return Telephone::create($request->only([

        ]));
    }

    public function update(Request $request, $id)
    {
        $item = Telephone::findOrFail($id);
        $item->update($request->only([

        ]));
        return $item;
    }

    public function destroy($id)
    {
        $item = Telephone::findOrFail($id);
        $item->delete();
        return ['message' => 'Telephone supprime'];
    }
}
