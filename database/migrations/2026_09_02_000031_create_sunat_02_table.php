<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sunat_02', function (Blueprint $table) {
            $table->id();
            $table->string('CountryName', 58)->nullable();
            $table->string('CurrencyName', 65)->nullable();
            $table->string('Currency', 3)->nullable();
            $table->integer('CurrencyNumber')->nullable();
            $table->string('CurrencyMeasurementUnits', 4)->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sunat_02');
    }
};
