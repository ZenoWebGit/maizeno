@extends('layouts.hub')

@section('title', 'Nuovo utente')
@section('heading', 'Nuovo utente')

@section('content')
    <form method="POST" action="{{ route('admin.users.store') }}" class="max-w-xl rounded-2xl border border-stone-200 bg-white p-6">
        @csrf
        @include('admin.users.form')
        <div class="mt-6 flex gap-3">
            <button type="submit" class="hub-btn hub-btn-primary">Salva utente</button>
            <a href="{{ route('admin.users.index') }}" class="hub-btn">Annulla</a>
        </div>
    </form>
@endsection
