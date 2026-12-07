<?php

namespace Itca\HorasSociales\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Gate;
use Itca\HorasSociales\Actions\GuardarHojaFinalizacion;
use Itca\HorasSociales\Http\Requests\FinalizacionRequest;
use Itca\HorasSociales\Models\Estudiante;
use Itca\HorasSociales\Models\Registro;
use Itca\HorasSociales\Support\ProyectoElegido;

/**
 * Hoja de finalización (FBSSE-003).
 * Flujo: borrador -> enviado -> (aprobado | rechazado). Enviada o aprobada no se edita,
 * y el registro diario del proyecto queda cerrado (R13). Solo el profesor la devuelve (M6).
 */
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
        $ultimo = $proyecto?->ultimoDiaRegistrado();

        return view('horas-sociales::finalizacion', [
            'estudiante' => $estudiante,
            'proyecto' => $proyecto,
            'proyectos' => $estudiante->proyectos()->latest('id')->get(['id', 'institucion', 'estado']),
            'finalizacion' => $finalizacion,
            'puede' => $puede,
            'editable' => $puede && (! $finalizacion || $finalizacion->editable()),
            'ultimo' => $ultimo,
            // Horas de este proyecto que el profesor aún no revisa: solo un aviso, no impide enviar.
            'pendientes' => (int) $proyecto?->registros()->where('estado', Registro::ENVIADO)->sum('horas'),
            /* La fecha la pone el servidor al enviar y antes se muestra el último día con horas */
            'fechaFin' => $finalizacion?->fecha_finalizacion?->format('Y-m-d') ?? $ultimo,
            'meses' => (int) config('horas-sociales.plazo_entrega_meses'),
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

        return redirect()->route('sse.finalizacion', ['proyecto' => $request->proyecto()->id])->with('sse_aviso', $request->enviando()
            ? 'Hoja de finalización enviada al coordinador. Tu registro diario de este proyecto quedó cerrado.'
            : 'Borrador guardado.');
    }

    private function estudiante(Request $request): ?Estudiante
    {
        return Gate::allows('sse-revisar') ? null : Estudiante::delUsuario($request->user());
    }
}
