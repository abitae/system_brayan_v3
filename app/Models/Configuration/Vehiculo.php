<?php

namespace App\Models\Configuration;

use App\Models\Package\Encomienda;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $placa
 * @property string $marca
 * @property string $modelo
 * @property string $tipo
 * @property string|null $color
 * @property string|null $largo
 * @property string|null $ancho
 * @property string|null $alto
 * @property string|null $pesoBruto
 * @property string|null $pesoNeto
 * @property array<int, string>|null $images
 * @property string|null $mtc
 * @property string|null $nroCirculacion
 * @property string|null $codEmisor
 * @property string|null $nroAutorizacion
 * @property bool $isActive
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable([
    'placa', 'marca', 'modelo', 'tipo', 'color', 'largo', 'ancho', 'alto', 'pesoBruto', 'pesoNeto',
    'images', 'mtc', 'nroCirculacion', 'codEmisor', 'nroAutorizacion', 'isActive',
])]
class Vehiculo extends Model
{
    protected function casts(): array
    {
        return [
            'images' => 'array',
            'isActive' => 'boolean',
        ];
    }

    /**
     * @return HasMany<Encomienda, $this>
     */
    public function encomiendas(): HasMany
    {
        return $this->hasMany(Encomienda::class);
    }

    /**
     * @return HasMany<SucursalConfiguration, $this>
     */
    public function sucursalConfigurations(): HasMany
    {
        return $this->hasMany(SucursalConfiguration::class);
    }
}
