<?php

namespace App\Http\Controllers\Admin\Hub;

use App\Enums\CategoryLabel;
use App\Http\Controllers\Controller;
use App\Http\Requests\Hub\UpdateCategoryLabelsRequest;
use App\Models\AuditLog;
use App\Models\Shop;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CategoryController extends Controller
{
    public function index(Request $request, Shop $shop): View
    {
        $label = CategoryLabel::tryFrom($request->string('label', CategoryLabel::Unclassified->value)->toString());
        $search = $request->string('q')->toString();

        return view('admin.hub.categories.index', [
            'shop' => $shop,
            'label' => $label,
            'search' => $search,
            'categories' => $shop->categories()
                ->where('is_active', true)
                ->when($label, fn ($query) => $query->where('label', $label))
                ->when($search !== '', fn ($query) => $query->whereLike('name', "%{$search}%"))
                ->orderBy('path')
                ->orderBy('name')
                ->paginate(50)
                ->withQueryString(),
            'counts' => $shop->categories()->where('is_active', true)->selectRaw('label, count(*) as total')->groupBy('label')->pluck('total', 'label'),
        ]);
    }

    public function update(UpdateCategoryLabelsRequest $request, Shop $shop): RedirectResponse
    {
        $changed = 0;

        foreach ($request->validated('labels') as $externalId => $label) {
            $changed += $shop->categories()
                ->where('external_id', (int) $externalId)
                ->where('label', '!=', $label)
                ->update(['label' => $label]);
        }

        if ($changed > 0) {
            AuditLog::record('category_labels_changed', shop: $shop, user: $request->user(), details: ['changed' => $changed]);
        }

        return back()->with('status', $changed === 1 ? '1 categoria aggiornata.' : "{$changed} categorie aggiornate.");
    }
}
