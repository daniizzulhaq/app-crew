<?php

namespace App\Http\Controllers\System;

use App\Http\Controllers\Controller;
use App\Http\Requests\System\RoleRequest;
use App\Models\Role;
use App\Support\PermissionRegistry;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

class RoleController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('permission:roles.view', only: ['index']),
            new Middleware('permission:roles.create', only: ['create', 'store']),
            new Middleware('permission:roles.edit', only: ['edit', 'update']),
            new Middleware('permission:roles.delete', only: ['destroy']),
        ];
    }

    public function index(): View
    {
        $roles = Role::withCount(['users', 'permissions'])->orderBy('id')->get();

        return view('system.roles.index', [
            'roles' => $roles,
            'totalPermissions' => count(PermissionRegistry::allPermissions()),
        ]);
    }

    public function create(): View
    {
        return view('system.roles.create', $this->formData(new Role));
    }

    public function store(RoleRequest $request): RedirectResponse
    {
        $this->ensurePermissionsExist();

        $role = DB::transaction(function () use ($request) {
            $role = Role::create([
                'name' => $request->name,
                'description' => $request->description,
                'guard_name' => 'web',
            ]);
            $role->syncPermissions($request->input('permissions', []));

            return $role;
        });

        $this->logPermissionChange($role, [], $request->input('permissions', []));

        return redirect()->route('system.roles.index')->with('success', __('Role :value1 berhasil dibuat.', ['value1' => $role->name]));
    }

    public function edit(Role $role): View
    {
        return view('system.roles.edit', $this->formData($role));
    }

    public function update(RoleRequest $request, Role $role): RedirectResponse
    {
        if ($role->isSuperAdmin()) {
            return back()->with('error', __('Role Super Admin selalu memiliki semua akses dan tidak dapat diubah.'));
        }

        $this->ensurePermissionsExist();

        $old = $role->permissions->pluck('name')->all();
        $new = $request->input('permissions', []);

        DB::transaction(function () use ($request, $role, $new) {
            $role->update([
                // Nama role bawaan tidak boleh diganti karena dipakai di logika aplikasi
                'name' => $role->isProtected() ? $role->name : $request->name,
                'description' => $request->description,
            ]);
            $role->syncPermissions($new);
        });

        $this->logPermissionChange($role, $old, $new);

        return redirect()->route('system.roles.index')->with('success', __('Hak akses role :value1 berhasil diperbarui.', ['value1' => $role->name]));
    }

    public function destroy(Role $role): RedirectResponse
    {
        if ($role->isProtected()) {
            return back()->with('error', __('Role bawaan sistem tidak dapat dihapus.'));
        }
        if ($role->users()->exists()) {
            return back()->with('error', __('Role masih dipakai oleh user. Pindahkan user ke role lain terlebih dahulu.'));
        }

        $name = $role->name;
        $role->delete();

        return redirect()->route('system.roles.index')->with('success', __('Role :value1 berhasil dihapus.', ['value1' => $name]));
    }

    protected function formData(Role $role): array
    {
        return [
            'role' => $role,
            'groups' => PermissionRegistry::groups(),
            'actions' => PermissionRegistry::allActions(),
            'granted' => $role->exists ? $role->permissions->pluck('name')->all() : [],
            'actionLabel' => [
                'view' => __('Lihat'), 'create' => __('Tambah'), 'edit' => __('Ubah'),
                'delete' => __('Hapus'), 'approve' => 'Approve', 'view_all' => __('Semua Kapal'), 'verify' => __('Verifikasi'),
            ],
        ];
    }

    /** Pastikan seluruh permission di config sudah ada di database. */
    protected function ensurePermissionsExist(): void
    {
        foreach (PermissionRegistry::allPermissions() as $name) {
            Permission::findOrCreate($name, 'web');
        }
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    protected function logPermissionChange(Role $role, array $old, array $new): void
    {
        $added = array_values(array_diff($new, $old));
        $removed = array_values(array_diff($old, $new));

        if (! $added && ! $removed) {
            return;
        }

        activity('roles')
            ->performedOn($role)
            ->event('updated')
            ->withProperties(['ditambahkan' => $added, 'dihapus' => $removed])
            ->log('hak akses diubah');
    }
}
