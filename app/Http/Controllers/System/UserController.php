<?php

namespace App\Http\Controllers\System;

use App\Http\Controllers\Controller;
use App\Http\Requests\System\UserRequest;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\View\View;

class UserController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('permission:users.view', only: ['index']),
            new Middleware('permission:users.create', only: ['create', 'store']),
            new Middleware('permission:users.edit', only: ['edit', 'update', 'toggleActive']),
            new Middleware('permission:users.delete', only: ['destroy']),
        ];
    }

    public function index(Request $request): View
    {
        $users = User::query()
            ->with('roles')
            ->when($request->q, fn ($q, $s) => $q->where(fn ($w) => $w
                ->where('name', 'like', "%$s%")
                ->orWhere('email', 'like', "%$s%")))
            ->when($request->role, fn ($q, $r) => $q->role($r))
            ->when($request->filled('status'), fn ($q) => $q->where('is_active', $request->status === 'active'))
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return view('system.users.index', [
            'users' => $users,
            'roles' => Role::orderBy('name')->pluck('name'),
        ]);
    }

    public function create(): View
    {
        return view('system.users.create', [
            'user'  => new User(['is_active' => true]),
            'roles' => $this->assignableRoles(),
        ]);
    }

    public function store(UserRequest $request): RedirectResponse
    {
        $this->guardSuperAdminRole($request->role);

        $user = User::create($request->safe()->except('role'));
        $user->forceFill(['email_verified_at' => now()])->saveQuietly();
        $user->syncRoles([$request->role]);

        $this->logRoleChange($user, null, $request->role);

        return redirect()->route('system.users.index')->with('success', __('User :value1 berhasil ditambahkan.', ['value1' => $user->name]));
    }

    public function edit(User $user): View
    {
        return view('system.users.edit', [
            'user'  => $user->load('roles'),
            'roles' => $this->assignableRoles(),
        ]);
    }

    public function update(UserRequest $request, User $user): RedirectResponse
    {
        $this->guardSuperAdminRole($request->role, $user);

        $data = $request->safe()->except(['role', 'password']);
        if ($request->filled('password')) {
            $data['password'] = $request->password;
        }

        // Tidak boleh menonaktifkan diri sendiri
        if ($user->is(auth()->user())) {
            $data['is_active'] = true;
        }

        $oldRole = $user->role_name;

        // Cegah mengubah role Super Admin terakhir
        if ($oldRole === Role::SUPER_ADMIN && $oldRole !== $request->role && $this->superAdminCount() <= 1) {
            return back()->withInput()->with('error', __('Tidak dapat mengubah role Super Admin terakhir.'));
        }

        $user->update($data);

        if ($oldRole !== $request->role) {
            $user->syncRoles([$request->role]);
            $this->logRoleChange($user, $oldRole, $request->role);
        }

        return redirect()->route('system.users.index')->with('success', __('User :value1 berhasil diperbarui.', ['value1' => $user->name]));
    }

    public function toggleActive(User $user): RedirectResponse
    {
        if ($user->is(auth()->user())) {
            return back()->with('error', __('Anda tidak dapat menonaktifkan akun sendiri.'));
        }
        if ($user->isSuperAdmin() && ! auth()->user()->isSuperAdmin()) {
            abort(403);
        }

        $user->update(['is_active' => ! $user->is_active]);

        return back()->with('success', __($user->is_active ? 'User :name diaktifkan.' : 'User :name dinonaktifkan.', ['name' => $user->name]));
    }

    public function destroy(User $user): RedirectResponse
    {
        if ($user->is(auth()->user())) {
            return back()->with('error', __('Anda tidak dapat menghapus akun sendiri.'));
        }
        if ($user->isSuperAdmin() && $this->superAdminCount() <= 1) {
            return back()->with('error', __('Tidak dapat menghapus Super Admin terakhir.'));
        }
        if ($user->isSuperAdmin() && ! auth()->user()->isSuperAdmin()) {
            abort(403);
        }

        $name = $user->name;
        $user->delete();

        return redirect()->route('system.users.index')->with('success', __('User :value1 berhasil dihapus.', ['value1' => $name]));
    }

    /** Hanya Super Admin yang boleh memberikan role Super Admin. */
    protected function assignableRoles()
    {
        return Role::orderBy('name')
            ->when(! auth()->user()->isSuperAdmin(), fn ($q) => $q->where('name', '!=', Role::SUPER_ADMIN))
            ->pluck('name');
    }

    protected function guardSuperAdminRole(string $role, ?User $target = null): void
    {
        $touchesSuperAdmin = $role === Role::SUPER_ADMIN || $target?->isSuperAdmin();
        if ($touchesSuperAdmin && ! auth()->user()->isSuperAdmin()) {
            abort(403, __('Hanya Super Admin yang dapat mengelola akun Super Admin.'));
        }
    }

    protected function superAdminCount(): int
    {
        return User::role(Role::SUPER_ADMIN)->count();
    }

    protected function logRoleChange(User $user, ?string $old, string $new): void
    {
        activity('users')
            ->performedOn($user)
            ->event('updated')
            ->withChanges(['attributes' => ['role' => $new], 'old' => ['role' => $old]])
            ->log('role diubah');
    }
}
