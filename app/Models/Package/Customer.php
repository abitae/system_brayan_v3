<?php

namespace App\Models\Package;

use App\Models\Facturacion\Despatche;
use App\Models\Facturacion\Invoice;
use App\Models\Facturacion\Note;
use App\Models\Facturacion\Ticket;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $type_code
 * @property string $code
 * @property string $name
 * @property string|null $phone
 * @property string|null $email
 * @property string|null $address
 * @property string|null $ubigeo
 * @property bool $isActive
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['type_code', 'code', 'name', 'phone', 'email', 'address', 'ubigeo', 'isActive'])]
class Customer extends Model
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
    public function encomiendasRemitente(): HasMany
    {
        return $this->hasMany(Encomienda::class, 'customer_id', 'id');
    }

    /**
     * @return HasMany<Encomienda, $this>
     */
    public function encomiendasDestinatario(): HasMany
    {
        return $this->hasMany(Encomienda::class, 'customer_dest_id', 'id');
    }

    /**
     * @return HasMany<Encomienda, $this>
     */
    public function encomiendasFacturacion(): HasMany
    {
        return $this->hasMany(Encomienda::class, 'customer_fact_id', 'id');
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
    public function despachFlete(): HasMany
    {
        return $this->hasMany(Despatche::class, 'flete_id', 'id');
    }

    /**
     * @return HasMany<Despatche, $this>
     */
    public function despachRemitente(): HasMany
    {
        return $this->hasMany(Despatche::class, 'remitente_id', 'id');
    }

    /**
     * @return HasMany<Despatche, $this>
     */
    public function despachDestinatario(): HasMany
    {
        return $this->hasMany(Despatche::class, 'destinatario_id', 'id');
    }

    /**
     * @return HasMany<Note, $this>
     */
    public function notes(): HasMany
    {
        return $this->hasMany(Note::class);
    }
}
