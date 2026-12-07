<?php

/*
 Pantalla del registro diario de la hoja FBSSE 002
 El estudiante anota cada día de servicio social y queda en revisión hasta que el
 coordinador lo aprueba o no
 Puede borrar los registros que no estén aprobados mientras no envíe la hoja de finalización
*/

namespace Itca\HorasSociales\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Itca\HorasSociales\Actions\BorrarRegistro;
use Itca\HorasSociales\Actions\GuardarRegistro;
use Itca\HorasSociales\Http\Requests\RegistroRequest;
use Itca\HorasSociales\Models\Estudiante;
use Itca\HorasSociales\Models\Evidencia;
use Itca\HorasSociales\Models\PeriodoNoHabil;
use Itca\HorasSociales\Models\Registro;
use Itca\HorasSociales\Support\Fechas;
use Itca\HorasSociales\Support\ProyectoElegido;
use Itca\HorasSociales\Support\Resumen;

class RegistroController extends Controller
{
    public function index(Request $request)
    {
        $estudiante = $this->estudiante($request);
        if (! $estudiante) {
            return view('horas-sociales::sin-perfil', ['esProfesor' => Gate::allows('sse-revisar')]);
        }

        $pestana = $request->query('pestana') === Registro::AMBIENTAL ? Registro::AMBIENTAL : Registro::GENERAL;
        $proyecto = ProyectoElegido::de($estudiante, $request->query('proyecto'), preferirAprobado: true);

        /* La hoja en papel es por proyecto y por eso la tabla solo muestra los registros del proyecto elegido */
        $registros = $proyecto
            ? $proyecto->registros()->with('evidencias')->where('tipo', $pestana)->orderBy('fecha')->orderBy('id')->get()
            : collect();

        $hoy = Fechas::hoy();
        $anioActual = (int) substr($hoy, 0, 4);
        $anioInicio = $proyecto?->fecha_inicio?->year ?? $anioActual;
        $cerrado = (bool) $proyecto?->registroCerrado();

        return view('horas-sociales::registro', [
            'estudiante' => $estudiante,
            'proyecto' => $proyecto,
            'proyectos' => $estudiante->proyectos()->latest('id')->get(['id', 'institucion', 'estado']),
            'activo' => ! $cerrado && (bool) $proyecto?->permiteRegistrarHoras(),
            'cerrado' => $cerrado,
            'pestana' => $pestana,
            'registros' => $registros,
            'totalHoras' => $registros->where('estado', '!=', Registro::RECHAZADO)->sum('horas'),
            'resumen' => Resumen::de($estudiante),
            'hoy' => $hoy,
            'inicio' => $proyecto?->fecha_inicio?->format('Y-m-d'),
            'periodos' => PeriodoNoHabil::paraPantalla(),
            /* Ver días no hábiles muestra desde el año de inicio del proyecto hasta este año con un máximo de dos */
            'anios' => range(max($anioInicio, $anioActual - 1), $anioActual),
            /* El ServiceProvider regresa aquí con error fotos cuando el envío pesa más de lo que acepta PHP */
            'envioMuyPesado' => $request->query('error') === 'fotos',
        ]);
    }

    public function guardar(RegistroRequest $request, GuardarRegistro $guardarRegistro)
    {
        $datos = $request->safe()->only(['fecha', 'actividad', 'horas', 'tipo']);
        $fotos = $datos['tipo'] === Registro::AMBIENTAL ? $request->file('fotos', []) : [];
        $proyecto = $request->proyecto();

        $guardarRegistro($request->estudiante(), $proyecto, $datos, $fotos);

        $aviso = match (count($fotos)) {
            0 => 'Registro enviado a revisión.',
            1 => 'Registro enviado a revisión con 1 foto.',
            default => 'Registro enviado a revisión con '.count($fotos).' fotos.',
        };

        return redirect()->route('sse.registro', ['proyecto' => $proyecto->id, 'pestana' => $datos['tipo']])
            ->with('sse_aviso', $aviso);
    }

    /* R11 borra un registro propio que no esté aprobado junto con sus fotos */
    public function borrar(Request $request, Registro $registro, BorrarRegistro $borrarRegistro)
    {
        $estudiante = $this->estudiante($request);
        abort_unless($estudiante && (int) $registro->proyecto->estudiante_id === (int) $estudiante->id, 404);

        $borrarRegistro($estudiante, $registro);

        return redirect()->route('sse.registro', ['proyecto' => $registro->proyecto_id, 'pestana' => $registro->tipo])
            ->with('sse_aviso', 'Registro del '.Fechas::larga($registro->fecha).' eliminado.');
    }

    /* Muestra una foto de evidencia que solo ven el estudiante dueño y el profesor */
    public function foto(Request $request, Registro $registro, Evidencia $evidencia)
    {
        abort_unless((int) $evidencia->registro_id === (int) $registro->id, 404);

        if (! Gate::allows('sse-revisar')) {
            $estudiante = $this->estudiante($request);
            abort_unless($estudiante && (int) $registro->proyecto->estudiante_id === (int) $estudiante->id, 404);
        }

        $disco = Storage::disk(config('horas-sociales.disco_evidencias'));
        abort_unless($disco->exists($evidencia->ruta), 404);

        return $disco->response($evidencia->ruta, $evidencia->nombre_original, [
            'Cache-Control' => 'private, max-age=3600',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    private function estudiante(Request $request): ?Estudiante
    {
        return Gate::allows('sse-revisar') ? null : Estudiante::delUsuario($request->user());
    }
}
