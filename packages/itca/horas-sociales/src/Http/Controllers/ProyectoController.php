<?php

namespace Itca\HorasSociales\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Gate;
use Itca\HorasSociales\Actions\GuardarProyecto;
use Itca\HorasSociales\Http\Requests\ProyectoRequest;
use Itca\HorasSociales\Models\Estudiante;
use Itca\HorasSociales\Models\PeriodoNoHabil;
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

        // Horario como [dia][turno] => "8:00 a 12:00"
        $horario = [];
        foreach ($proyecto?->horarios ?? [] as $h) {
            $horario[$h->dia][$h->turno] = ['inicio' => $h->inicio(), 'fin' => $h->fin()];
        }

        return view('horas-sociales::proyecto', [
            'estudiante' => $estudiante,
            'proyecto' => $proyecto,
            'proyectos' => $estudiante->proyectos()->latest('id')->get(['id', 'institucion', 'estado']),
            'puedeEmpezarOtro' => $puedeEmpezarOtro && ! $nuevo,
            'horario' => $horario,
            'editable' => ! $proyecto || $proyecto->editable(),
            // Para avisar al instante si la fecha de inicio cae en día no hábil (R5): [nombre, inicio, fin]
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
