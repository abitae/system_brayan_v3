<?php

namespace Database\Seeders;

use App\Models\Frontend\Message;
use App\Models\Frontend\Reclamacion;
use Illuminate\Database\Seeder;

class FrontendDemoSeeder extends Seeder
{
    public function run(): void
    {
        if (Message::query()->count() === 0) {
            Message::query()->create([
                'name' => 'Rosa Meléndez',
                'email' => 'rosa.melendez@example.com',
                'phone' => '987112233',
                'select' => 'Cotización',
                'message' => 'Buenos días, quisiera cotizar el envío de 3 cajas de Lima a Arequipa.',
                'isActive' => true,
            ]);

            Message::query()->create([
                'name' => 'Jorge Salazar',
                'email' => 'jorge.salazar@example.com',
                'phone' => '987445566',
                'select' => 'Consulta general',
                'message' => '¿Tienen agencia en Tacna? Necesito enviar un paquete la próxima semana.',
                'isActive' => true,
            ]);
        }

        if (Reclamacion::query()->count() === 0) {
            Reclamacion::query()->create([
                'reclamo_nombre' => 'Patricia Alvarado',
                'reclamo_documento' => '41556677',
                'reclamo_telefono' => '987778899',
                'reclamo_email' => 'patricia.alvarado@example.com',
                'reclamo_direccion' => 'Av. La Marina 550, Lima',
                'reclamo_tipo' => 'Reclamo',
                'reclamo_producto' => 'Servicio de encomienda',
                'reclamo_monto' => '150.00',
                'reclamo_descripcion' => 'Mi encomienda llegó con retraso de 2 días respecto a la fecha estimada.',
                'reclamo_politicas' => '1',
                'isActive' => true,
            ]);
        }
    }
}
