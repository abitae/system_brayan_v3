<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class DocumentLookupService
{
    /**
     * @return array{name: string, phone: ?string, email: ?string, address: ?string, ubigeo: ?string}|null
     */
    public function lookup(string $typeCode, string $code): ?array
    {
        $baseUrl = config('services.document_lookup.url');
        $token = config('services.document_lookup.token');

        if (! $baseUrl || ! $token) {
            return null;
        }

        if ($typeCode === '1') {
            $tipo = 'persona';
        } elseif ($typeCode === '6') {
            $tipo = 'empresa';
        } else {
            return null;
        }

        try {
            $response = Http::timeout(5)
                ->get(rtrim($baseUrl, '/')."/api/{$tipo}/{$code}/{$token}/completa");
        } catch (Throwable $e) {
            Log::warning('DocumentLookupService: request failed', ['message' => $e->getMessage()]);

            return null;
        }

        if (! $response->successful()) {
            return null;
        }

        $data = $response->json();

        if (! is_array($data) || ($data['respuesta'] ?? null) !== 'ok') {
            return null;
        }

        $result = $typeCode === '1'
            ? [
                'name' => (string) ($data['nombre'] ?? ''),
                'phone' => null,
                'email' => null,
                'address' => $data['direccion'] ?? null,
                'ubigeo' => $data['codigo_ubigeo'] ?? null,
            ]
            : [
                'name' => (string) ($data['razon_social'] ?? ''),
                'phone' => null,
                'email' => null,
                'address' => $data['direccion'] ?? null,
                'ubigeo' => $data['codigo_ubigeo'] ?? null,
            ];

        if ($result['name'] === '') {
            return null;
        }

        return $result;
    }
}
