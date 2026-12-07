<?php

/* Actividad principal del proyecto con su objetivo y su duración en horas */

namespace Itca\HorasSociales\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProyectoObjetivo extends Model
{
    protected $table = 'sse_proyecto_objetivos';

    protected $fillable = ['actividad', 'objetivo', 'duracion_horas'];

    protected function casts(): array
    {
        return ['duracion_horas' => 'integer'];
    }

    public function proyecto(): BelongsTo
    {
        return $this->belongsTo(Proyecto::class, 'proyecto_id');
    }
}
