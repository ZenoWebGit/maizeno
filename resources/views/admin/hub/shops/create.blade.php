@extends('layouts.admin')

@section('title', 'Nuovo negozio')
@section('heading', 'Nuovo negozio')

@section('content')
    <form method="POST" action="{{ route('admin.hub.shops.store') }}" class="max-w-3xl rounded-2xl border border-stone-200 bg-white p-6 shadow-sm">
        @csrf
        @include('admin.hub.shops.form')

        <p class="mt-5 text-sm text-stone-600">Al salvataggio l'hub genera il segreto condiviso e lo mostra una sola volta: va copiato nella configurazione del modulo sul negozio.</p>

        <div class="mt-6 flex gap-2">
            <button type="submit" class="rounded-lg bg-stone-950 px-4 py-2 text-sm font-medium text-white hover:bg-stone-800">Crea negozio</button>
            <a href="{{ route('admin.hub.shops.index') }}" class="rounded-lg border border-stone-300 px-4 py-2 text-sm font-medium hover:bg-stone-50">Annulla</a>
        </div>
    </form>
@endsection
