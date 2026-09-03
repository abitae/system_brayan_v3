<?php

namespace App\Models\Facturacion;

use Illuminate\Database\Eloquent\Model;

/**
 * Catálogo SUNAT 14 (otros documentos tributarios).
 *
 * @property string $codigo
 * @property string $descripcion
 */
class SunatOtroDocumentoTributario extends Model
{
    protected $table = 'sunat_14';

    protected $primaryKey = 'codigo';

    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = false;
}
