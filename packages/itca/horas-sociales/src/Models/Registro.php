<?php

/* Un día de servicio social registrado en un proyecto */

namespace Itca\HorasSociales\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOneThrough;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class Registro extends Model
{
    public const GENERAL = 'general';
    public const AMBIENTAL = 'ambiental';

    public const ENVIADO = 'enviado';
    public const APROBADO = 'aprobado';
    public const RECHAZADO = 'rechazado';

    protected $table = 'sse_registros';

    protected $fillable = ['fecha', 'actividad', 'horas', 'tipo'];

    protected function casts(): array
    {
        return [
            'fecha' => 'date',
            'horas' => 'integer',
            'resuelto_at' => 'datetime',
        ];
    }

    public function proyecto(): BelongsTo
    {
        return $this->belongsTo(Proyecto::class, 'proyecto_id');
    }

    public function estudiante(): HasOneThrough
    {
        return $this->hasOneThrough(Estudiante::class, Proyecto::class, 'id', 'id', 'proyecto_id', 'estudiante_id');
    }

    public function evidencias(): HasMany
    {
        return $this->hasMany(Evidencia::class, 'registro_id')->orderBy('id');
    }

    public function scopeDelEstudiante(Builder $query, int $estudianteId): Builder
    {
        return $query->whereIn('proyecto_id', Proyecto::where('estudiante_id', $estudianteId)->select('id'));
    }

    public function scopeVigentes(Builder $query): Builder
    {
        return $query->where('estado', '!=', self::RECHAZADO);
    }

    public function borrable(): bool
    {
        return $this->estado !== self::APROBADO;
    }

    public function carpetaEvidencias(): string
    {
        return "sse-evidencias/{$this->proyecto_id}/{$this->id}";
    }

    public function borrarConFotos(): void
    {
        DB::transaction(function () {
            $this->evidencias()->delete();
            $this->delete();
        });

        Storage::disk(config('horas-sociales.disco_evidencias'))->deleteDirectory($this->carpetaEvidencias());
    }
}
