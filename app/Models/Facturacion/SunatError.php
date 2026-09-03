<?php

namespace App\Models\Facturacion;

use Illuminate\Database\Eloquent\Model;

/**
 * Catálogo SUNAT de códigos de error de los servicios web de facturación electrónica (archivo 00_errors_sunat.sql, tabla real "sunat_errors").
 *
 * @property string $codigo
 * @property string $descripcion
 */
class SunatError extends Model
{
    protected $table = 'sunat_errors';

    protected $primaryKey = 'codigo';

    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = false;
}
