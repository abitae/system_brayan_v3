<?php

namespace App\Models\Frontend;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $reclamo_nombre
 * @property string $reclamo_documento
 * @property string $reclamo_telefono
 * @property string $reclamo_email
 * @property string $reclamo_direccion
 * @property string $reclamo_tipo
 * @property string $reclamo_producto
 * @property string $reclamo_monto
 * @property string $reclamo_descripcion
 * @property string $reclamo_politicas
 * @property bool $isActive
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable([
    'reclamo_nombre', 'reclamo_documento', 'reclamo_telefono', 'reclamo_email', 'reclamo_direccion',
    'reclamo_tipo', 'reclamo_producto', 'reclamo_monto', 'reclamo_descripcion', 'reclamo_politicas',
    'isActive',
])]
class Reclamacion extends Model
{
    protected function casts(): array
    {
        return [
            'isActive' => 'boolean',
        ];
    }
}
