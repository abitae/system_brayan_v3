<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sunat_27', function (Blueprint $table) {
            $table->string('codigo', 1)->primary();
            $table->string('descripcion', 139);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sunat_27');
    }
};
