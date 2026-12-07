<?php

/* Tabla del horario semanal del proyecto con una fila por día y turno */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sse_proyecto_horarios', function (Blueprint $table) {
            $table->id();
            $table->foreignId('proyecto_id')->constrained('sse_proyectos')->cascadeOnDelete();
            $table->unsignedTinyInteger('dia');
            $table->string('turno', 2);
            $table->time('hora_inicio');
            $table->time('hora_fin');
            $table->timestamps();

            $table->unique(['proyecto_id', 'dia', 'turno']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sse_proyecto_horarios');
    }
};
