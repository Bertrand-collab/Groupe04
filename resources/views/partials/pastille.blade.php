{{-- Pastille colorée pour un statut. Usage : @include('partials.pastille', ['code' => $devis->statut_devis]) --}}
@php
    $textes = [
        'BROUILLON' => 'Brouillon', 'ENVOYE' => 'Envoyé', 'ACCEPTE' => 'Accepté', 'REFUSE' => 'Refusé', 'EXPIRE' => 'Expiré',
        'EMISE' => 'Émise', 'PARTIELLEMENT_PAYEE' => 'Partiellement payée', 'PAYEE' => 'Payée',
        'ANNULEE_PAR_AVOIR' => 'Annulée par avoir',
    ];
@endphp
<span class="pastille statut-{{ strtolower(str_replace('_', '-', $code)) }}">{{ $textes[$code] ?? $code }}</span>
