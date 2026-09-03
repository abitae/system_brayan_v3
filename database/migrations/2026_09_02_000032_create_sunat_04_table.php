<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sunat_04', function (Blueprint $table) {
            $table->id();
            $table->string('Country', 44)->nullable();
            $table->string('A2', 3)->nullable();
            $table->string('A3', 3)->nullable();
            $table->string('Number', 3)->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sunat_04');
    }
};
