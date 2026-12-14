{{-- Pastille de statut. Usage : @include('partials.statut', ['code' => 'PAYEE']) --}}
<span class="pastille {{ \App\Support\Libelles::classe($code) }}">{{ \App\Support\Libelles::texte($code) }}</span>
