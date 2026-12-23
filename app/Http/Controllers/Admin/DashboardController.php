<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        return view('admin.dashboard', [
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
