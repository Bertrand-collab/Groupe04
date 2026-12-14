@extends('layouts.gestion')

@section('titre', 'Facture')

@section('contenu')
@php($document = $facture->document)
@php($peutGerer = in_array(auth()->user()->role, ['COMPTABLE', 'ADMINISTRATEUR']))
@php($modifiable = $peutGerer && $facture->statut_facture === 'BROUILLON')

<h1>Facture {{ $document->numero ?? '(brouillon n° ' . $document->id_document . ')' }}</h1>
<p><a href="/factures" class="lien-retour">← Liste des factures</a></p>
<p><a href="/factures/{{ $facture->id_document }}/pdf" target="_blank">Télécharger le PDF</a></p>

<p>
    Statut : @include('partials.pastille', ['code' => $facture->statut_facture])<br>
    Client : <a href="/clients/{{ $document->client->id_client }}">{{ $document->client->nom }}</a><br>
    @if ($facture->id_devis_origine)
        Devis d'origine : <a href="/devis/{{ $facture->id_devis_origine }}">voir le devis</a><br>
    @endif
    Créée le : {{ $document->date_creation->format('d/m/Y') }}<br>
    @if ($document->date_emission)
        Émise le : {{ \Carbon\Carbon::parse($document->date_emission)->format('d/m/Y') }}<br>
    @endif
    Facturation : {{ $document->adresseFacturation->quartier }}, {{ $document->adresseFacturation->ville }}<br>
    @if ($document->adresseExecution)
        Exécution : {{ $document->adresseExecution->quartier }}, {{ $document->adresseExecution->ville }}<br>
    @endif
    TVA :
    @if ($document->tauxTva)
        {{ $document->tauxTva->taux }} %
    @else
        Exonéré ({{ $document->motif_exoneration }})
    @endif
</p>

@if ($peutGerer && $facture->statut_facture === 'BROUILLON')
    <form method="POST" action="/factures/{{ $facture->id_document }}/emettre" class="en-ligne"
          onsubmit="return confirm('Émettre cette facture ? Elle ne pourra plus être modifiée.')">
        @csrf
        <button type="submit">Émettre la facture</button>
    </form>
    <form method="POST" action="/factures/{{ $facture->id_document }}" class="en-ligne"
          onsubmit="return confirm('Supprimer ce brouillon ?')">
        @csrf
        @method('DELETE')
        <button type="submit" class="bouton-danger">Supprimer le brouillon</button>
    </form>
@endif

@include('partials.contenu_document', ['phraseLettres' => 'Arrêtée la présente facture à la somme de' ])
@if ($modifiable)
    @include('partials.edition_document')
@endif

@if ($peutGerer && $facture->statut_facture === 'ANNULEE_PAR_AVOIR')
    <form method="POST" action="/factures/{{ $facture->id_document }}/rectifier" onsubmit="return cofirm('Créer une facture rectificative (copie modifiable de cette facture) ?')">
        @csrf
        <button type="submit">Créer une facture rectificative</button>
    </form>
@endif

@foreach ($facture->avoirs as $avoirLie)
    <p>Avoir associé :
        <a href="/avoirs/{{ $avoirLie->id_document }}">{{ $avoirLie->document->numero ?? 'brouillon n° ' . $avoirLie->id_document }}</a>
    </p>
@endforeach

@if ($peutGerer && in_array($facture->statut_facture, ['EMISE', 'PARTIELLEMENT_PAYEE', 'PAYEE']) && $solde->total_ttc - $solde->total_avoirs > 0)
    <h3>Corriger par un avoir</h3>
    <p>L'avoir démarre comme une copie de la facture : tu pourras ensuite le modifier avant de l'émettre.</p>

    @if ($solde->total_regle > 0)
        <p style="color:orange">
            Cette facture a déjà reçu {{ number_format($solde->total_regle, 0, ',', ' ') }} FCFA de règlements :
            l'avoir ne les rembourse pas.
        </p>
    @endif

    <form method="POST" action="/factures/{{ $facture->id_document }}/avoir"
          onsubmit="return confirm('Créer un avoir pour cette facture ?')">
        @csrf
        <input type="text" name="motif" size="60" placeholder="Motif de l'avoir" value="{{ old('motif') }}">
        <button type="submit">Créer l'avoir</button>
        @error('motif')
            <span style="color:red">{{ $message }}</span>
        @enderror
    </form>
@endif

<h2>Règlements</h2>

@php($libelles = ['ESPECES' => 'Espèces', 'VIREMENT' => 'Virement', 'CHEQUE' => 'Chèque', 'MOBILE_MONEY' => 'Mobile Money'])

<div class="table-defilante"><table>
    <thead>
        <tr>
            <th>Date</th>
            <th>Mode</th>
            <th>Référence</th>
            <th>Montant</th>
        </tr>
    </thead>
    <tbody>
        @forelse ($reglements as $reglement)
            <tr>
                <td>{{ $reglement->date_reglement->format('d/m/Y') }}</td>
                <td>{{ $libelles[$reglement->mode_reglement] }}</td>
                <td>{{ $reglement->reference }}</td>
                <td>{{ number_format($reglement->montant, 0, ',', ' ') }} FCFA</td>
            </tr>
        @empty
            <tr>
                <td colspan="4">Aucun règlement enregistré.</td>
            </tr>
        @endforelse
    </tbody>
</table></div>

<p>
    Total TTC : {{ number_format($solde->total_ttc, 0, ',', ' ') }} FCFA<br>
    @if ($solde->total_avoirs > 0)
        Avoirs émis : − {{ number_format($solde->total_avoirs, 0, ',', ' ') }} FCFA<br>
    @endif
    Total réglé : {{ number_format($solde->total_regle, 0, ',', ' ') }} FCFA<br>
    @if ($solde->solde_restant < 0)
        <strong style="color:red">
            Trop-perçu à rembourser : {{ number_format(-$solde->solde_restant, 0, ',', ' ') }} FCFA
        </strong>
    @else
        <strong>Reste à payer : {{ number_format($solde->solde_restant, 0, ',', ' ') }} FCFA</strong>
    @endif
</p>

@if ($peutGerer && in_array($facture->statut_facture, ['EMISE', 'PARTIELLEMENT_PAYEE']))
    <h3>Enregistrer un règlement</h3>

    <form method="POST" action="/factures/{{ $facture->id_document }}/reglements">
        @csrf

        <p>
            <label>Date</label><br>
            <input type="date" name="date_reglement" value="{{ old('date_reglement', now()->toDateString()) }}">
        </p>

        <p>
            <label>Montant (FCFA)</label><br>
            <input type="number" name="montant" min="1" value="{{ old('montant', (int) $solde->solde_restant) }}">
        </p>

        <p>
            <label>Mode de règlement</label><br>
            <select name="mode_reglement">
                @foreach ($libelles as $code => $libelle)
                    <option value="{{ $code }}" @selected(old('mode_reglement') == $code)>{{ $libelle }}</option>
                @endforeach
            </select>
        </p>

        <p>
            <label>Référence (n° de chèque, de virement, de transaction...)</label><br>
            <input type="text" name="reference" value="{{ old('reference') }}">
        </p>

        <button type="submit">Enregistrer le règlement</button>
    </form>
@endif
@endsection
