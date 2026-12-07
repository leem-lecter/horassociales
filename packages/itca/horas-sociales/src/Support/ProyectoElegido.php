<?php

/*
 Elige con cuál de sus proyectos trabaja el estudiante en cada pantalla
 Un estudiante puede tener varios proyectos y cada pantalla recibe el número del proyecto
 en el campo proyecto de la dirección o del formulario
 Si no llega ninguno se usa el más reciente y si se pide uno que no es suyo responde 404
*/

namespace Itca\HorasSociales\Support;

use Itca\HorasSociales\Models\Estudiante;
use Itca\HorasSociales\Models\Proyecto;

class ProyectoElegido
{
    /*
     Con preferirAprobado se usa por defecto el aprobado más reciente porque en el registro
     diario y en la hoja de finalización solo sirven los proyectos aprobados
    */
    public static function de(Estudiante $estudiante, mixed $id, bool $preferirAprobado = false): ?Proyecto
    {
        if (filled($id)) {
            return $estudiante->proyectos()->whereKey((int) $id)->firstOrFail();
        }

        $recientes = $estudiante->proyectos()->latest('id');

        if ($preferirAprobado) {
            $aprobado = (clone $recientes)->where('estado', Proyecto::APROBADO)->first();
            if ($aprobado) {
                return $aprobado;
            }
        }

        return $recientes->first();
    }

    /* Se puede empezar otro proyecto si ninguno está en borrador o esperando revisión */
    public static function puedeEmpezarOtro(Estudiante $estudiante): bool
    {
        return ! $estudiante->proyectos()
            ->whereIn('estado', [Proyecto::BORRADOR, Proyecto::ENVIADO])
            ->exists();
    }
}
