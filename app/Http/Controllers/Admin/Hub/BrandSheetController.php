<?php

namespace App\Http\Controllers\Admin\Hub;

use App\Http\Controllers\Controller;
use App\Http\Requests\Hub\UpdateBrandSheetRequest;
use App\Models\AuditLog;
use App\Models\BrandSheet;
use App\Models\Shop;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class BrandSheetController extends Controller
{
    public function index(Shop $shop): View
    {
        return view('admin.hub.brands.index', [
            'shop' => $shop,
            'brands' => $shop->brandSheets()->orderBy('name')->paginate(50),
        ]);
    }

    public function edit(Shop $shop, BrandSheet $brandSheet): View
    {
        return view('admin.hub.brands.edit', [
            'shop' => $shop,
            'brand' => $brandSheet,
        ]);
    }

    public function update(UpdateBrandSheetRequest $request, Shop $shop, BrandSheet $brandSheet): RedirectResponse
    {
        $brandSheet->update([
            'official_domains' => $request->domains('official_domains'),
            'retailer_domains' => $request->domains('retailer_domains'),
            'notes' => $request->validated('notes'),
            'autonomy_level' => $request->validated('autonomy_level'),
        ]);

        AuditLog::record('brand_sheet_changed', shop: $shop, user: $request->user(), details: ['brand' => $brandSheet->name]);

        return redirect()
            ->route('admin.hub.shops.brands.index', $shop)
            ->with('status', "Scheda marca {$brandSheet->name} aggiornata.");
    }
}
