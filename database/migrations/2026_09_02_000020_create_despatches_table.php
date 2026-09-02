<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('despatches', function (Blueprint $table) {
            $table->id();
            $table->foreignId('encomienda_id')->constrained('encomiendas')->restrictOnDelete();
            $table->string('tipoDoc');
            $table->string('serie');
            $table->string('correlativo');
            $table->string('fechaEmision');
            $table->foreignId('company_id')->constrained('companies')->restrictOnDelete();
            $table->foreignId('flete_id')->constrained('customers')->restrictOnDelete();
            $table->foreignId('remitente_id')->constrained('customers')->restrictOnDelete();
            $table->foreignId('destinatario_id')->constrained('customers')->restrictOnDelete();
            $table->string('codTraslado');
            $table->string('modTraslado');

            $table->json('docsTraslado')->nullable();

            $table->string('fecTraslado')->nullable();
            $table->string('pesoTotal')->nullable();
            $table->string('undPesoTotal')->nullable();
            $table->string('llegada_ubigueo')->nullable();
            $table->string('llegada_direccion')->nullable();
            $table->string('partida_ubigueo')->nullable();
            $table->string('partida_direccion')->nullable();
            $table->string('chofer_tipoDoc')->nullable();
            $table->string('chofer_nroDoc')->nullable();
            $table->string('chofer_licencia')->nullable();
            $table->string('chofer_nombres')->nullable();
            $table->string('chofer_apellidos')->nullable();
            $table->string('vehiculo_placa')->nullable();
            $table->string('xml_path')->nullable();
            $table->string('xml_hash')->nullable();
            $table->string('cdr_description')->nullable();
            $table->string('cdr_code')->nullable();
            $table->text('cdr_note')->nullable();
            $table->string('cdr_path')->nullable();
            $table->decimal('mtoIGV', 8, 2)->nullable();
            $table->decimal('valorVenta', 8, 2)->nullable();
            $table->decimal('mtoImpVenta', 8, 2)->nullable();
            $table->string('monto_letras');
            $table->decimal('setPercent', 8, 2)->nullable();
            $table->decimal('setMount', 8, 2)->nullable();
            $table->string('errorCode')->nullable();
            $table->string('errorMessage')->nullable();
            $table->string('ticket')->nullable();
            $table->string('estado')->nullable();
            $table->timestamps();

            $table->index(['tipoDoc', 'serie', 'correlativo']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('despatches');
    }
};
