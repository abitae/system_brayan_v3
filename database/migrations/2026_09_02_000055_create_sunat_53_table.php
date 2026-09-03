<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sunat_53', function (Blueprint $table) {
            $table->string('codigo', 2)->primary();
            $table->string('descripcion', 86);
            $table->string('nivel', 6);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sunat_53');
    }
};
