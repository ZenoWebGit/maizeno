<?php

namespace App\Http\Controllers\Admin\Hub;

use App\Enums\ProductStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Hub\ApproveProposalRequest;
use App\Http\Requests\Hub\SendBackProposalRequest;
use App\Hub\Connectors\ConnectorException;
use App\Hub\Review\ReviewService;
use App\Models\TrackedProduct;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ProductReviewController extends Controller
{
    public function __construct(private readonly ReviewService $reviews) {}

    public function approve(ApproveProposalRequest $request, TrackedProduct $product): RedirectResponse
    {
        $proposal = $product->latestProposal;

        if ($proposal === null || ! $product->status->isAwaitingReview()) {
            return back()->withErrors(['review' => 'Questa scheda non è in attesa di revisione.']);
        }

        try {
            $this->reviews->approve($proposal, $request->user(), $request->fields(), $request->boolean('activate'), $request->integer('seconds_spent') ?: null);
        } catch (ConnectorException $exception) {
            return back()->withInput()->withErrors(['review' => $exception->getMessage()]);
        }

        return $this->toNext($product, 'Scheda approvata.');
    }

    public function sendBack(SendBackProposalRequest $request, TrackedProduct $product): RedirectResponse
    {
        $proposal = $product->latestProposal;

        if ($proposal === null || ! $product->status->isAwaitingReview()) {
            return back()->withErrors(['review' => 'Questa scheda non è in attesa di revisione.']);
        }

        $this->reviews->sendBack($proposal, $request->user(), $request->string('note')->toString(), $request->integer('seconds_spent') ?: null);

        return $this->toNext($product, 'Scheda rimandata: verrà rielaborata con la tua nota.');
    }

    public function restore(Request $request, TrackedProduct $product): RedirectResponse
    {
        if ($product->proposals()->whereNotNull('applied_at')->doesntExist()) {
            return back()->withErrors(['review' => 'Su questo prodotto non è stato scritto nulla: non c\'è un originale da ripristinare.']);
        }

        try {
            $this->reviews->restore($product, $request->user());
        } catch (ConnectorException $exception) {
            return back()->withErrors(['review' => $exception->getMessage()]);
        }

        return redirect()
            ->route('admin.hub.products.show', $product)
            ->with('status', 'Originale ripristinato sul negozio. Il prodotto è escluso dalle elaborazioni.');
    }

    public function process(Request $request, TrackedProduct $product): RedirectResponse
    {
        if (in_array($product->status, [ProductStatus::Queued, ProductStatus::Processing], true)) {
            return back()->withErrors(['review' => 'Il prodotto è già in elaborazione.']);
        }

        $this->reviews->processNow($product, $request->user());

        return redirect()
            ->route('admin.hub.products.show', $product)
            ->with('status', 'Elaborazione richiesta.');
    }

    private function toNext(TrackedProduct $product, string $message): RedirectResponse
    {
        $next = TrackedProduct::query()
            ->where('shop_id', $product->shop_id)
            ->whereIn('status', ProductStatus::awaitingReview())
            ->whereKeyNot($product->id)
            ->orderByDesc('detected_at')
            ->orderByDesc('id')
            ->first();

        return $next === null
            ? redirect()->route('admin.hub.products.index')->with('status', $message.' Non ci sono altre schede da rivedere.')
            : redirect()->route('admin.hub.products.show', $next)->with('status', $message);
    }
}
