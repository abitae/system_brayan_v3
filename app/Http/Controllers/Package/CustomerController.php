<?php

namespace App\Http\Controllers\Package;

use App\Http\Controllers\Controller;
use App\Http\Requests\Package\StoreCustomerRequest;
use App\Http\Requests\Package\UpdateCustomerRequest;
use App\Models\Package\Customer;
use App\Services\DocumentLookupService;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CustomerController extends Controller
{
    public function index(Request $request): Response
    {
        $search = (string) $request->query('search', '');

        $customers = Customer::query()
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($inner) use ($search) {
                    $inner->where('code', 'like', "%{$search}%")
                        ->orWhere('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                });
            })
            ->orderBy('name')
            ->paginate(10)
            ->withQueryString();

        return Inertia::render('package/customers/index', [
            'customers' => $customers,
            'filters' => ['search' => $search],
        ]);
    }

    public function store(StoreCustomerRequest $request): RedirectResponse|JsonResponse
    {
        $customer = Customer::query()->create([...$request->validated(), 'isActive' => true]);

        if ($request->wantsJson()) {
            return response()->json(['customer' => $customer]);
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Cliente creado correctamente.']);

        return to_route('clientes.index');
    }

    public function update(UpdateCustomerRequest $request, Customer $customer): RedirectResponse
    {
        $customer->update($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Cliente actualizado correctamente.']);

        return to_route('clientes.index');
    }

    public function toggle(Customer $customer): RedirectResponse
    {
        $customer->update(['isActive' => ! $customer->isActive]);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Estado actualizado correctamente.']);

        return to_route('clientes.index');
    }

    public function destroy(Customer $customer): RedirectResponse
    {
        try {
            $customer->delete();
            Inertia::flash('toast', ['type' => 'success', 'message' => 'Cliente eliminado correctamente.']);
        } catch (QueryException) {
            Inertia::flash('toast', ['type' => 'error', 'message' => 'No se puede eliminar el cliente porque tiene información relacionada.']);
        }

        return to_route('clientes.index');
    }

    public function search(Request $request, DocumentLookupService $lookup): JsonResponse
    {
        $data = $request->validate([
            'type_code' => ['required', 'string', 'max:2'],
            'code' => ['required', 'string', 'max:20'],
        ]);

        $customer = Customer::query()
            ->where('type_code', $data['type_code'])
            ->where('code', $data['code'])
            ->first();

        if (! $customer) {
            $found = $lookup->lookup($data['type_code'], $data['code']);

            if ($found) {
                $customer = Customer::query()->firstOrCreate(
                    ['type_code' => $data['type_code'], 'code' => $data['code']],
                    [...$found, 'isActive' => true],
                );
            }
        }

        return response()->json(['customer' => $customer]);
    }
}
