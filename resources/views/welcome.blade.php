@extends('layouts.guest')

@section('content')
    <p class="text-sm text-stone-600">Accedi al back office per consultare la dashboard e amministrare gli utenti.</p>
    <a href="{{ route('admin.login') }}" class="hub-btn hub-btn-primary mt-6 w-full py-3">Vai al login</a>
@endsection
