<?php

namespace App\Http\Middleware;

use App\Models\Configuration\SubscriptionNotice;
use App\Models\User;
use App\Services\SucursalContext;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    public function __construct(private readonly SucursalContext $sucursalContext) {}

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
            'branchContext' => $this->branchContext($request),
        ];
    }

    /**
     * @return array{canSwitch: bool, active: array{id: int, code: string, name: string}|null, options: array<int, array{id: int, code: string, name: string}>}
     */
    private function branchContext(Request $request): array
    {
        $active = $this->sucursalContext->active($request);

        return [
            'canSwitch' => (bool) $request->user()?->hasRole('SuperAdmin'),
            'active' => $active?->only(['id', 'code', 'name']),
            'options' => $this->sucursalContext->options($request)
                ->map(fn ($sucursal) => $sucursal->only(['id', 'code', 'name']))
                ->values()
                ->all(),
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
