@extends('layouts.gestion')
@section('titre', 'Tableau de bord')

@section('contenu')
    @php
        $role = auth()->user()->role;
        $voitFinance  = in_array($role, ['COMPTABLE', 'ADMINISTRATEUR']);
        $voitDevis    = in_array($role, ['COMMERCIAL', 'ADMINISTRATEUR']);
        $moisCourant  = $caMensuel->firstWhere('mois', now()->startOfMonth()->toDateString());
        $total12Mois  = (int) $caMensuel->sum('ca_net_ht');
        $montantEchu  = (int) $facturesEchues->sum('solde_restant');
    @endphp

    <h1>Bonjour {{ auth()->user()->nom_complet }}</h1>

    {{-- Les 4 chiffres clés --}}
    <div class="grille-stats">
        @if ($voitFinance)
            <div class="stat">
                <div class="stat-valeur">@fcfa($moisCourant->ca_net_ht ?? 0)</div>
                <div class="stat-etiquette">CA net HT du mois en cours</div>
            </div>
            <div class="stat">
                <div class="stat-valeur">@fcfa($total12Mois)</div>
                <div class="stat-etiquette">CA net HT sur 12 mois</div>
            </div>
            <div class="stat {{ $facturesEchues->isNotEmpty() ? 'alerte-stat' : '' }}">
                <div class="stat-valeur">{{ $facturesEchues->count() }}</div>
                <div class="stat-etiquette">facture(s) échue(s) impayée(s) – @fcfa($montantEchu)</div>
            </div>
        @endif
        @if ($voitDevis)
            <div class="stat {{ $devisEnAttente->isNotEmpty() ? 'attention-stat' : '' }}">
                <div class="stat-valeur">{{ $devisEnAttente->count() }}</div>
                <div class="stat-etiquette">devis à relancer (plus de 15 jours)</div>
            </div>
        @endif
    </div>

    @if ($voitFinance)
        <div class="grille-deux">
            <section class="carte">
                <h2>Chiffre d'affaires net HT par mois</h2>
                @if ($caMensuel->isEmpty())
                    <p class="vide">Aucune facture émise pour le moment.</p>
                @else
                    <table class="barres">
                        @foreach ($caMensuel as $m)
                            <tr>
                                <td style="width:4.5rem">{{ \Carbon\Carbon::parse($m->mois)->format('m/Y') }}</td>
                                <td>
                                    <div class="barre-fond">
                                        {{-- la largeur de la barre est le pourcentage du plus grand mois --}}
                                        <div class="barre-valeur" @style(['width: ' . max(2, round(100 * $m->ca_net_ht / $maxMois)) . '%'])></div>
                                    </div>
                                </td>
                                <td class="droite" style="width:9rem">@fcfa($m->ca_net_ht)</td>
                            </tr>
                        @endforeach
                    </table>
                @endif
            </section>

            <section class="carte">
                <h2>Top 5 clients</h2>
                <div class="table-defilante">
                    <table>
                        <thead><tr><th>Client</th><th class="droite">CA net HT</th></tr></thead>
                        <tbody>
                            @forelse ($topClients as $c)
                                <tr>
                                    <td><a href="/clients/{{ $c->id_client }}">{{ $c->nom }}</a></td>
                                    <td class="droite">@fcfa($c->ca_net_ht)</td>
                                </tr>
                            @empty
                                <tr><td colspan="2" class="vide">Aucune donnée.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>
        </div>

        <section class="carte">
            <h2>Factures impayées échues</h2>
            <div class="table-defilante">
                <table>
                    <thead>
                        <tr><th>Facture</th><th>Client</th><th>Échéance</th><th>Retard</th><th class="droite">Reste à payer</th></tr>
                    </thead>
                    <tbody>
                        @forelse ($facturesEchues as $f)
                            <tr>
                                <td><a href="/factures/{{ $f->id_document }}">{{ $f->numero }}</a></td>
                                <td>{{ $f->client }}</td>
                                <td>{{ \Carbon\Carbon::parse($f->echeance)->format('d/m/Y') }}</td>
                                <td><span class="pastille statut-refuse">{{ $f->jours_de_retard }} j</span></td>
                                <td class="droite">@fcfa($f->solde_restant)</td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="vide">Aucune facture en retard.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    @endif

    @if ($voitDevis)
        <section class="carte">
            <h2>Devis en attente de réponse depuis plus de 15 jours</h2>
            <div class="table-defilante">
                <table>
                    <thead>
                        <tr><th>Devis</th><th>Client</th><th>Envoyé le</th><th>Depuis</th><th>Valable jusqu'au</th><th class="droite">Total TTC</th></tr>
                    </thead>
                    <tbody>
                        @forelse ($devisEnAttente as $d)
                            <tr>
                                <td><a href="/devis/{{ $d->id_document }}">{{ $d->numero }}</a></td>
                                <td>{{ $d->client }}</td>
                                <td>{{ \Carbon\Carbon::parse($d->date_emission)->format('d/m/Y') }}</td>
                                <td>{{ $d->jours_depuis_envoi }} j</td>
                                <td>{{ \Carbon\Carbon::parse($d->valable_jusqu_au)->format('d/m/Y') }}</td>
                                <td class="droite">@fcfa($d->total_ttc)</td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="vide">Aucun devis à relancer.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    @endif
@endsection
