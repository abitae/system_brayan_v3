<?php

namespace App\Models\Configuration;

use App\Models\Package\Encomienda;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $type_code
 * @property string $dni
 * @property string $licencia
 * @property string $name
 * @property string $tipo
 * @property bool $isActive
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['type_code', 'licencia', 'dni', 'name', 'tipo', 'isActive'])]
class Transportista extends Model
{
    protected function casts(): array
    {
        return [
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
