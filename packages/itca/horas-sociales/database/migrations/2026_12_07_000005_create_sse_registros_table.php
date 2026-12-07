<?php

/* Tabla del control diario con una fila por cada día trabajado en un proyecto */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sse_registros', function (Blueprint $table) {
            $table->id();
            $table->foreignId('proyecto_id')->constrained('sse_proyectos')->cascadeOnDelete();
            $table->date('fecha');
            $table->text('actividad');
            $table->unsignedTinyInteger('horas');
            $table->string('tipo', 20)->default('general');
            $table->string('estado', 20)->default('enviado');
            $table->text('comentario_coordinador')->nullable();
            $table->timestamp('resuelto_at')->nullable();
            $table->unsignedBigInteger('resuelto_por')->nullable();
            $table->timestamps();

            $table->index(['proyecto_id', 'fecha']);
            $table->index(['estado', 'fecha']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sse_registros');
    }
};
