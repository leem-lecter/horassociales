<?php

/* Tabla de actividades del proyecto con su objetivo y su duración en horas */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sse_proyecto_objetivos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('proyecto_id')->constrained('sse_proyectos')->cascadeOnDelete();
            $table->string('actividad');
            $table->string('objetivo');
            $table->unsignedSmallInteger('duracion_horas');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sse_proyecto_objetivos');
    }
};
