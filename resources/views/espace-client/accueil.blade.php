@extends('layouts.client')
@section('titre', 'Mon espace')

@section('contenu')
    <h1>Bonjour {{ $client->nom }}</h1>
    <p>Code client : {{ $client->code_client }}</p>

    <nav class="sous-menu">
        <a href="/espace-client/devis">Mes devis</a>
        <a href="/espace-client/factures">Mes factures</a>
        <a href="/espace-client/commandes">Mes commandes</a>
        <a href="/espace-client/adresses">Mes adresses</a>
        <a href="/espace-client/profil">Mon profil</a>
    </nav>

    <h2>À faire</h2>
    @if ($devisAttente->isEmpty() && $facturesAPayer->isEmpty())
        <p>Rien en attente. <a href="/catalogue">Parcourir le catalogue</a></p>
    @endif

    @foreach ($devisAttente as $d)
        <p class="a-faire">Devis {{ $d->numero }} en attente de votre réponse – <a href="/espace-client/devis/{{ $d->id_document }}">répondre</a></p>
    @endforeach
    @foreach ($facturesAPayer as $f)
        <p class="a-faire">Facture {{ $f->numero }} : reste à payer @fcfa($f->solde_restant) – <a href="/espace-client/factures/{{ $f->id_document }}/payer">payer</a></p>
    @endforeach

    @if ($commandesEnCours > 0)
        <p>{{ $commandesEnCours }} commande(s) en cours. <a href="/espace-client/commandes">Suivre</a></p>
    @endif
@endsection
