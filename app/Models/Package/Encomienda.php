<?php

namespace App\Models\Package;

use App\Models\Configuration\Sucursal;
use App\Models\Configuration\Transportista;
use App\Models\Configuration\Vehiculo;
use App\Models\Facturacion\Despatche;
use App\Models\Facturacion\Invoice;
use App\Models\Facturacion\Ticket;
use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $code
 * @property int $user_id
 * @property int|null $transportista_id
 * @property int|null $vehiculo_id
 * @property int $customer_id
 * @property int $sucursal_id
 * @property int $customer_dest_id
 * @property int $sucursal_dest_id
 * @property string|null $partida_direccion
 * @property string|null $partida_ubigeo
 * @property string|null $llegada_direccion
 * @property string|null $llegada_ubigeo
 * @property int $customer_fact_id
 * @property float $cantidad
 * @property float $monto
 * @property float|null $monto_descuento
 * @property string|null $motivo_descuento
 * @property int|null $doc_ticket
 * @property int|null $doc_guia
 * @property int|null $doc_factura
 * @property Carbon|null $fecha_creacion
 * @property Carbon|null $fecha_envio
 * @property Carbon|null $fecha_recepcion
 * @property Carbon|null $fecha_entrega
 * @property Carbon|null $fecha_retorno
 * @property string $estado_pago
 * @property string $tipo_pago
 * @property string|null $metodo_pago
 * @property string $tipo_comprobante
 * @property string|null $estado_credito
 * @property array<int, mixed>|null $docsTraslado
 * @property string|null $glosa
 * @property string|null $observation
 * @property string $estado_encomienda
 * @property int $pin
 * @property bool $isTransbordo
 * @property bool $isHome
 * @property bool $isPickupHome
 * @property bool $isReturn
 * @property bool $isActive
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property Customer $remitente
 * @property Customer $destinatario
 * @property Customer $facturacion
 * @property Sucursal $sucursalRemitente
 * @property Sucursal $sucursalDestinatario
 */
#[Fillable([
    'code', 'user_id', 'transportista_id', 'vehiculo_id', 'customer_id', 'sucursal_id',
    'customer_dest_id', 'sucursal_dest_id', 'partida_direccion', 'partida_ubigeo',
    'llegada_direccion', 'llegada_ubigeo', 'customer_fact_id', 'cantidad', 'monto',
    'monto_descuento', 'motivo_descuento', 'doc_ticket', 'doc_guia', 'doc_factura',
    'fecha_creacion', 'fecha_envio', 'fecha_recepcion', 'fecha_entrega', 'fecha_retorno',
    'estado_pago', 'tipo_pago', 'metodo_pago', 'tipo_comprobante', 'estado_credito',
    'docsTraslado', 'glosa', 'observation', 'estado_encomienda', 'pin', 'isTransbordo',
    'isHome', 'isPickupHome', 'isReturn', 'isActive',
])]
#[Hidden(['pin'])]
class Encomienda extends Model
{
    protected function casts(): array
    {
        return [
            'docsTraslado' => 'array',
            'fecha_creacion' => 'datetime',
            'fecha_envio' => 'datetime',
            'fecha_recepcion' => 'datetime',
            'fecha_entrega' => 'datetime',
            'fecha_retorno' => 'datetime',
            'isTransbordo' => 'boolean',
            'isHome' => 'boolean',
            'isPickupHome' => 'boolean',
            'isReturn' => 'boolean',
            'isActive' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<Transportista, $this>
     */
    public function transportista(): BelongsTo
    {
        return $this->belongsTo(Transportista::class);
    }

    /**
     * @return BelongsTo<Vehiculo, $this>
     */
    public function vehiculo(): BelongsTo
    {
        return $this->belongsTo(Vehiculo::class);
    }

    /**
     * @return BelongsTo<Customer, $this>
     */
    public function remitente(): BelongsTo
    {
        return $this->belongsTo(Customer::class, 'customer_id', 'id');
    }

    /**
     * @return BelongsTo<Sucursal, $this>
     */
    public function sucursalRemitente(): BelongsTo
    {
        return $this->belongsTo(Sucursal::class, 'sucursal_id', 'id');
    }

    /**
     * @return BelongsTo<Customer, $this>
     */
    public function destinatario(): BelongsTo
    {
        return $this->belongsTo(Customer::class, 'customer_dest_id', 'id');
    }

    /**
     * @return BelongsTo<Customer, $this>
     */
    public function facturacion(): BelongsTo
    {
        return $this->belongsTo(Customer::class, 'customer_fact_id', 'id');
    }

    /**
     * @return BelongsTo<Sucursal, $this>
     */
    public function sucursalDestinatario(): BelongsTo
    {
        return $this->belongsTo(Sucursal::class, 'sucursal_dest_id', 'id');
    }

    /**
     * @return HasMany<Paquete, $this>
     */
    public function paquetes(): HasMany
    {
        return $this->hasMany(Paquete::class);
    }

    /**
     * @return HasOne<Ticket, $this>
     */
    public function ticket(): HasOne
    {
        return $this->hasOne(Ticket::class);
    }

    /**
     * @return HasOne<Invoice, $this>
     */
    public function invoice(): HasOne
    {
        return $this->hasOne(Invoice::class);
    }

    /**
     * @return HasOne<Despatche, $this>
     */
    public function despatche(): HasOne
    {
        return $this->hasOne(Despatche::class);
    }
}
