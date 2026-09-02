<?php

namespace App\Models\Configuration;

use App\Models\Facturacion\Invoice;
use App\Models\Facturacion\Note;
use App\Models\Package\Encomienda;
use App\Models\Package\Manifiesto;
use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $code
 * @property string $codeSunat
 * @property float $igv
 * @property string $serieFactura
 * @property string $serieBoleta
 * @property string $serieGuiaRemision
 * @property string $serieNotaCreditoFactura
 * @property string $serieNotaCreditoBoleta
 * @property string $serieNotaDebitoFactura
 * @property string $serieNotaDebitoBoleta
 * @property string|null $color
 * @property string $name
 * @property string|null $departamento
 * @property string|null $provincia
 * @property string|null $distrito
 * @property string|null $urbanizacion
 * @property string $address
 * @property string|null $phone
 * @property string|null $email
 * @property string|null $ubigeo
 * @property bool $isActive
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable([
    'code', 'codeSunat', 'igv', 'serieFactura', 'serieBoleta', 'serieGuiaRemision',
    'serieNotaCreditoFactura', 'serieNotaCreditoBoleta', 'serieNotaDebitoFactura', 'serieNotaDebitoBoleta',
    'color', 'name', 'departamento', 'provincia', 'distrito', 'urbanizacion', 'address', 'phone',
    'email', 'ubigeo', 'isActive',
])]
class Sucursal extends Model
{
    protected function casts(): array
    {
        return [
            'igv' => 'decimal:2',
            'isActive' => 'boolean',
        ];
    }

    /**
     * @return HasMany<Encomienda, $this>
     */
    public function encomiendasRemitente(): HasMany
    {
        return $this->hasMany(Encomienda::class, 'sucursal_id', 'id');
    }

    /**
     * @return HasMany<Encomienda, $this>
     */
    public function encomiendasDestinatario(): HasMany
    {
        return $this->hasMany(Encomienda::class, 'sucursal_dest_id', 'id');
    }

    /**
     * @return HasMany<User, $this>
     */
    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    /**
     * @return HasMany<Manifiesto, $this>
     */
    public function manifiestos(): HasMany
    {
        return $this->hasMany(Manifiesto::class);
    }

    /**
     * @return HasMany<SucursalConfiguration, $this>
     */
    public function sucursalConfigurations(): HasMany
    {
        return $this->hasMany(SucursalConfiguration::class);
    }

    /**
     * @return HasMany<Invoice, $this>
     */
    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    /**
     * @return HasMany<Note, $this>
     */
    public function notes(): HasMany
    {
        return $this->hasMany(Note::class);
    }
}
