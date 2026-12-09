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
use Itca\HorasSociales\Models\Estudiante;
use Itca\HorasSociales\Models\Finalizacion;
use Itca\HorasSociales\Models\Proyecto;

class GuardarHojaFinalizacion
{
    public const SIN_PROYECTO_APROBADO = 'Todavía no puedes llenar la hoja de finalización: primero el coordinador debe aprobar tu proyecto de trabajo.';

    public const SIN_REGISTROS = 'Todavía no tienes horas registradas en este proyecto, así que no hay nada que finalizar.';

    public const YA_ENVIADA = 'Ya enviaste tu hoja de finalización y no se puede cambiar. Si hay que corregirla, el coordinador debe devolvértela.';

    public function __invoke(
        Estudiante $estudiante,
        ?Proyecto $proyecto,
        array $datosEstudiante,
        array $datosHoja,
        bool $enviar,
    ): void {
        DB::transaction(function () use ($estudiante, $proyecto, $datosEstudiante, $datosHoja, $enviar) {
            $estudiante->bloquear();

            /* R1 solo se finaliza un proyecto aprobado y se revisa con el bloqueo porque pudo cambiar */
            if (! $proyecto?->refresh()->permiteRegistrarHoras()) {
                throw ValidationException::withMessages(['proyecto' => self::SIN_PROYECTO_APROBADO]);
            }

            $hoja = $proyecto->finalizacion()->first()
                ?? (new Finalizacion)->forceFill(['proyecto_id' => $proyecto->id, 'estado' => Finalizacion::BORRADOR]);

            if ($hoja->exists && ! $hoja->editable()) {
                throw ValidationException::withMessages(['proyecto' => self::YA_ENVIADA]);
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
        });
    }
}
