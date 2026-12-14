@extends('layouts.client')
@section('titre', 'Panier')

@section('contenu')
    <h1>Mon panier</h1>

    @if ($lignes->isEmpty())
        <p>Votre panier est vide. <a href="/catalogue">Voir le catalogue</a></p>
    @else
        <table class="tableau">
            <thead>
                <tr><th>Article</th><th class="droite">Prix HT</th><th>Quantité</th><th class="droite">Montant HT</th><th></th></tr>
            </thead>
            @foreach ($lignes as $l)
                <tr>
                    <td><a href="/catalogue/{{ $l->article->id_article }}">{{ $l->article->designation }}</a></td>
                    <td class="droite">@fcfa($l->article->prix_unitaire_ht)</td>
                    <td>
                        {{-- @method('PUT') : un formulaire HTML n'envoie que GET/POST ; Laravel lit ce champ caché pour comprendre PUT --}}
                        <form method="POST" action="/panier/{{ $l->article->id_article }}" class="formulaire-en-ligne">
                            @csrf @method('PUT')
                            <input type="number" name="quantite" value="{{ $l->quantite }}" min="0" max="9999" class="quantite">
                            <button type="submit" class="bouton bouton-secondaire">Mettre à jour</button>
                        </form>
                    </td>
                    <td class="droite">@fcfa($l->montant)</td>
                    <td>
                        <form method="POST" action="/panier/{{ $l->article->id_article }}">
                            @csrf @method('DELETE')
                            <button type="submit" class="lien">Retirer</button>
                        </form>
                    </td>
                </tr>
            @endforeach
            <tfoot>
                <tr><td colspan="3" class="droite">Total HT (estimation)</td><td class="droite">@fcfa($totaux['ht'])</td><td></td></tr>
                <tr><td colspan="3" class="droite">TVA {{ $taux ? rtrim(rtrim($taux->taux, '0'), '.') : 0 }} %</td><td class="droite">@fcfa($totaux['tva'])</td><td></td></tr>
                <tr class="total"><td colspan="3" class="droite">Total TTC</td><td class="droite">@fcfa($totaux['ttc'])</td><td></td></tr>
            </tfoot>
        </table>
        <p class="note">Estimation : le montant définitif figure sur la facture ou le devis.</p>

        <div class="actions">
            <a href="/catalogue" class="bouton bouton-secondaire">Continuer mes achats</a>
            <form method="POST" action="/panier/vider">@csrf <button type="submit" class="lien">Vider le panier</button></form>
            <a href="/espace-client/commande" class="bouton">Valider ma commande</a>
        </div>
    @endif
@endsection
