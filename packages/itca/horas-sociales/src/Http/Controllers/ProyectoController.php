<?php

namespace Itca\HorasSociales\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Gate;
use Itca\HorasSociales\Actions\GuardarProyecto;
use Itca\HorasSociales\Http\Requests\ProyectoRequest;
use Itca\HorasSociales\Models\Estudiante;
use Itca\HorasSociales\Models\PeriodoNoHabil;
use Itca\HorasSociales\Models\Proyecto;
use Itca\HorasSociales\Support\Fechas;
use Itca\HorasSociales\Support\ProyectoElegido;

/*
 Proyecto de trabajo del formulario FBSSE 001
 Pasa de borrador a enviado y luego a aprobado o no aprobado
 Enviado o aprobado ya no se edita y uno no aprobado se corrige y se envía otra vez
 Un estudiante puede tener varios proyectos
*/
class ProyectoController extends Controller
{
    public function editar(Request $request)
    {
        $estudiante = $this->estudiante($request);
        if (! $estudiante) {
            return view('horas-sociales::sin-perfil', ['esProfesor' => Gate::allows('sse-revisar')]);
        }

        $puedeEmpezarOtro = ProyectoElegido::puedeEmpezarOtro($estudiante);
        $nuevo = $request->boolean('nuevo') && $puedeEmpezarOtro;
        $proyecto = $nuevo ? null : ProyectoElegido::de($estudiante, $request->query('proyecto'));
        $proyecto?->load(['objetivos', 'horarios']);

        /* Horario ordenado por día y turno con su hora de inicio y de fin */
        $horario = [];
        foreach ($proyecto?->horarios ?? [] as $h) {
            $horario[$h->dia][$h->turno] = ['inicio' => $h->inicio(), 'fin' => $h->fin()];
        }

        $editable = ! $proyecto || $proyecto->editable();
        $estado = $proyecto->estado ?? Proyecto::BORRADOR;
        $estados = [
            Proyecto::BORRADOR => ['', 'Borrador'],
            Proyecto::ENVIADO => ['aviso', 'Enviado, en revisión'],
            Proyecto::APROBADO => ['ok', 'Aprobado'],
            Proyecto::RECHAZADO => ['mal', 'No aprobado'],
        ];

        /* Lo que se acaba de enviar si hubo error o lo guardado y al editar siempre hay al menos 2 filas */
        $objetivos = $request->old('objetivos', $proyecto ? $proyecto->objetivos->map->only(['actividad', 'objetivo', 'duracion_horas'])->all() : []);
        if ($editable) {
            $objetivos = array_pad($objetivos, 2, []);
        }
        $objetivos = $objetivos ?: [[]];

        $anioHoy = (int) substr(Fechas::hoy(), 0, 4);

        return view('horas-sociales::proyecto', [
            'estudiante' => $estudiante,
            'proyecto' => $proyecto,
            'proyectos' => $estudiante->proyectos()->latest('id')->get(['id', 'institucion', 'estado']),
            'puedeEmpezarOtro' => $puedeEmpezarOtro && ! $nuevo,
            'horario' => $horario,
            'editable' => $editable,
            'estado' => $estado,
            'claseEstado' => $estados[$estado][0],
            'textoEstado' => $estados[$estado][1],
            'opcionesCampo' => ['dis' => ! $editable, 'req' => true],
            'tiposCarrera' => [
                Estudiante::TECNICO => 'Técnico (2 años) · '.config('horas-sociales.metas.tecnico').' horas',
                Estudiante::INGENIERIA => 'Ingeniería o carrera de 5 años · '.config('horas-sociales.metas.ingenieria').' horas',
            ],
            'sedes' => array_combine(Estudiante::SEDES, Estudiante::SEDES),
            'aniosEstudio' => array_combine(Estudiante::ANIOS_ESTUDIO, Estudiante::ANIOS_ESTUDIO),
            'jornadas' => array_combine(Estudiante::JORNADAS, Estudiante::JORNADAS),
            'modalidades' => array_combine(Estudiante::MODALIDADES, Estudiante::MODALIDADES),
            'objetivos' => $objetivos,
            'aniosNoHabiles' => [$anioHoy, $anioHoy + 1],
            /* Para avisar al instante si la fecha de inicio cae en día no hábil con nombre inicio y fin */
            'periodos' => PeriodoNoHabil::paraPantalla(),
        ]);
    }

    public function guardar(ProyectoRequest $request, GuardarProyecto $guardarProyecto)
    {
        $estudiante = $this->estudiante($request);
        abort_unless($estudiante, 403);

        $proyecto = $guardarProyecto(
            $estudiante,
            (int) $request->validated('proyecto_id') ?: null,
            $request->datosEstudiante(),
            $request->datosProyecto(),
            $request->objetivos(),
            $request->horarios(),
            $request->enviando(),
        );

        return redirect()->route('sse.proyecto', ['proyecto' => $proyecto->id])->with('sse_aviso', $request->enviando()
            ? 'Proyecto enviado al coordinador. Te avisará si lo aprueba.'
            : 'Borrador guardado.');
    }

    private function estudiante(Request $request): ?Estudiante
    {
        return Gate::allows('sse-revisar') ? null : Estudiante::delUsuario($request->user());
    }
}
