<?php

namespace App\Models\Facturacion;

use Illuminate\Database\Eloquent\Model;

/**
 * Catálogo SUNAT 09 (tipo de nota de crédito), sembrado en la Fase 1.
 *
 * @property string $codigo
 * @property string $descripcion
 */
class SunatMotivoNota extends Model
{
    protected $table = 'sunat_09';

    protected $primaryKey = 'codigo';

    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = false;
}
