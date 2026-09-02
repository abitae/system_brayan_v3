<?php

namespace App\Http\Controllers\Configuration;

use App\Http\Controllers\Controller;
use App\Http\Requests\Configuration\StoreRoleRequest;
use App\Http\Requests\Configuration\UpdateRoleRequest;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class RoleController extends Controller
{
    public function index(): Response
    {
        $roles = Role::query()
            ->where('name', '!=', 'SuperAdmin')
            ->with('permissions')
            ->orderBy('name')
            ->paginate(10)
            ->withQueryString();

        return Inertia::render('configuration/roles/index', [
            'roles' => $roles,
            'permissions' => Permission::query()->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function store(StoreRoleRequest $request): RedirectResponse
    {
        Role::query()->create(['name' => $request->validated('name'), 'guard_name' => 'web'])
            ->syncPermissions($request->validated('permissions') ?? []);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Rol creado correctamente.']);

        return to_route('configuration.roles.index');
    }

    public function update(UpdateRoleRequest $request, Role $role): RedirectResponse
    {
        $this->guardAgainstSuperAdmin($role);

        $role->update(['name' => $request->validated('name')]);
        $role->syncPermissions($request->validated('permissions') ?? []);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Rol actualizado correctamente.']);

        return to_route('configuration.roles.index');
    }

    public function destroy(Role $role): RedirectResponse
    {
        $this->guardAgainstSuperAdmin($role);

        try {
            $role->delete();
            Inertia::flash('toast', ['type' => 'success', 'message' => 'Rol eliminado correctamente.']);
        } catch (QueryException) {
            Inertia::flash('toast', ['type' => 'error', 'message' => 'No se puede eliminar el rol porque está asignado a usuarios.']);
        }

        return to_route('configuration.roles.index');
    }

    private function guardAgainstSuperAdmin(Role $role): void
    {
        abort_if($role->name === 'SuperAdmin', 403);
    }
}
