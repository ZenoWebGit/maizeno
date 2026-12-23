<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ProductStatus;
use App\Http\Controllers\Controller;
use App\Models\Shop;
use App\Models\TrackedProduct;
use App\Models\User;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $today = now()->startOfDay();

        return view('admin.dashboard', [
            'work' => [
                'review' => TrackedProduct::query()->whereIn('status', ProductStatus::awaitingReview())->count(),
                'detected' => TrackedProduct::query()->where('detected_at', '>=', $today)->count(),
                'approved' => TrackedProduct::query()->where('approved_at', '>=', $today)->count(),
                'errors' => TrackedProduct::query()->where('status', ProductStatus::Error)->count(),
            ],
            'shops' => Shop::query()->withCount('products')->orderBy('name')->get(),
            'usersCount' => User::query()->count(),
            'adminsCount' => User::query()->where('is_admin', true)->count(),
            'latestUsers' => User::query()
                ->latest()
                ->orderByDesc('id')
                ->limit(5)
                ->get(),
        ]);
    }
}
