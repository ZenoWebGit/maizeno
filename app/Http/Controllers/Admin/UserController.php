<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreUserRequest;
use App\Http\Requests\UpdateUserRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(): View
    {
        Gate::authorize('viewAny', User::class);

        $users = User::query()
            ->latest()
            ->orderByDesc('id')
            ->paginate(10);

        return view('admin.users.index', [
            'users' => $users,
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', User::class);

        return view('admin.users.create');
    }

    public function store(StoreUserRequest $request): RedirectResponse
    {
        User::query()->create([
            ...$request->safe()->only(['name', 'email', 'password']),
            'is_admin' => $request->boolean('is_admin'),
        ]);

        return redirect()
            ->route('admin.users.index')
            ->with('status', 'Utente creato correttamente.');
    }

    public function edit(User $user): View
    {
        Gate::authorize('update', $user);

        return view('admin.users.edit', [
            'user' => $user,
        ]);
    }

    public function update(UpdateUserRequest $request, User $user): RedirectResponse
    {
        $data = $request->safe()->only(['name', 'email']);
        $data['is_admin'] = $request->boolean('is_admin');

        if ($request->filled('password')) {
            $data['password'] = $request->string('password')->toString();
        }

        if ($user->isAdmin() && ! $data['is_admin'] && User::query()->where('is_admin', true)->count() <= 1) {
            return back()
                ->withErrors(['is_admin' => 'Deve restare almeno un amministratore.'])
                ->withInput();
        }

        $user->update($data);

        return redirect()
            ->route('admin.users.index')
            ->with('status', 'Utente aggiornato correttamente.');
    }

    public function destroy(User $user): RedirectResponse
    {
        Gate::authorize('delete', $user);

        $user->delete();

        return redirect()
            ->route('admin.users.index')
            ->with('status', 'Utente eliminato correttamente.');
    }
}
