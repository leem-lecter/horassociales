<?php

/* Hoja de finalización de un proyecto con su estado de revisión y su fecha límite de entrega */

namespace Itca\HorasSociales\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

class Finalizacion extends Model
{
    public const BORRADOR = 'borrador';
    public const ENVIADO = 'enviado';
    public const APROBADO = 'aprobado';
    public const RECHAZADO = 'rechazado';

    protected $table = 'sse_finalizaciones';

    protected $fillable = [
        'institucion_direccion', 'institucion_telefono', 'institucion_correo', 'fecha_finalizacion', 'observaciones',
    ];

    protected function casts(): array
    {
        return [
            'fecha_finalizacion' => 'date',
            'enviado_at' => 'datetime',
            'resuelto_at' => 'datetime',
        ];
    }

    public function proyecto(): BelongsTo
    {
        return $this->belongsTo(Proyecto::class, 'proyecto_id');
    }

    public function editable(): bool
    {
        return in_array($this->estado, [self::BORRADOR, self::RECHAZADO], true);
    }

    public function fechaLimiteEntrega()
    {
        return $this->fecha_finalizacion ? self::limitePara($this->fecha_finalizacion) : null;
    }

    public static function limitePara($fecha): Carbon
    {
        return Carbon::parse($fecha)->startOfDay()->addMonthsNoOverflow((int) config('horas-sociales.plazo_entrega_meses'));
    }
}
