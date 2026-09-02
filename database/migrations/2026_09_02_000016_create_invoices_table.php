<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('invoices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('encomienda_id')->nullable()->constrained('encomiendas')->nullOnDelete();
            $table->foreignId('sucursal_id')->nullable()->constrained('sucursals')->nullOnDelete();
            $table->foreignId('company_id')->constrained('companies')->restrictOnDelete();
            $table->foreignId('client_id')->constrained('customers')->restrictOnDelete();
            $table->string('tipoDoc');
            $table->string('tipoOperacion');
            $table->string('serie');
            $table->string('correlativo');
            $table->string('fechaEmision');
            $table->string('formaPago_moneda');
            $table->string('formaPago_tipo');
            $table->string('tipoMoneda');
            $table->decimal('mtoOperGravadas', 8, 2);
            $table->decimal('mtoIGV', 8, 2);
            $table->decimal('totalImpuestos', 8, 2);
            $table->decimal('valorVenta', 8, 2);
            $table->decimal('subTotal', 8, 2);
            $table->decimal('mtoImpVenta', 8, 2);
            $table->string('monto_letras');
            $table->string('codBienDetraccion')->nullable();
            $table->string('codMedioPago')->nullable();
            $table->string('ctaBanco')->nullable();
            $table->decimal('setPercent', 8, 2)->nullable();
            $table->decimal('setMount', 8, 2)->nullable();
            $table->string('observacion')->nullable();
            $table->json('legends')->nullable();
            $table->string('note_reference')->nullable();
            $table->string('xml_path')->nullable();
            $table->string('xml_hash')->nullable();
            $table->string('cdr_description')->nullable();
            $table->string('cdr_code')->nullable();
            $table->text('cdr_note')->nullable();
            $table->string('cdr_path')->nullable();
            $table->string('errorCode')->nullable();
            $table->text('errorMessage')->nullable();
            $table->string('docAdjunto_type')->nullable();
            $table->string('docAdjunto')->nullable();
            $table->string('estado')->nullable();
            $table->string('baja_ticket')->nullable();
            $table->string('baja_cdr_path')->nullable();
            $table->string('baja_motivo')->nullable();
            $table->timestamps();

            $table->index(['tipoDoc', 'serie', 'correlativo']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('invoices');
    }
};
