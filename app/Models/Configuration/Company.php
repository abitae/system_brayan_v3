<?php

namespace App\Models\Configuration;

use App\Models\Facturacion\Despatche;
use App\Models\Facturacion\Invoice;
use App\Models\Facturacion\Note;
use App\Models\Facturacion\Ticket;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $ruc
 * @property string $razonSocial
 * @property string $nombreComercial
 * @property string $address
 * @property string|null $email
 * @property string|null $telephone
 * @property string|null $ubigeo
 * @property string|null $logo_path
 * @property string|null $ctaBanco
 * @property string|null $pin
 * @property string|null $nroMtc
 * @property string $sol_user
 * @property string $sol_pass
 * @property string $cert_path
 * @property string|null $client_id
 * @property string|null $client_secret
 * @property bool $production
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable([
    'ruc', 'razonSocial', 'nombreComercial', 'address', 'email', 'telephone', 'ubigeo',
    'logo_path', 'ctaBanco', 'pin', 'nroMtc', 'sol_user', 'sol_pass', 'cert_path',
    'client_id', 'client_secret', 'production',
])]
#[Hidden(['sol_pass', 'client_secret'])]
class Company extends Model
{
    protected function casts(): array
    {
        return [
            'production' => 'boolean',
        ];
    }

    /**
     * @return HasMany<Ticket, $this>
     */
    public function tickets(): HasMany
    {
        return $this->hasMany(Ticket::class);
    }

    /**
     * @return HasMany<Invoice, $this>
     */
    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    /**
     * @return HasMany<Despatche, $this>
     */
    public function despatchs(): HasMany
    {
        return $this->hasMany(Despatche::class);
    }

    /**
     * @return HasMany<Note, $this>
     */
    public function notes(): HasMany
    {
        return $this->hasMany(Note::class);
    }
}
