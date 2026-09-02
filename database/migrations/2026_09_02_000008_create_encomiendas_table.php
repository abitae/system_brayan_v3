<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('encomiendas', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();

            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('transportista_id')->nullable()->constrained('transportistas')->restrictOnDelete();
            $table->foreignId('vehiculo_id')->nullable()->constrained('vehiculos')->restrictOnDelete();

            $table->foreignId('customer_id')->constrained('customers')->restrictOnDelete();
            $table->foreignId('sucursal_id')->constrained('sucursals')->restrictOnDelete();

            $table->foreignId('customer_dest_id')->constrained('customers')->restrictOnDelete();
            $table->foreignId('sucursal_dest_id')->constrained('sucursals')->restrictOnDelete();

            $table->string('partida_direccion')->nullable();
            $table->string('partida_ubigeo')->nullable();
            $table->string('llegada_direccion')->nullable();
            $table->string('llegada_ubigeo')->nullable();

            $table->foreignId('customer_fact_id')->constrained('customers')->restrictOnDelete();

            $table->decimal('cantidad', 8, 2);
            $table->decimal('monto', 8, 2);

            $table->decimal('monto_descuento', 8, 2)->nullable();
            $table->string('motivo_descuento')->nullable();

            $table->unsignedInteger('doc_ticket')->nullable();
            $table->unsignedInteger('doc_guia')->nullable();
            $table->unsignedInteger('doc_factura')->nullable();

            $table->dateTime('fecha_creacion')->nullable();
            $table->dateTime('fecha_envio')->nullable();
            $table->dateTime('fecha_recepcion')->nullable();
            $table->dateTime('fecha_entrega')->nullable();
            $table->dateTime('fecha_retorno')->nullable();

            $table->string('estado_pago');
            $table->string('tipo_pago')->default('Contado');
            $table->string('metodo_pago')->nullable();
            $table->string('tipo_comprobante');

            $table->string('estado_credito')->nullable();

            $table->json('docsTraslado')->nullable();

            $table->text('glosa')->nullable();
            $table->text('observation')->nullable();
            $table->string('estado_encomienda');
            $table->unsignedInteger('pin');
            $table->boolean('isTransbordo')->default(false);
            $table->boolean('isHome')->default(false);
            $table->boolean('isReturn')->default(false);
            $table->boolean('isActive')->default(true);
            $table->timestamps();

            $table->index(['sucursal_id', 'estado_encomienda']);
            $table->index(['sucursal_dest_id', 'estado_encomienda']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('encomiendas');
    }
};
