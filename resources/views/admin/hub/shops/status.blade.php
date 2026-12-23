@if (! $shop->is_active)
    <span class="hub-tag bg-stone-100 text-stone-700">Spento</span>
@elseif ($shop->is_paused)
    <span class="hub-tag bg-amber-100 text-amber-800">In pausa</span>
@elseif (! $shop->hasSecret())
    <span class="hub-tag bg-red-100 text-red-800">Senza segreto</span>
@else
    <span class="hub-tag bg-emerald-100 text-emerald-800">Attivo</span>
@endif
@if ($shop->is_active && ! $shop->rewrites_sheets)
    <span class="hub-tag bg-stone-100 text-stone-700">Sola lettura</span>
@endif
