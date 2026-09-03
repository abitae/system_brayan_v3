<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sunat_24', function (Blueprint $table) {
            $table->string('codigo_de_tarifa', 4)->primary();
            $table->string('codigo', 32);
            $table->string('servicio_aplicable', 4);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sunat_24');
    }
};
