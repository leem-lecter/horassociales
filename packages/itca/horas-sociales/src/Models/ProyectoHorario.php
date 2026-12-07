<?php

/* Celda del horario semanal del proyecto con su día su turno y sus horas de inicio y fin */

namespace Itca\HorasSociales\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProyectoHorario extends Model
{
    public const DIAS = [1 => 'Lunes', 2 => 'Martes', 3 => 'Miércoles', 4 => 'Jueves', 5 => 'Viernes', 6 => 'Sábado', 7 => 'Domingo'];

    public const TURNOS = ['am' => 'AM', 'pm' => 'PM'];

    protected $table = 'sse_proyecto_horarios';

    protected $fillable = ['dia', 'turno', 'hora_inicio', 'hora_fin'];

    protected function casts(): array
    {
        return ['dia' => 'integer'];
    }

    public function proyecto(): BelongsTo
    {
        return $this->belongsTo(Proyecto::class, 'proyecto_id');
    }

    public function inicio(): string
    {
        return substr((string) $this->hora_inicio, 0, 5);
    }

    public function fin(): string
    {
        return substr((string) $this->hora_fin, 0, 5);
    }
}
