<?php

/*
 Guarda un día de servicio social con sus fotos de evidencia y lo deja en revisión
 Revisa las reglas R1 R13 y R2 con el estudiante bloqueado para que dos envíos
 seguidos o la hoja de finalización enviada en otra pestaña no pasen al mismo tiempo
 Si algo falla después de guardar fotos se borran para que no queden archivos sueltos
*/

namespace Itca\HorasSociales\Actions;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Itca\HorasSociales\Models\Estudiante;
use Itca\HorasSociales\Models\Proyecto;
use Itca\HorasSociales\Models\Registro;
use Itca\HorasSociales\Support\Fechas;
use RuntimeException;
use Throwable;

class GuardarRegistro
{
    public const SIN_PROYECTO_APROBADO = 'Aún no puedes registrar horas: primero el coordinador debe aprobar tu proyecto de trabajo.';

    public const HOJA_ENVIADA = 'Ya enviaste tu hoja de finalización: el registro de horas de este proyecto quedó cerrado.';

    /* Las fotos llegan solo cuando el registro es de medio ambiente */
    public function __invoke(Estudiante $estudiante, ?Proyecto $proyecto, array $datos, array $fotos): void
    {
        $disco = Storage::disk(config('horas-sociales.disco_evidencias'));
        $carpeta = null;

        try {
            DB::transaction(function () use ($estudiante, $proyecto, $datos, $fotos, $disco, &$carpeta) {
                $estudiante->bloquear();
                $this->revisarReglas($estudiante, $proyecto, $datos);

                $registro = $proyecto->registros()->make($datos);
                $registro->forceFill(['estado' => Registro::ENVIADO])->save();

                $carpeta = $registro->carpetaEvidencias();
                foreach ($fotos as $foto) {
                    $this->guardarFoto($registro, $foto, $carpeta);
                }
            });
        } catch (Throwable $error) {
            if ($carpeta) {
                $disco->deleteDirectory($carpeta);
            }
            throw $error;
        }
    }

    private function revisarReglas(Estudiante $estudiante, ?Proyecto $proyecto, array $datos): void
    {
        /* R1 sin proyecto aprobado no se registran horas */
        if (! $proyecto?->refresh()->permiteRegistrarHoras()) {
            throw ValidationException::withMessages(['proyecto' => self::SIN_PROYECTO_APROBADO]);
        }

        /* R13 con la hoja de finalización enviada o aprobada el registro queda cerrado */
        if ($proyecto->registroCerrado()) {
            throw ValidationException::withMessages(['proyecto' => self::HOJA_ENVIADA]);
        }

        /* R2 máximo de horas por día entre todos sus proyectos sin contar las no aprobadas */
        $maximo = (int) config('horas-sociales.max_horas_por_dia');
        $horasDelDia = (int) Registro::delEstudiante($estudiante->id)
            ->whereDate('fecha', $datos['fecha'])
            ->vigentes()
            ->sum('horas');

        if ($horasDelDia + (int) $datos['horas'] > $maximo) {
            throw ValidationException::withMessages(['horas' => $this->mensajeDiaLleno($datos['fecha'], $horasDelDia, $maximo)]);
        }
    }

    private function mensajeDiaLleno(string $fecha, int $horasDelDia, int $maximo): string
    {
        $dia = 'El '.Fechas::larga($fecha).' ya tiene '.$horasDelDia.' h registradas';

        return $horasDelDia >= $maximo
            ? $dia.': es el máximo de '.$maximo.' por día.'
            : $dia.'. Puedes agregar hasta '.($maximo - $horasDelDia).' h (máximo '.$maximo.' por día).';
    }

    /* R7 cada foto va al disco privado y si no se puede escribir se deshace todo el registro */
    private function guardarFoto(Registro $registro, UploadedFile $foto, string $carpeta): void
    {
        $ruta = $foto->store($carpeta, ['disk' => config('horas-sociales.disco_evidencias')]);
        if (! $ruta) {
            throw new RuntimeException("No se pudo guardar la foto en {$carpeta}.");
        }

        $registro->evidencias()->create([
            'ruta' => $ruta,
            'nombre_original' => mb_substr($foto->getClientOriginalName(), 0, 255),
        ]);
    }
}
