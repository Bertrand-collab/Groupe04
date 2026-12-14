@extends('layouts.gestion')
@section('titre', 'Rapports')

@section('contenu')
    <h1>Rapports métier</h1>
    <p>Les dix requêtes de <code>05_requetes_metier.sql</code>, calculées en direct par la base de données.</p>

    <div class="grille-deux">
        @foreach ($rapports as $r)
            <section class="carte">
                <h2>{{ $r['code'] }}. {{ $r['titre'] }}</h2>
                <p>{{ $r['question'] }}</p>
                <p class="barre-actions">
                    <a href="/rapports/{{ strtolower($r['code']) }}" class="bouton">Ouvrir</a>
                    <a href="/rapports/{{ strtolower($r['code']) }}/csv" class="bouton bouton-secondaire">CSV</a>
                </p>
            </section>
        @endforeach
    </div>
@endsection
