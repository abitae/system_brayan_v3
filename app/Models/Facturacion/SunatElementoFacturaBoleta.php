<?php

namespace App\Models\Facturacion;

use Illuminate\Database\Eloquent\Model;

/**
 * Catálogo SUNAT 15 (elemento de factura/boleta).
 *
 * @property string $codigo
 * @property string $descripcion
 */
class SunatElementoFacturaBoleta extends Model
{
    protected $table = 'sunat_15';

    protected $primaryKey = 'codigo';

    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = false;
}
