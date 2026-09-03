<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sunat_05', function (Blueprint $table) {
            $table->string('codigo', 4)->primary();
            $table->string('descripcion', 33);
            $table->string('codigo_internacional', 3);
            $table->string('nombre', 6);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sunat_05');
    }
};
