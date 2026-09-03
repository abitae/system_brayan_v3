<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sunat_51', function (Blueprint $table) {
            $table->string('codigo', 4)->primary();
            $table->string('descripcion', 143);
            $table->string('tipo_de_comprobante_asociado', 21);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sunat_51');
    }
};
