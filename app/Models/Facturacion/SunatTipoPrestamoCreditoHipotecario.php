<?php

namespace App\Models\Facturacion;

use Illuminate\Database\Eloquent\Model;

/**
 * Catálogo SUNAT 25 (tipo de préstamo para crédito hipotecario). El archivo fuente "26_tipo_prestamo_credito_hipotecario.sql" crea la tabla real "sunat_25" (numeración de archivo desalineada con el catálogo SUNAT real, verificado en el CREATE TABLE del dump).
 *
 * @property string $codigo
 * @property string $descripcion
 */
class SunatTipoPrestamoCreditoHipotecario extends Model
{
    protected $table = 'sunat_25';

    protected $primaryKey = 'codigo';

    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = false;
}
