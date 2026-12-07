<?php

/*
 Borra un registro diario que no esté aprobado junto con sus fotos de evidencia
 Usa el mismo bloqueo del estudiante que la hoja de finalización para que borrar
 un registro y enviar la hoja nunca pasen al mismo tiempo y la fecha de la hoja no cambie
*/

namespace Itca\HorasSociales\Actions;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Itca\HorasSociales\Models\Estudiante;
use Itca\HorasSociales\Models\Registro;

class BorrarRegistro
{
    public const YA_APROBADO = 'Este registro ya fue aprobado y no se puede borrar.';

    public const HOJA_ENVIADA = 'Ya enviaste tu hoja de finalización: los registros de este proyecto ya no se pueden borrar.';

    public const YA_BORRADO = 'Este registro ya se había borrado.';

    /* Devuelve el motivo por el que no se borró o null si se borró */
    public function __invoke(Estudiante $estudiante, Registro $registro): ?string
    {
        $motivo = DB::transaction(function () use ($estudiante, $registro) {
            $estudiante->bloquear();

            /* Se lee otra vez ya con el bloqueo porque pudo cambiar en otra pestaña */
            $actual = Registro::whereKey($registro->id)->lockForUpdate()->first();

            if (! $actual) {
                return self::YA_BORRADO;
            }
            if (! $actual->borrable()) {
                return self::YA_APROBADO;
            }
            if ($actual->proyecto->registroCerrado()) {
                return self::HOJA_ENVIADA;
            }

            $actual->evidencias()->delete();
            $actual->delete();

            return null;
        });

        /* Las fotos se borran del disco solo cuando la base ya confirmó el borrado */
        if (! $motivo) {
            Storage::disk(config('horas-sociales.disco_evidencias'))->deleteDirectory($registro->carpetaEvidencias());
        }

        return $motivo;
    }
}
