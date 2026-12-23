@if ($hubShop?->logo_url)
    <img src="{{ $hubShop->logo_url }}" alt="{{ $hubShop->name }}" referrerpolicy="no-referrer" class="h-11 w-auto">
@else
    <span class="text-2xl font-black uppercase tracking-[0.12em] text-stone-950">{{ $hubShop?->name ?? config('app.name') }}</span>
@endif
