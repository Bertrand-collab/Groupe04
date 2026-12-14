<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ConnexionController extends Controller
{
    public function afficher()
    {
        return view('connexion');
    }

    public function connecter(Request $request)
    {
        $identifiants = $request->validate([
            'login' => 'required',
            'password' => 'required',
        ]);
        $identifiants['actif'] = true;

        if (Auth::attempt($identifiants)) {
            $request->session()->regenerate();
            return redirect('/tableau-de-bord');
        }

        return back()->withErrors(['login' => 'login ou mot de passe incorrect.']);
    }

    public function deconnecter(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect('/connexion');
    }
}
