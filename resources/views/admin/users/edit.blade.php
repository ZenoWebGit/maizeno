@extends('layouts.hub')

@section('title', 'Modifica utente')
@section('heading', 'Modifica utente')

@section('content')
    <form method="POST" action="{{ route('admin.users.update', $user) }}" class="max-w-xl rounded-2xl border border-stone-200 bg-white p-6">
        @csrf
        @method('PUT')
        @include('admin.users.form', ['user' => $user])
        <div class="mt-6 flex gap-3">
            <button type="submit" class="hub-btn hub-btn-primary">Aggiorna utente</button>
            <a href="{{ route('admin.users.index') }}" class="hub-btn">Annulla</a>
        </div>
    </form>
@endsection
