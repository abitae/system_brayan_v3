<?php

namespace App\Models\Facturacion;

use Illuminate\Database\Eloquent\Model;

/**
 * Catálogo SUNAT 51 (tipo de operación del Registro de Ventas e Ingresos, incluye el/los comprobante(s) asociado(s)). Ver SunatTipoOperacion17 para el catálogo homónimo 17.
 *
 * @property string $codigo
 * @property string $descripcion
 * @property string $tipo_de_comprobante_asociado
 */
class SunatTipoOperacion51 extends Model
{
    protected $table = 'sunat_51';

    protected $primaryKey = 'codigo';

    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = false;
}
