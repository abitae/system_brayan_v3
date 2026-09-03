<?php

namespace App\Http\Controllers;

use App\Models\Configuration\Sucursal;
use Inertia\Inertia;
use Inertia\Response;

class WebsiteController extends Controller
{
    /**
     * @return array<string, array<string, mixed>>
     */
    public static function servicios(): array
    {
        return [
            'mudanza' => [
                'title' => 'Servicio de Mudanza',
                'summary' => 'Mudanzas seguras y eficientes para hogares y empresas.',
                'description' => 'Realizamos mudanzas seguras y eficientes para hogares y empresas, asegurando el traslado de sus pertenencias con el máximo cuidado.',
                'bullets' => [
                    'Planificación detallada del transporte',
                    'Personal altamente capacitado',
                    'Vehículos especializados para cada tipo de carga',
                ],
            ],
            'almacen' => [
                'title' => 'Almacenamiento Especializado',
                'summary' => 'Instalaciones adaptadas para preservar distintos tipos de mercancías.',
                'description' => 'Ofrecemos soluciones de almacenamiento con instalaciones adaptadas para preservar distintos tipos de mercancías.',
                'bullets' => [
                    'Monitoreo constante 24/7',
                    'Control de acceso seguro',
                    'Flexibilidad en tiempos de almacenamiento',
                ],
            ],
            'courier' => [
                'title' => 'Servicio de Courier',
                'summary' => 'Entrega rápida y segura de documentos y paquetes pequeños a nivel nacional.',
                'description' => 'Entrega rápida y segura de documentos y paquetes pequeños a nivel nacional, con seguimiento en tiempo real.',
                'bullets' => [
                    'Entrega Express: entregas en 24 horas para envíos locales',
                    'Seguridad garantizada: seguimiento en tiempo real de sus envíos',
                    'Tarifas competitivas según destino y peso',
                ],
            ],
            'door-to-door' => [
                'title' => 'Door to Door',
                'summary' => 'Servicio puerta a puerta con recolección y entrega personalizada.',
                'description' => 'Servicio puerta a puerta con recolección y entrega personalizada. Ideal para envíos que requieren atención especial y seguimiento detallado.',
                'bullets' => [
                    'Recojo en el domicilio o local del remitente',
                    'Entrega directa en el domicilio del destinatario',
                    'Seguimiento detallado durante todo el trayecto',
                ],
            ],
            'recojo' => [
                'title' => 'Servicio de Recojo',
                'summary' => 'Recogemos tus envíos donde y cuando lo necesites.',
                'description' => 'Facilitamos el recojo de mercancías desde cualquier punto de origen, adaptándonos a sus necesidades específicas.',
                'bullets' => [
                    'Coordinación de horario de recojo',
                    'Cobertura en Lima, Huancayo y Huancavelica',
                    'Atención personalizada para empresas y particulares',
                ],
            ],
            'carga-consolidada' => [
                'title' => 'Carga Consolidada',
                'summary' => 'Optimizamos costos y tiempos integrando mercancías de distintos clientes.',
                'description' => 'Optimizamos costos y tiempos integrando mercancías de diferentes clientes en un solo envío, manteniendo la eficiencia logística.',
                'bullets' => [
                    'Reducción de costos por envío',
                    'Optimización de rutas y tiempos de entrega',
                    'Ideal para volúmenes medianos y pequeños',
                ],
            ],
            'traslado-vehiculos' => [
                'title' => 'Traslado de Vehículos',
                'summary' => 'Transporte especializado para vehículos particulares y comerciales.',
                'description' => 'Transporte especializado para vehículos particulares y comerciales con equipos y procesos que garantizan máxima seguridad.',
                'bullets' => [
                    'Equipos especializados para carga de vehículos',
                    'Cobertura de seguro durante el traslado',
                    'Entrega en la sucursal de destino o a domicilio',
                ],
            ],
            'traslado-contenedores' => [
                'title' => 'Traslado de Contenedores',
                'summary' => 'Movilización de contenedores con altos estándares de seguridad.',
                'description' => 'Movilización de contenedores con altos estándares de seguridad y cumplimiento normativo en rutas nacionales.',
                'bullets' => [
                    'Cumplimiento de normativa de transporte de carga',
                    'Seguimiento del contenedor durante toda la ruta',
                    'Coordinación con puntos de origen y destino',
                ],
            ],
        ];
    }

    public function home(): Response
    {
        return Inertia::render('public/home');
    }

    public function nosotros(): Response
    {
        return Inertia::render('public/nosotros');
    }

    public function serviciosIndex(): Response
    {
        return Inertia::render('public/servicios/index', [
            'servicios' => collect(self::servicios())
                ->map(fn (array $servicio, string $slug) => [
                    'slug' => $slug,
                    'title' => $servicio['title'],
                    'summary' => $servicio['summary'],
                ])
                ->values(),
        ]);
    }

    public function serviciosShow(string $servicio): Response
    {
        $servicios = self::servicios();

        abort_unless(isset($servicios[$servicio]), 404, 'Servicio no encontrado.');

        return Inertia::render('public/servicios/show', [
            'slug' => $servicio,
            'servicio' => $servicios[$servicio],
        ]);
    }

    public function terminos(): Response
    {
        return Inertia::render('public/terminos');
    }

    public function prohibiciones(): Response
    {
        return Inertia::render('public/prohibiciones');
    }

    public function agencias(): Response
    {
        return Inertia::render('public/agencias', [
            'sucursales' => Sucursal::query()
                ->where('isActive', true)
                ->orderBy('name')
                ->get(['id', 'name', 'address', 'departamento', 'provincia', 'distrito', 'phone', 'email']),
        ]);
    }

    public function tarifario(): Response
    {
        return Inertia::render('public/tarifario');
    }

    public function rastrea(): Response
    {
        return Inertia::render('public/rastrea');
    }
}
