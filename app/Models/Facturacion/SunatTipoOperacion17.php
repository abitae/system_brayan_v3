<?php

namespace App\Models\Facturacion;

use Illuminate\Database\Eloquent\Model;

/**
 * Catálogo SUNAT 17 (tipo de operación de comprobantes de pago). Existe un catálogo homónimo distinto, ver SunatTipoOperacion51 (catálogo 51, usado en el Registro de Ventas e incluye el comprobante asociado); se numeran según su catálogo SUNAT para evitar ambigüedad.
 *
 * @property string $codigo
 * @property string $descripcion
 */
class SunatTipoOperacion17 extends Model
{
    protected $table = 'sunat_17';

    protected $primaryKey = 'codigo';

    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = false;
}
