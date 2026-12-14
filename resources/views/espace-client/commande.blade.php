@extends('layouts.client')
@section('titre', 'Valider la commande')

@section('contenu')
    <h1>Valider ma commande</h1>
    @include('partials.erreurs')

    <table class="tableau">
        @foreach ($lignes as $l)
            <tr><td>{{ $l->article->designation }} × {{ $l->quantite }}</td><td class="droite">@fcfa($l->montant)</td></tr>
        @endforeach
        <tr class="total"><td class="droite">Total TTC (estimation)</td><td class="droite">@fcfa($totaux['ttc'])</td></tr>
    </table>

    <form method="POST" action="/espace-client/commande" class="formulaire">
        @csrf

        <fieldset>
            <legend>Réception</legend>
            <label class="case"><input type="radio" name="mode_livraison" value="LIVRAISON" @checked(old('mode_livraison', 'LIVRAISON') === 'LIVRAISON')> Livraison</label>
            <label class="case"><input type="radio" name="mode_livraison" value="RETRAIT" @checked(old('mode_livraison') === 'RETRAIT')> Retrait sur place</label>

            <label>Adresse de livraison
                <select name="id_adresse_livraison">
                    <option value="">— choisir —</option>
                    @foreach ($adresses as $a)
                        <option value="{{ $a->id_adresse }}" @selected((string) old('id_adresse_livraison') === (string) $a->id_adresse)>
                            {{ $a->quartier }}, {{ $a->ville }}{{ $a->complement ? ' – ' . $a->complement : '' }}
                        </option>
                    @endforeach
                </select>
            </label>
            <p class="note"><a href="/espace-client/adresses">Ajouter une adresse</a></p>
        </fieldset>

        <div class="actions">
            {{-- Deux boutons, un seul formulaire : « action » dit lequel a été cliqué --}}
            <button type="submit" name="action" value="acheter" class="bouton">Acheter et payer</button>
            <button type="submit" name="action" value="devis" class="bouton bouton-secondaire">Demander un devis</button>
        </div>
        <p class="note">« Acheter » crée votre facture tout de suite. « Demander un devis » nous laisse chiffrer votre besoin avant que vous vous engagiez.</p>
    </form>
@endsection
