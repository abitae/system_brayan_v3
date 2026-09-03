<?php

namespace App\Models\Facturacion;

use Illuminate\Database\Eloquent\Model;

/**
 * Catálogo SUNAT 04 (código de país). El dump original no declara PRIMARY KEY, por lo que se usa un id autoincremental estándar.
 *
 * @property int $id
 * @property string|null $Country
 * @property string|null $A2
 * @property string|null $A3
 * @property string|null $Number
 */
class SunatCodigoPais extends Model
{
    protected $table = 'sunat_04';

    public $timestamps = false;
}
