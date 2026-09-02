<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->nullable()->constrained('companies')->nullOnDelete();
            $table->foreignId('customer_id')->nullable()->constrained('customers')->nullOnDelete();
            $table->foreignId('sucursal_id')->nullable()->constrained('sucursals')->nullOnDelete();
            $table->string('ublVersion');
            $table->string('tipoDoc');
            $table->string('serie');
            $table->string('correlativo');
            $table->date('fechaEmision');
            $table->string('tipoDocAfectado');
            $table->string('numDocfectado');
            $table->string('codMotivo');
            $table->text('desMotivo');
            $table->string('tipoMoneda');
            $table->decimal('mtoOperGravadas', 8, 2);
            $table->decimal('mtoIGV', 8, 2);
            $table->decimal('totalImpuestos', 8, 2);
            $table->decimal('mtoImpVenta', 8, 2);
            $table->string('monto_letras');
            $table->json('legends')->nullable();
            $table->string('xml_path')->nullable();
            $table->string('xml_hash')->nullable();
            $table->text('cdr_description')->nullable();
            $table->string('cdr_code')->nullable();
            $table->text('cdr_note')->nullable();
            $table->string('cdr_path')->nullable();
            $table->string('errorCode')->nullable();
            $table->text('errorMessage')->nullable();
            $table->string('estado')->nullable();
            $table->timestamps();

            $table->index(['tipoDoc', 'serie', 'correlativo']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notes');
    }
};
