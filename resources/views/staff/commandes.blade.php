@extends('layouts.gestion')

@section('titre', 'Commandes en ligne')

@section('contenu')
<h1>Commandes en ligne</h1>

<div class="table-defilante"><table>
    <tr><th>Facture</th><th>Client</th><th>Réception</th><th class="droite">Total TTC</th><th>Reste à payer</th><th>Statut</th></tr>
    @forelse ($commandes as $c)
        <tr>
            <td><a href="/factures/{{ $c->id_document }}">{{ $c->numero }}</a></td>
            <td>{{ $c->client }} {{ $c->telephone }}</td>
            <td>{{ $c->mode_livraison === 'RETRAIT' ? 'Retrait' : 'Livraison : ' . $c->quartier . ', ' . $c->ville }}</td>
            <td class="droite">@fcfa($c->total_ttc)</td>
            <td class="droite">@fcfa(max(0, $c->solde_restant))</td>
            <td>
                <form method="POST" action="/commandes-en-ligne/{{ $c->id_document }}/statut">
                    @csrf
                    <select name="statut_commande">
                        @foreach (['A_PREPARER', 'EN_PREPARATION', 'EXPEDIEE', 'LIVREE', 'ANNULEE'] as $s)
                            <option value="{{ $s }}" @selected($c->statut_commande === $s)>{{ \App\Support\Libelles::texte($s) }}</option>
                        @endforeach
                    </select>
                    <button type="submit">OK</button>
                </form>
            </td>
        </tr>
    @empty
        <tr><td colspan="6">Aucune commande en ligne.</td></tr>
    @endforelse
</table></div>
@endsection
