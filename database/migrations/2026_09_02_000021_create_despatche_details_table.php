<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('despatche_details', function (Blueprint $table) {
            $table->id();
            $table->foreignId('despatche_id')->constrained('despatches')->cascadeOnDelete();
            $table->string('tipAfeIgv');
            $table->string('codProducto');
            $table->string('unidad');
            $table->string('descripcion');
            $table->decimal('cantidad', 8, 2);
            $table->decimal('mtoValorUnitario', 12, 4);
            $table->decimal('mtoValorVenta', 8, 2);
            $table->decimal('mtoBaseIgv', 8, 2);
            $table->decimal('porcentajeIgv', 8, 2);
            $table->decimal('igv', 8, 2);
            $table->decimal('totalImpuestos', 8, 2);
            $table->decimal('mtoPrecioUnitario', 8, 2);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('despatche_details');
    }
};
