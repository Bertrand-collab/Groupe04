@php($entreprise = \App\Models\Entreprise::courante())
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    {{-- @yield('titre', 'Boutique') : le titre de la page ; « Boutique » s'il n'est pas fourni --}}
    <title>@yield('titre', 'Boutique') – {{ $entreprise->sigle ?? $entreprise->raison_sociale ?? 'Boutique' }}</title>
    @include('partials.style-client')
</head>
<body>
<header class="entete">
    <a href="/catalogue" class="marque">{{ $entreprise->sigle ?? $entreprise->raison_sociale ?? 'Boutique' }}</a>

    <nav class="menu">
        <a href="/catalogue">Catalogue</a>
        <a href="/panier">Panier ({{ \App\Support\Panier::nombreArticles() }})</a>

        {{-- @auth('client') : ce bloc ne s'affiche que si un CLIENT est connecté --}}
        @auth('client')
            <a href="/espace-client">Mon espace</a>
            <form method="POST" action="/espace-client/deconnexion" class="formulaire-en-ligne">
                @csrf
                <button type="submit" class="lien">Se déconnecter</button>
            </form>
        @else
            <a href="/espace-client/connexion">Connexion</a>
            <a href="/espace-client/inscription" class="bouton">Créer un compte</a>
        @endauth
    </nav>
</header>

<main class="contenu">
    @if (session('succes'))
        <div class="alerte alerte-succes">{{ session('succes') }}</div>
    @endif
    @if (session('erreur'))
        <div class="alerte alerte-erreur">{{ session('erreur') }}</div>
    @endif

    {{-- Chaque page vient remplir cet emplacement avec @section('contenu') --}}
    @yield('contenu')
</main>

<footer class="pied-page">
    Document généré dans le cadre d'un projet pédagogique ENSPY – sans valeur commerciale ni fiscale.
</footer>
</body>
</html>
