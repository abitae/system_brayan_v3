<?php

namespace App\Http\Controllers\Configuration;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;

class ImpersonateController extends Controller
{
    public function start(Request $request, User $user): RedirectResponse
    {
        $current = $request->user();

        abort_unless($current?->hasRole('SuperAdmin'), 403);
        abort_if($request->session()->has('impersonate.original_id'), 403, 'Ya está usando el sistema como otro usuario.');
        abort_if($user->hasRole('SuperAdmin'), 403, 'No se puede iniciar sesión como otro SuperAdmin.');
        abort_if($user->id === $current->id, 403);

        $request->session()->put('impersonate.original_id', $current->id);
        Auth::login($user);
        $request->session()->regenerate();

        Inertia::flash('toast', ['type' => 'success', 'message' => "Ahora está usando el sistema como {$user->name}."]);

        return to_route('dashboard');
    }

    public function stop(Request $request): RedirectResponse
    {
        $originalId = (int) $request->session()->get('impersonate.original_id');

        abort_if($originalId === 0, 403);

        $original = User::query()->findOrFail($originalId);

        $request->session()->forget('impersonate.original_id');
        Auth::login($original);
        $request->session()->regenerate();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Volvió a su cuenta original.']);

        return to_route('configuration.usuarios.index');
    }
}
