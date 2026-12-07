<?php

/* Tabla de fotos de evidencia de los registros de medio ambiente */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sse_evidencias', function (Blueprint $table) {
            $table->id();
            $table->foreignId('registro_id')->constrained('sse_registros')->cascadeOnDelete();
            $table->string('ruta');
            $table->string('nombre_original');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sse_evidencias');
    }
};
