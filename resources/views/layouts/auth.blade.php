<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('titre', 'Connexion')</title>
    @include('partials.style-gestion')
</head>
<body class="page-connexion">
    <div class="carte-connexion">
        @php($entrepriseGestion = \App\Models\Entreprise::courante())
        <div class="marque">{{ $entrepriseGestion->raison_sociale ?? 'Gestion des devis et factures' }}</div>
        @yield('contenu')
        <div class="pied">Projet pédagogique ENSPY – sans valeur commerciale ni fiscale</div>
    </div>
</body>
</html>
