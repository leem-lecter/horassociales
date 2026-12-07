<?php

/* Tabla de estudiantes con los datos personales que piden los formularios del servicio social */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sse_estudiantes', function (Blueprint $table) {
            $table->id();
            $table->string('carnet', 20)->unique();
            $table->string('nombre');
            $table->string('correo')->nullable();
            $table->string('telefono', 8)->nullable();
            $table->string('escuela')->nullable();
            $table->string('sede', 40)->nullable();
            $table->string('carrera')->nullable();
            $table->string('tipo_carrera', 20)->nullable();
            $table->unsignedSmallInteger('anio_academico')->nullable();
            $table->string('anio_estudios', 15)->nullable();
            $table->string('jornada', 15)->nullable();
            $table->string('modalidad', 20)->nullable();
            $table->string('emergencia_nombre')->nullable();
            $table->string('emergencia_telefono', 8)->nullable();
            $table->string('coordinador')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sse_estudiantes');
    }
};
