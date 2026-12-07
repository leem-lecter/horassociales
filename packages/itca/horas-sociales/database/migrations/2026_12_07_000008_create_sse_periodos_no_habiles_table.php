<?php

/* Tabla de asuetos y vacaciones en los que no se hacen horas sociales */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sse_periodos_no_habiles', function (Blueprint $table) {
            $table->id();
            $table->string('nombre');
            $table->date('fecha_inicio');
            $table->date('fecha_fin');
            $table->string('origen', 20)->default('manual');
            $table->timestamps();

            $table->index(['fecha_inicio', 'fecha_fin']);
            $table->unique(['nombre', 'fecha_inicio']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sse_periodos_no_habiles');
    }
};
