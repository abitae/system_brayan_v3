<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sunat_07', function (Blueprint $table) {
            $table->string('codigo', 2)->primary();
            $table->string('descripcion', 43);
            $table->string('codigo_de_tributo', 11);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sunat_07');
    }
};
