<?php

/*
 Guarda un proyecto de trabajo como borrador o lo envía al coordinador
 Sin número de proyecto crea uno nuevo y solo se permite si ningún otro está en borrador
 o esperando revisión
 Solo se cambia un proyecto en borrador o no aprobado porque uno enviado o aprobado ya no se edita
*/

namespace Itca\HorasSociales\Actions;

use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Itca\HorasSociales\Models\Estudiante;
use Itca\HorasSociales\Models\Proyecto;
use Itca\HorasSociales\Support\ProyectoElegido;

class GuardarProyecto
{
    public const NO_EDITABLE = 'Este proyecto ya está enviado o aprobado y no se puede cambiar.';

    public const YA_HAY_UNO_ABIERTO = 'Ya tienes un proyecto en borrador o en revisión. Termínalo o espera la respuesta del coordinador antes de empezar otro.';

    public function __invoke(
        Estudiante $estudiante,
        ?int $proyectoId,
        array $datosEstudiante,
        array $datosProyecto,
        array $objetivos,
        array $horarios,
        bool $enviar,
    ): Proyecto {
        return DB::transaction(function () use ($estudiante, $proyectoId, $datosEstudiante, $datosProyecto, $objetivos, $horarios, $enviar) {
            $estudiante->bloquear();
            $proyecto = $this->proyectoParaGuardar($estudiante, $proyectoId);

            $estudiante->update($datosEstudiante);

            $proyecto->fill($datosProyecto);
            if ($enviar) {
                $proyecto->forceFill([
                    'estado' => Proyecto::ENVIADO,
                    'enviado_at' => now(),
                    'comentario_coordinador' => null,
                    'resuelto_at' => null,
                    'resuelto_por' => null,
                ]);
            }
            $proyecto->save();

            $proyecto->objetivos()->delete();
            $proyecto->objetivos()->createMany($objetivos);

            $proyecto->horarios()->delete();
            $proyecto->horarios()->createMany($horarios);

            return $proyecto;
        });
    }

    /* Se revisa ya con el bloqueo para que nada cambie entre la revisión y el guardado */
    private function proyectoParaGuardar(Estudiante $estudiante, ?int $proyectoId): Proyecto
    {
        if ($proyectoId) {
            $proyecto = $estudiante->proyectos()->whereKey($proyectoId)->lockForUpdate()->firstOrFail();
            if (! $proyecto->editable()) {
                throw ValidationException::withMessages(['proyecto' => self::NO_EDITABLE]);
            }

            return $proyecto;
        }

        if (! ProyectoElegido::puedeEmpezarOtro($estudiante)) {
            throw ValidationException::withMessages(['proyecto' => self::YA_HAY_UNO_ABIERTO]);
        }

        return (new Proyecto)->forceFill(['estudiante_id' => $estudiante->id, 'estado' => Proyecto::BORRADOR]);
    }
}
