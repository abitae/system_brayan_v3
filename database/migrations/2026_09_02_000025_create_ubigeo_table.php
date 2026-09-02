<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ubigeo', function (Blueprint $table) {
            $table->char('ubigeo1', 6)->nullable();
            $table->string('dpto', 32)->nullable();
            $table->string('prov', 32)->nullable();
            $table->string('distrito', 32)->nullable();
            $table->char('ubigeo2', 6)->nullable()->index();
            $table->string('orden', 1)->default('0');
            $table->string('texto_ubigeo', 100)->nullable()->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ubigeo');
    }
};
