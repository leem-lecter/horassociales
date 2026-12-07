<?php

/* Tabla de hojas de finalización con una hoja por proyecto */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sse_finalizaciones', function (Blueprint $table) {
            $table->id();
            $table->foreignId('proyecto_id')->unique()->constrained('sse_proyectos')->cascadeOnDelete();
            $table->string('institucion_direccion')->nullable();
            $table->string('institucion_telefono', 8)->nullable();
            $table->string('institucion_correo')->nullable();
            $table->date('fecha_finalizacion')->nullable();
            $table->text('observaciones')->nullable();
            $table->string('estado', 20)->default('borrador');
            $table->text('comentario_coordinador')->nullable();
            $table->timestamp('enviado_at')->nullable();
            $table->timestamp('resuelto_at')->nullable();
            $table->unsignedBigInteger('resuelto_por')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sse_finalizaciones');
    }
};
