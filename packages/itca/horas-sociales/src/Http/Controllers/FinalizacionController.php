<?php

/*
 Pantalla de la hoja de finalización FBSSE 003
 El flujo es borrador enviado y luego aprobado o devuelto
 Enviada o aprobada ya no se edita y el registro diario del proyecto queda cerrado
 Solo el profesor la devuelve
*/

namespace Itca\HorasSociales\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Gate;
use Itca\HorasSociales\Actions\GuardarHojaFinalizacion;
use Itca\HorasSociales\Http\Requests\FinalizacionRequest;
use Itca\HorasSociales\Models\Estudiante;
use Itca\HorasSociales\Models\Finalizacion;
use Itca\HorasSociales\Models\Registro;
use Itca\HorasSociales\Support\Fechas;
use Itca\HorasSociales\Support\ProyectoElegido;

class FinalizacionController extends Controller
{
    public function editar(Request $request)
    {
        $estudiante = $this->estudiante($request);
        if (! $estudiante) {
            return view('horas-sociales::sin-perfil', ['esProfesor' => Gate::allows('sse-revisar')]);
        }

        $proyecto = ProyectoElegido::de($estudiante, $request->query('proyecto'), preferirAprobado: true);
        $finalizacion = $proyecto?->finalizacion;
        $puede = (bool) $proyecto?->permiteRegistrarHoras();
        $editable = $puede && (! $finalizacion || $finalizacion->editable());
        $ultimoDia = $proyecto?->ultimoDiaRegistrado();
        $estado = $finalizacion->estado ?? Finalizacion::BORRADOR;

        /* La fecha la pone el servidor al enviar y antes se muestra el último día con horas */
        $fechaFin = $finalizacion?->fecha_finalizacion?->format('Y-m-d') ?? $ultimoDia;
        $limite = $fechaFin ? Finalizacion::limitePara($fechaFin)->format('Y-m-d') : null;

        $estados = [
            Finalizacion::BORRADOR => ['', 'Borrador'],
            Finalizacion::ENVIADO => ['aviso', 'Enviada, en revisión'],
            Finalizacion::APROBADO => ['ok', 'Aprobada'],
            Finalizacion::RECHAZADO => ['mal', 'Devuelta'],
        ];

        return view('horas-sociales::finalizacion', [
            'estudiante' => $estudiante,
            'proyecto' => $proyecto,
            'proyectos' => $estudiante->proyectos()->latest('id')->get(['id', 'institucion', 'estado']),
            'finalizacion' => $finalizacion,
            'puede' => $puede,
            'editable' => $editable,
            'estado' => $estado,
            'claseEstado' => $estados[$estado][0],
            'textoEstado' => $estados[$estado][1],
            /* Horas de este proyecto que el profesor aún no revisa y solo son un aviso */
            'pendientes' => (int) $proyecto?->registros()->where('estado', Registro::ENVIADO)->sum('horas'),
            'fechaFin' => $fechaFin,
            'fechaFinLarga' => $fechaFin ? Fechas::larga($fechaFin) : null,
            'limiteLargo' => $limite ? Fechas::larga($limite) : null,
            'textoTermino' => in_array($estado, [Finalizacion::BORRADOR, Finalizacion::RECHAZADO], true) ? 'Si terminas el' : 'Terminaste el',
            'ayudaFecha' => match (true) {
                (bool) $finalizacion?->fecha_finalizacion => 'Se fijó al enviar la hoja.',
                (bool) $ultimoDia => 'Es tu último día con horas en este proyecto. Se fija al enviar la hoja.',
                default => 'Todavía no tienes horas registradas.',
            },
            'meses' => (int) config('horas-sociales.plazo_entrega_meses'),
            'opcionesCampo' => ['dis' => ! $editable, 'req' => true],
            'sedes' => array_combine(Estudiante::SEDES, Estudiante::SEDES),
            'jornadas' => array_combine(Estudiante::JORNADAS, Estudiante::JORNADAS),
            'modalidades' => array_combine(Estudiante::MODALIDADES, Estudiante::MODALIDADES),
            'aniosEstudio' => array_combine(Estudiante::ANIOS_ESTUDIO, Estudiante::ANIOS_ESTUDIO),
        ]);
    }

    public function guardar(FinalizacionRequest $request, GuardarHojaFinalizacion $guardarHoja)
    {
        $guardarHoja(
            $request->estudiante(),
            $request->proyecto(),
            $request->datosEstudiante(),
            $request->datosFinalizacion(),
            $request->enviando(),
        );

        return redirect()->route('sse.finalizacion', ['proyecto' => $request->proyecto()?->id])->with('sse_aviso', $request->enviando()
            ? 'Hoja de finalización enviada al coordinador. Tu registro diario de este proyecto quedó cerrado.'
            : 'Borrador guardado.');
    }

    private function estudiante(Request $request): ?Estudiante
    {
        return Gate::allows('sse-revisar') ? null : Estudiante::delUsuario($request->user());
    }
}
