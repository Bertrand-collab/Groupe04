@extends('layouts.gestion')
@section('titre', 'Nouvel article')
@section('contenu')
<h1>Nouvel article</h1>
<div class="carte formulaire-carte">
    <form method="POST" action="/articles" enctype="multipart/form-data">
        @include('articles._formulaire')
    </form>
</div>
@endsection
