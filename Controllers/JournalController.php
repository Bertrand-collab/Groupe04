<?php

namespace App\Http\Controllers;

use App\Models\Journal;
use Illuminate\Http\Request;

class JournalController extends Controller
{
    public function index()
    {
        return Journal::all();
    }

    public function show($id)
    {
        return Journal::findOrFail($id);
    }

    public function store(Request $request)
    {
        return Journal::create($request->only([

        ]));
    }

    public function update(Request $request, $id)
    {
        $item = Journal::findOrFail($id);
        $item->update($request->only([

        ]));
        return $item;
    }

    public function destroy($id)
    {
        $item = Journal::findOrFail($id);
        $item->delete();
        return ['message' => 'Journal supprime'];
    }
}
