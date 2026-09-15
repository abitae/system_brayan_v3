<?php

namespace App\Services;

use App\Models\Configuration\Sucursal;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

class SucursalContext
{
    public const SESSION_KEY = 'active_sucursal_id';

    public function active(Request $request): ?Sucursal
    {
        $user = $request->user();

        if (! $user) {
            return null;
        }

        if (! $user->hasRole('SuperAdmin')) {
            return $user->sucursal;
        }

        $selectedId = (int) $request->session()->get(self::SESSION_KEY);
        $selected = $selectedId > 0
            ? Sucursal::query()->whereKey($selectedId)->where('isActive', true)->first()
            : null;

        if ($selected) {
            return $selected;
        }

        $fallback = $user->sucursal?->isActive
            ? $user->sucursal
            : Sucursal::query()->where('isActive', true)->orderBy('name')->first();

        if ($fallback) {
            $request->session()->put(self::SESSION_KEY, $fallback->id);
        }

        return $fallback;
    }

    /**
     * @return Collection<int, Sucursal>
     */
    public function options(Request $request): Collection
    {
        if (! $request->user()?->hasRole('SuperAdmin')) {
            return collect();
        }

        return Sucursal::query()
            ->where('isActive', true)
            ->orderBy('name')
            ->get(['id', 'code', 'name']);
    }
}
