<?php

namespace App\Models\Facturacion;

use Illuminate\Database\Eloquent\Model;

/**
 * Catálogo SUNAT 02 (tipo de moneda / ISO 4217 por país). El dump original no declara PRIMARY KEY, por lo que se usa un id autoincremental estándar.
 *
 * @property int $id
 * @property string|null $CountryName
 * @property string|null $CurrencyName
 * @property string|null $Currency
 * @property int|null $CurrencyNumber
 * @property string|null $CurrencyMeasurementUnits
 */
class SunatTipoMoneda extends Model
{
    protected $table = 'sunat_02';

    public $timestamps = false;
}
