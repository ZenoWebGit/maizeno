@extends('layouts.admin')

@section('title', 'Modifica utente')
@section('heading', 'Modifica utente')

@section('content')
    <form method="POST" action="{{ route('admin.users.update', $user) }}" class="max-w-xl rounded-2xl border border-stone-200 bg-white p-6 shadow-sm">
        @csrf
        @method('PUT')
        @include('admin.users.form', ['user' => $user])
        <div class="mt-6 flex gap-3">
            <button type="submit" class="rounded-lg bg-stone-950 px-4 py-2 text-sm font-medium text-white hover:bg-stone-800">Aggiorna utente</button>
            <a href="{{ route('admin.users.index') }}" class="rounded-lg border border-stone-300 px-4 py-2 text-sm font-medium hover:bg-stone-50">Annulla</a>
        </div>
    </form>
@endsection
