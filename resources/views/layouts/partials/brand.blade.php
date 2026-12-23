@if ($hubShop?->logo_url)
    <img src="{{ $hubShop->logo_url }}" alt="{{ $hubShop->name }}" referrerpolicy="no-referrer" class="{{ $logoClass ?? 'h-8' }} w-auto max-w-full object-contain mix-blend-multiply">
@else
    <span class="{{ $nameClass ?? 'text-lg' }} font-black uppercase tracking-[0.1em] text-stone-950">{{ $hubShop?->name ?? config('app.name') }}</span>
@endif
