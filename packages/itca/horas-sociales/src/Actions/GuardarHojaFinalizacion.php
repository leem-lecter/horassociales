<?php

/*
 Guarda la hoja de finalización de un proyecto como borrador o la envía al coordinador
 Al enviarla la fecha de finalización la pone el servidor con el último día que tiene horas
 en el proyecto sin contar las no aprobadas y así siempre cumple la regla R8
 Usa el mismo bloqueo del estudiante que el registro diario para que nada cambie a la vez
*/

namespace Itca\HorasSociales\Actions;

use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Itca\HorasSociales\Http\Requests\FinalizacionRequest;
use Itca\HorasSociales\Models\Estudiante;
use Itca\HorasSociales\Models\Finalizacion;
use Itca\HorasSociales\Models\Proyecto;

class GuardarHojaFinalizacion
{
    public const SIN_REGISTROS = 'Todavía no tienes horas registradas en este proyecto, así que no hay nada que finalizar.';

    public const YA_ENVIADA = 'Ya enviaste tu hoja de finalización y no se puede cambiar. Si hay que corregirla, el coordinador debe devolvértela.';

    /* Devuelve el motivo por el que no se guardó o null si se guardó */
    public function __invoke(
        Estudiante $estudiante,
        Proyecto $proyecto,
        array $datosEstudiante,
        array $datosHoja,
        bool $enviar,
    ): ?string {
        return DB::transaction(function () use ($estudiante, $proyecto, $datosEstudiante, $datosHoja, $enviar) {
            $estudiante->bloquear();

            /* La regla R1 otra vez ya con el bloqueo porque el proyecto pudo cambiar en este instante */
            if (! $proyecto->refresh()->permiteRegistrarHoras()) {
                throw ValidationException::withMessages(['proyecto' => FinalizacionRequest::MENSAJE_R1]);
            }

            $hoja = $proyecto->finalizacion()->first()
                ?? (new Finalizacion)->forceFill(['proyecto_id' => $proyecto->id, 'estado' => Finalizacion::BORRADOR]);

            if ($hoja->exists && ! $hoja->editable()) {
                return self::YA_ENVIADA;
            }

            $hoja->fill($datosHoja);

            if ($enviar) {
                $ultimoDia = $proyecto->ultimoDiaRegistrado();
                if (! $ultimoDia) {
                    throw ValidationException::withMessages(['proyecto' => self::SIN_REGISTROS]);
                }

                $hoja->forceFill([
                    'estado' => Finalizacion::ENVIADO,
                    'fecha_finalizacion' => $ultimoDia,
                    'enviado_at' => now(),
                    'comentario_coordinador' => null,
                    'resuelto_at' => null,
                    'resuelto_por' => null,
                ]);
            }

            $estudiante->update($datosEstudiante);
            $hoja->save();

            return null;
        });
    }
}
