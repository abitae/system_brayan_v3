<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('manifiestos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sucursal_id')->constrained('sucursals')->restrictOnDelete();
            $table->foreignId('sucursal_destino_id')->constrained('sucursals')->restrictOnDelete();
            $table->json('ids');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('manifiestos');
    }
};
