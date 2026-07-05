<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Helpers\AuditHelper;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UserRequest;
use App\Models\ElectionPeriod;
use App\Models\User;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class UserController extends Controller
{
    use AuthorizesRequests;

    public function index(): View
    {
        $this->authorize('viewAny', User::class);

        $users = User::query()->whereIn('role', [UserRole::Admin, UserRole::SuperAdmin])
            ->orderByDesc('created_at')
            ->paginate(10);

        return view('admin.users.index', compact('users'));
    }

    public function create(): View
    {
        $this->authorize('create', User::class);

        return view('admin.users.create');
    }

    public function store(UserRequest $request): RedirectResponse
    {
        $data = $request->validated();

        $user = User::create($data);

        AuditHelper::log('CREATE', 'User', $user->id, ['name' => $user->name, 'role' => $user->role->value]);

        return redirect()->route('admin.users.index')
            ->with('success', 'Admin berhasil ditambahkan.');
    }

    public function edit(User $user): View
    {
        $this->authorize('update', $user);

        return view('admin.users.edit', compact('user'));
    }

    public function update(UserRequest $request, User $user): RedirectResponse
    {
        $data = $request->validated();

        // Remove password if empty (don't update)
        if (empty($data['password'])) {
            unset($data['password']);
        }

        $user->update($data);

        AuditHelper::log('UPDATE', 'User', $user->id, ['name' => $user->name, 'role' => $user->role->value]);

        return redirect()->route('admin.users.index')
            ->with('success', 'Admin berhasil diperbarui.');
    }

    public function destroy(User $user): RedirectResponse
    {
        $this->authorize('delete', $user);

        if (ElectionPeriod::where('created_by', $user->id)->exists()) {
            return redirect()->route('admin.users.index')
                ->with('error', 'Admin tidak dapat dihapus karena memiliki data periode pemilihan.');
        }

        AuditHelper::log('DELETE', 'User', $user->id, ['name' => $user->name]);

        $user->delete();

        return redirect()->route('admin.users.index')
            ->with('success', 'Admin berhasil dihapus.');
    }
}
