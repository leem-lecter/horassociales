<?php

/* Asueto o vacaciones en que no se hacen horas sociales */

namespace Itca\HorasSociales\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class PeriodoNoHabil extends Model
{
    public const AUTOMATICO = 'automatico';
    public const MANUAL = 'manual';

    protected $table = 'sse_periodos_no_habiles';

    protected $fillable = ['nombre', 'fecha_inicio', 'fecha_fin', 'origen'];

    protected function casts(): array
    {
        return [
            'fecha_inicio' => 'date',
            'fecha_fin' => 'date',
        ];
    }

    public function scopeQueCubren(Builder $query, $fecha): Builder
    {
        $dia = $fecha instanceof \DateTimeInterface ? $fecha->format('Y-m-d') : (string) $fecha;

        return $query->whereDate('fecha_inicio', '<=', $dia)->whereDate('fecha_fin', '>=', $dia);
    }

    public static function para($fecha): ?self
    {
        return static::queCubren($fecha)
            ->get()
            ->sortBy(fn (self $p) => $p->fecha_inicio->diffInDays($p->fecha_fin))
            ->first();
    }

    public static function paraPantalla(): array
    {
        return static::orderBy('fecha_inicio')->get()
            ->map(fn (self $p) => [$p->nombre, $p->fecha_inicio->format('Y-m-d'), $p->fecha_fin->format('Y-m-d')])
            ->all();
    }
}
