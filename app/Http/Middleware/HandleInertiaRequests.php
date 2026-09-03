<?php

namespace App\Http\Middleware;

use App\Models\Configuration\SubscriptionNotice;
use App\Models\User;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $user = $request->user();

        return [
            ...parent::share($request),
            'name' => config('app.name'),
            'auth' => [
                'user' => $user ? [
                    ...$user->toArray(),
                    'permissions' => $user->getAllPermissions()->pluck('name')->all(),
                    'roles' => $user->getRoleNames()->all(),
                ] : null,
            ],
            'sidebarOpen' => ! $request->hasCookie('sidebar_state') || $request->cookie('sidebar_state') === 'true',
            'subscriptionNotice' => $user ? $this->activeSubscriptionNotice() : null,
            'impersonating' => $this->impersonating($request),
        ];
    }

    /**
     * @return array{original_name: string}|null
     */
    private function impersonating(Request $request): ?array
    {
        $originalId = (int) $request->session()->get('impersonate.original_id');

        if ($originalId === 0) {
            return null;
        }

        $original = User::query()->find($originalId);

        return $original ? ['original_name' => $original->name] : null;
    }

    /**
     * @return array{id: int, fecha_vencimiento: string|null, is_activo: bool, is_close: bool}|null
     */
    private function activeSubscriptionNotice(): ?array
    {
        $notice = SubscriptionNotice::query()->where('is_activo', true)->where('is_close', false)->first();

        if (! $notice) {
            return null;
        }

        return [
            'id' => $notice->id,
            'fecha_vencimiento' => $notice->fecha_vencimiento?->format('d/m/Y'),
            'is_activo' => $notice->is_activo,
            'is_close' => $notice->is_close,
        ];
    }
}
