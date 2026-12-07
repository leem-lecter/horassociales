<?php

/* Proyecto de trabajo del estudiante en una institución con su estado de revisión */

namespace Itca\HorasSociales\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Proyecto extends Model
{
    public const BORRADOR = 'borrador';
    public const ENVIADO = 'enviado';
    public const APROBADO = 'aprobado';
    public const RECHAZADO = 'rechazado';

    protected $table = 'sse_proyectos';

    protected $fillable = [
        'institucion', 'institucion_telefono', 'actividades_principales', 'supervisor_nombre',
        'supervisor_correo', 'supervisor_telefono', 'tiempo_estimado', 'fecha_inicio', 'lugar_ejecucion',
        'declaracion_aceptada',
    ];

    protected function casts(): array
    {
        return [
            'fecha_inicio' => 'date',
            'declaracion_aceptada' => 'boolean',
            'enviado_at' => 'datetime',
            'resuelto_at' => 'datetime',
        ];
    }

    public function estudiante(): BelongsTo
    {
        return $this->belongsTo(Estudiante::class, 'estudiante_id');
    }

    public function objetivos(): HasMany
    {
        return $this->hasMany(ProyectoObjetivo::class, 'proyecto_id')->orderBy('id');
    }

    public function horarios(): HasMany
    {
        return $this->hasMany(ProyectoHorario::class, 'proyecto_id');
    }

    public function registros(): HasMany
    {
        return $this->hasMany(Registro::class, 'proyecto_id');
    }

    public function finalizacion(): HasOne
    {
        return $this->hasOne(Finalizacion::class, 'proyecto_id');
    }

    public function permiteRegistrarHoras(): bool
    {
        return $this->estado === self::APROBADO;
    }

    public function registroCerrado(): bool
    {
        return $this->finalizacion()
            ->whereIn('estado', [Finalizacion::ENVIADO, Finalizacion::APROBADO])
            ->exists();
    }

    public function ultimoDiaRegistrado(): ?string
    {
        $fecha = $this->registros()->vigentes()->max('fecha');

        return $fecha ? substr((string) $fecha, 0, 10) : null;
    }

    public function editable(): bool
    {
        return in_array($this->estado, [self::BORRADOR, self::RECHAZADO], true);
    }
}
