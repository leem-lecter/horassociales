<?php

/* Estudiante que hace su servicio social y se enlaza con el usuario de la aplicación por su carnet */

namespace Itca\HorasSociales\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Estudiante extends Model
{
    public const TECNICO = 'tecnico';
    public const INGENIERIA = 'ingenieria';

    public const SEDES = ['Santa Tecla', 'Zacatecoluca', 'San Miguel', 'Santa Ana', 'La Unión'];
    public const JORNADAS = ['Diurna', 'Nocturna'];
    public const MODALIDADES = ['Presencial', 'Semipresencial', 'Virtual'];
    public const ANIOS_ESTUDIO = ['Primero', 'Segundo', 'Tercero', 'Otro'];

    protected $table = 'sse_estudiantes';

    protected $fillable = [
        'carnet', 'nombre', 'correo', 'telefono', 'escuela', 'sede', 'carrera', 'tipo_carrera',
        'anio_academico', 'anio_estudios', 'jornada', 'modalidad', 'emergencia_nombre',
        'emergencia_telefono', 'coordinador',
    ];

    protected function casts(): array
    {
        return ['anio_academico' => 'integer'];
    }

    public static function delUsuario($usuario): ?self
    {
        $carnet = $usuario->{config('horas-sociales.campo_carnet')} ?? null;
        if (! $carnet) {
            return null;
        }

        return static::firstOrCreate(
            ['carnet' => (string) $carnet],
            [
                'nombre' => $usuario->name ?? (string) $carnet,
                'correo' => $usuario->email ?? null,
            ],
        );
    }

    public function bloquear(): void
    {
        static::whereKey($this->id)->lockForUpdate()->first();
    }

    public function proyectos(): HasMany
    {
        return $this->hasMany(Proyecto::class, 'estudiante_id');
    }

    public function registros(): Builder
    {
        return Registro::delEstudiante($this->id);
    }

    public function meta(): ?int
    {
        return config("horas-sociales.metas.{$this->tipo_carrera}");
    }
}
