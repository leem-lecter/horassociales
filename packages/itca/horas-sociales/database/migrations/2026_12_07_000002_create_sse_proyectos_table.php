<?php

/* Tabla de proyectos de trabajo con un proyecto por cada institución del estudiante */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sse_proyectos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('estudiante_id')->constrained('sse_estudiantes')->cascadeOnDelete();
            $table->string('estado', 20)->default('borrador');
            $table->string('institucion')->nullable();
            $table->string('institucion_telefono', 8)->nullable();
            $table->text('actividades_principales')->nullable();
            $table->string('supervisor_nombre')->nullable();
            $table->string('supervisor_correo')->nullable();
            $table->string('supervisor_telefono', 8)->nullable();
            $table->string('tiempo_estimado', 60)->nullable();
            $table->date('fecha_inicio')->nullable();
            $table->string('lugar_ejecucion')->nullable();
            $table->boolean('declaracion_aceptada')->default(false);
            $table->text('comentario_coordinador')->nullable();
            $table->timestamp('enviado_at')->nullable();
            $table->timestamp('resuelto_at')->nullable();
            $table->unsignedBigInteger('resuelto_por')->nullable();
            $table->timestamps();

            $table->index(['estudiante_id', 'estado']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sse_proyectos');
    }
};
