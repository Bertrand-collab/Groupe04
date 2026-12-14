@php
    $utilisateur = auth()->user();
    $role = $utilisateur->role ?? '';
    $entrepriseGestion = \App\Models\Entreprise::courante();

    // Liste des adresses (GET) connues : permet de n'afficher un lien que si la page existe
    $adresses = array_keys(\Illuminate\Support\Facades\Route::getRoutes()->get('GET'));
    $existe = fn (string $adresse) => in_array($adresse, $adresses, true);
    $estUn  = fn (string ...$roles) => in_array($role, $roles, true);

    // Un lien du menu : texte, adresse, motif pour savoir s'il est « actif »
    $actif = fn (string $motif) => request()->is($motif) ? 'actif' : '';
@endphp
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    {{-- @yield('titre', 'Gestion') : le titre fourni par la page, ou « Gestion » à défaut --}}
    <title>@yield('titre', 'Gestion') – {{ $entrepriseGestion->sigle ?? 'Gestion' }}</title>
    @include('partials.style-gestion')
</head>
<body class="gestion">

{{-- Case cachée : sur téléphone, le bouton ☰ la coche et le menu apparaît (sans JavaScript) --}}
<input type="checkbox" id="menu-bascule" class="menu-bascule">

<div class="cadre-app">
    <aside class="barre-laterale">
        <a href="/tableau-de-bord" class="marque-gestion">
            {{ $entrepriseGestion->sigle ?? 'Gestion' }}
            <small>{{ $entrepriseGestion->raison_sociale ?? '' }}</small>
        </a>

        <a href="/tableau-de-bord" class="lien-menu {{ $actif('tableau-de-bord*') }}">Tableau de bord</a>

        <div class="groupe-menu">Ventes</div>
        <a href="/clients"  class="lien-menu {{ $actif('clients*') }}">Clients</a>
        <a href="/devis"    class="lien-menu {{ $actif('devis*') }}">Devis</a>
        <a href="/factures" class="lien-menu {{ $actif('factures*') }}">Factures</a>
        <a href="/avoirs"   class="lien-menu {{ $actif('avoirs*') }}">Avoirs</a>

        <div class="groupe-menu">Catalogue</div>
        <a href="/articles" class="lien-menu {{ $actif('articles*') }}">Articles</a>
        @if ($estUn('ADMINISTRATEUR'))
            <a href="/familles" class="lien-menu {{ $actif('familles*') }}">Familles</a>
        @endif

        @if ($estUn('COMPTABLE', 'ADMINISTRATEUR') && ($existe('commandes-en-ligne') || $existe('exports/documents') || $existe('rapports')))
            <div class="groupe-menu">Comptabilité</div>
            @if ($existe('commandes-en-ligne'))
                <a href="/commandes-en-ligne" class="lien-menu {{ $actif('commandes-en-ligne*') }}">Commandes en ligne</a>
            @endif
            @if ($existe('exports/documents'))
                <a href="/exports/documents" class="lien-menu {{ $actif('exports*') }}">Export CSV</a>
                @if ($existe('rapports'))
                    <a href="/rapports" class="lien-menu {{ $actif('rapports*') }}">Rapports</a>
                @endif
            @endif
        @endif

        @if ($estUn('ADMINISTRATEUR'))
            <div class="groupe-menu">Administration</div>
            @if ($existe('journal'))
                <a href="/journal" class="lien-menu {{ $actif('journal*') }}">Journal d'audit</a>
            @endif
            <a href="/entreprise" class="lien-menu {{ $actif('entreprise*') }}">Entreprise</a>
        @endif

        @if ($existe('catalogue'))
            <div class="groupe-menu">Boutique</div>
            <a href="/catalogue" class="lien-menu" target="_blank">Voir la boutique ↗</a>
        @endif
    </aside>

    <div class="zone-principale">
        <header class="barre-haute">
            <label for="menu-bascule" class="burger" aria-label="Ouvrir le menu">☰</label>
            <span class="titre-page">@yield('titre', 'Gestion')</span>

            <div class="utilisateur">
                <span>{{ $utilisateur->nom_complet ?? '' }} <span class="pastille">{{ $role }}</span></span>
                <form method="POST" action="/deconnexion">
                    @csrf
                    <button type="submit" class="bouton-secondaire">Se déconnecter</button>
                </form>
            </div>
        </header>

        <main class="contenu">
            {{-- Messages affichés ICI, une seule fois, pour toutes les pages --}}
            @if (session('succes'))
                <div class="alerte alerte-succes">{{ session('succes') }}</div>
            @endif
            @if (session('erreur'))
                <div class="alerte alerte-erreur">{{ session('erreur') }}</div>
            @endif
            @if ($errors->any())
                <div class="alerte alerte-erreur">
                    <ul>
                        @foreach ($errors->all() as $erreur)
                            <li>{{ $erreur }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            {{-- Chaque page vient remplir cet emplacement avec @section('contenu') --}}
            @yield('contenu')
        </main>
    </div>
</div>
</body>
</html>
