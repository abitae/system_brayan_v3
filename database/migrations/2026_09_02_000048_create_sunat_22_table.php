<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sunat_22', function (Blueprint $table) {
            $table->string('codigo', 2)->primary();
            $table->string('descripcion', 62);
            $table->decimal('porcentaje', 3, 1);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sunat_22');
    }
};
