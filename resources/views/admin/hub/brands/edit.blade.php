@extends('layouts.admin')

@section('title', $brand->name)
@section('heading', 'Marca '.$brand->name)

@php
    $input = 'w-full rounded-xl border border-stone-300 px-4 py-3 text-sm outline-none focus:border-amber-500 focus:ring-4 focus:ring-amber-500/15';
    $level = old('autonomy_level', $brand->autonomy_level);
@endphp

@section('content')
    <form method="POST" action="{{ route('admin.hub.shops.brands.update', [$shop, $brand]) }}" class="max-w-3xl rounded-2xl border border-stone-200 bg-white p-6 shadow-sm">
        @csrf
        @method('PATCH')

        <div class="grid gap-5">
            <div>
                <label for="official_domains" class="mb-2 block text-sm font-medium">Siti ufficiali, uno per riga</label>
                <textarea id="official_domains" name="official_domains" rows="3" placeholder="esempio.com" class="{{ $input }}">{{ old('official_domains', implode("\n", $brand->official_domains ?? [])) }}</textarea>
            </div>

            <div>
                <label for="retailer_domains" class="mb-2 block text-sm font-medium">Rivenditori autorevoli, uno per riga</label>
                <textarea id="retailer_domains" name="retailer_domains" rows="3" class="{{ $input }}">{{ old('retailer_domains', implode("\n", $brand->retailer_domains ?? [])) }}</textarea>
            </div>

            <div>
                <label for="notes" class="mb-2 block text-sm font-medium">Note per chi scrive: lessico, linee, cose da verificare sempre</label>
                <textarea id="notes" name="notes" rows="6" class="{{ $input }}">{{ old('notes', $brand->notes) }}</textarea>
            </div>

            <div>
                <label for="autonomy_level" class="mb-2 block text-sm font-medium">Livello di autonomia per questa marca</label>
                <select id="autonomy_level" name="autonomy_level" class="{{ $input }}">
                    <option value="">Come il negozio ({{ $shop->autonomy_level->label() }})</option>
                    @foreach (\App\Enums\AutonomyLevel::cases() as $case)
                        <option value="{{ $case->value }}" @selected($level !== null && $level !== '' && (int) $level === $case->value)>{{ $case->label() }}</option>
                    @endforeach
                </select>
                <p class="mt-2 text-xs text-stone-500">Una marca può essere più prudente del negozio, mai più autonoma.</p>
            </div>
        </div>

        <div class="mt-6 flex gap-2">
            <button type="submit" class="rounded-lg bg-stone-950 px-4 py-2 text-sm font-medium text-white hover:bg-stone-800">Salva</button>
            <a href="{{ route('admin.hub.shops.brands.index', $shop) }}" class="rounded-lg border border-stone-300 px-4 py-2 text-sm font-medium hover:bg-stone-50">Annulla</a>
        </div>
    </form>
@endsection
