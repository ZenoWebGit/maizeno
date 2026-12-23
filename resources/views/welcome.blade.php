@extends('layouts.guest')

@section('content')
    <div class="mx-auto max-w-2xl text-center">
        <p class="text-[11px] font-bold uppercase tracking-[0.2em] text-brand">Piattaforma</p>
        <h1 class="mt-4 text-3xl font-black uppercase tracking-[0.08em] text-stone-950 sm:text-4xl">Gestisci Maizeno da un unico pannello.</h1>
        <p class="mt-5 text-base text-stone-500">Accedi al back office per consultare la dashboard e amministrare gli utenti.</p>
        <div class="mt-8">
            <a href="{{ route('admin.login') }}" class="hub-btn hub-btn-primary px-6 py-3">Vai al login</a>
        </div>
    </div>
@endsection
