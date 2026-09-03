<?php

namespace App\Http\Controllers;

use Inertia\Inertia;
use Inertia\Response;

/**
 * RF-DSH-07: galería de video-tutoriales. Contenido estático (no hay un CMS
 * para tutoriales en el alcance de esta fase); los videos son placeholders
 * hasta que se disponga del material real de producción.
 */
class TutorialController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('tutoriales/index', [
            'videos' => [
                [
                    'id' => 'inicio',
                    'title' => 'Iniciando el sistema',
                    'description' => 'Guía paso a paso para iniciar el sistema y actualizar tus credenciales.',
                    'duration' => '4:30 min',
                    'thumbnail' => null,
                    'videoUrl' => 'https://interactive-examples.mdn.mozilla.net/media/cc0-videos/flower.mp4',
                ],
                [
                    'id' => 'encomiendas',
                    'title' => 'Registro y seguimiento de encomiendas',
                    'description' => 'Aprende a registrar, enviar, recibir y entregar encomiendas.',
                    'duration' => '3:15 min',
                    'thumbnail' => null,
                    'videoUrl' => 'https://interactive-examples.mdn.mozilla.net/media/cc0-videos/flower.mp4',
                ],
                [
                    'id' => 'facturacion',
                    'title' => 'Emisión de comprobantes',
                    'description' => 'Cómo emitir boletas, facturas y notas de crédito electrónicas.',
                    'duration' => '5:00 min',
                    'thumbnail' => null,
                    'videoUrl' => 'https://interactive-examples.mdn.mozilla.net/media/cc0-videos/flower.mp4',
                ],
            ],
        ]);
    }
}
