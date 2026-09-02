<?php

namespace App\Http\Controllers\Configuration;

use App\Http\Controllers\Controller;
use App\Http\Requests\Configuration\UpdateCompanyRequest;
use App\Models\Configuration\Company;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class CompanyController extends Controller
{
    public function edit(): Response
    {
        $company = Company::query()->first();

        return Inertia::render('configuration/company/edit', [
            'company' => $company,
            'logoUrl' => $company?->logo_path ? Storage::disk('public')->url($company->logo_path) : null,
            'hasCertificate' => (bool) $company?->cert_path,
        ]);
    }

    public function update(UpdateCompanyRequest $request): RedirectResponse
    {
        $data = $request->safe()->except(['logo', 'certificate']);

        if (empty($data['sol_pass'])) {
            unset($data['sol_pass']);
        }

        if (empty($data['client_secret'])) {
            unset($data['client_secret']);
        }

        $company = Company::query()->firstOrNew();

        if ($request->hasFile('logo')) {
            if ($company->logo_path) {
                Storage::disk('public')->delete($company->logo_path);
            }
            $data['logo_path'] = $request->file('logo')->store('company', 'public');
        }

        if ($request->hasFile('certificate')) {
            if ($company->cert_path) {
                Storage::disk('public')->delete($company->cert_path);
            }
            $data['cert_path'] = $request->file('certificate')->store('company/certificates', 'public');
        }

        $company->fill($data);
        $company->save();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Datos de la empresa guardados correctamente.']);

        return to_route('configuration.company.edit');
    }
}
