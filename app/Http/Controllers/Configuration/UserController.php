<?php

namespace App\Http\Controllers\Configuration;

use App\Http\Controllers\Controller;
use App\Http\Requests\Configuration\StoreUserRequest;
use App\Http\Requests\Configuration\UpdateUserRequest;
use App\Models\Configuration\Sucursal;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Spatie\Permission\Models\Role;

class UserController extends Controller
{
    public function index(): Response
    {
        $users = User::query()
            ->whereDoesntHave('roles', fn ($query) => $query->where('name', 'SuperAdmin'))
            ->with(['sucursal', 'roles'])
            ->latest('id')
            ->paginate(10)
            ->withQueryString();

        return Inertia::render('configuration/usuarios/index', [
            'users' => $users,
            'sucursales' => Sucursal::query()->where('isActive', true)->orderBy('name')->get(),
            'roles' => Role::query()->where('name', '!=', 'SuperAdmin')->orderBy('name')->get(),
        ]);
    }

    public function store(StoreUserRequest $request): RedirectResponse
    {
        $password = Str::password(12);

        $user = User::query()->create([
            'name' => $request->validated('name'),
            'email' => $request->validated('email'),
            'password' => Hash::make($password),
            'sucursal_id' => $request->validated('sucursal_id'),
            'is_active' => true,
        ]);

        $user->syncRoles([$request->validated('role')]);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => "Usuario creado correctamente. Contraseña generada: {$password}",
        ]);

        return to_route('configuration.usuarios.index');
    }

    public function update(UpdateUserRequest $request, User $user): RedirectResponse
    {
        $this->guardAgainstSuperAdmin($user);

        $data = [
            'name' => $request->validated('name'),
            'email' => $request->validated('email'),
            'sucursal_id' => $request->validated('sucursal_id'),
        ];

        if ($request->validated('password')) {
            $data['password'] = Hash::make($request->validated('password'));
        }

        $user->update($data);
        $user->syncRoles([$request->validated('role')]);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Usuario actualizado correctamente.']);

        return to_route('configuration.usuarios.index');
    }

    public function toggle(User $user): RedirectResponse
    {
        $this->guardAgainstSuperAdmin($user);

        if ($user->id === request()->user()?->id) {
            throw ValidationException::withMessages(['user' => 'No puede desactivar su propio usuario.']);
        }

        $user->update(['is_active' => ! $user->is_active]);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Estado actualizado correctamente.']);

        return to_route('configuration.usuarios.index');
    }

    public function destroy(User $user): RedirectResponse
    {
        $this->guardAgainstSuperAdmin($user);

        if ($user->id === request()->user()?->id) {
            throw ValidationException::withMessages(['user' => 'No puede eliminar su propio usuario.']);
        }

        $user->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Usuario eliminado correctamente.']);

        return to_route('configuration.usuarios.index');
    }

    private function guardAgainstSuperAdmin(User $user): void
    {
        abort_if($user->hasRole('SuperAdmin'), 403);
    }
}
