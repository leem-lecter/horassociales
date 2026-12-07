<?php

namespace Itca\HorasSociales\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Itca\HorasSociales\Http\Requests\FinalizacionRequest;
use Itca\HorasSociales\Models\Estudiante;
use Itca\HorasSociales\Models\Finalizacion;
use Itca\HorasSociales\Models\Proyecto;
use Itca\HorasSociales\Models\Registro;
use Itca\HorasSociales\Support\Fechas;

/**
 * Hoja de finalización (FBSSE-003).
 * Flujo: borrador -> enviado -> (aprobado | rechazado). Enviada o aprobada no se edita,
 * y el registro diario del proyecto queda cerrado (R13). Solo el profesor la devuelve (M6).
 */
class FinalizacionController extends Controller
{
    public const MENSAJE_SIN_REGISTROS = 'Todavía no tienes horas registradas en este proyecto, así que no hay nada que finalizar.';

    public function editar(Request $request)
    {
        $estudiante = $this->estudiante($request);
        if (! $estudiante) {
            return view('horas-sociales::sin-perfil', ['esProfesor' => Gate::allows('sse-revisar')]);
        }

        $proyecto = $estudiante->proyectos()->latest('id')->first();
        $finalizacion = $proyecto?->finalizacion;
        $puede = (bool) $proyecto?->permiteRegistrarHoras();
        $ultimo = $proyecto?->ultimoDiaRegistrado();

        return view('horas-sociales::finalizacion', [
            'estudiante' => $estudiante,
            'proyecto' => $proyecto,
            'finalizacion' => $finalizacion,
            'puede' => $puede,
            'editable' => $puede && (! $finalizacion || $finalizacion->editable()),
            'ultimo' => $ultimo,
            // Horas de este proyecto que el profesor aún no revisa: solo un aviso, no impide enviar.
            'pendientes' => (int) $proyecto?->registros()->where('estado', Registro::ENVIADO)->sum('horas'),
            // La fecha llega rellena con el último día registrado (R8).
            'fechaFin' => $finalizacion?->fecha_finalizacion?->format('Y-m-d') ?? $ultimo,
            'meses' => (int) config('horas-sociales.plazo_entrega_meses'),
        ]);
    }

    public function guardar(FinalizacionRequest $request)
    {
        $guardada = DB::transaction(fn () => $this->guardarEnTransaccion($request));

        if (! $guardada) {
            return redirect()->route('sse.finalizacion')->with('sse_error',
                'Ya enviaste tu hoja de finalización y no se puede cambiar. Si hay que corregirla, el coordinador debe devolvértela.');
        }

        return redirect()->route('sse.finalizacion')->with('sse_aviso', $request->enviando()
            ? 'Hoja de finalización enviada al coordinador. Tu registro diario de este proyecto quedó cerrado.'
            : 'Borrador guardado.');
    }

    /** false si la hoja ya no se puede cambiar. Corre dentro de la transacción de guardar(). */
    private function guardarEnTransaccion(FinalizacionRequest $request): bool
    {
        $estudiante = $request->estudiante();
        $proyecto = $request->proyecto();

        // El mismo bloqueo que usan el registro diario y el proyecto.
        $estudiante->bloquear();

        // R1 otra vez, ya con el bloqueo: el proyecto pudo reabrirse en este instante.
        if (! $proyecto->refresh()->permiteRegistrarHoras()) {
            throw ValidationException::withMessages(['proyecto' => FinalizacionRequest::MENSAJE_R1]);
        }

        $finalizacion = $proyecto->finalizacion()->first()
            ?? (new Finalizacion)->forceFill(['proyecto_id' => $proyecto->id, 'estado' => Finalizacion::BORRADOR]);

        // Enviada o aprobada no se cambia, aunque la pantalla deshabilite los campos.
        if ($finalizacion->exists && ! $finalizacion->editable()) {
            return false;
        }

        $this->escribir($request, $estudiante, $proyecto, $finalizacion);

        return true;
    }

    /** Guarda la hoja y los datos del estudiante; al enviar, revisa R8 y la manda a revisión. */
    private function escribir(FinalizacionRequest $request, Estudiante $estudiante, Proyecto $proyecto, Finalizacion $finalizacion): void
    {
        $enviar = $request->enviando();
        if ($enviar) {
            self::revisarR8($proyecto, $request->validated('fecha_finalizacion'));
        }

        $estudiante->update($request->datosEstudiante());

        $finalizacion->fill($request->datosFinalizacion());
        if ($enviar) {
            $finalizacion->forceFill([
                'estado' => Finalizacion::ENVIADO,
                'enviado_at' => now(),
                'comentario_coordinador' => null,
                'resuelto_at' => null,
                'resuelto_por' => null,
            ]);
        }
        $finalizacion->save();
    }

    /** R8: la fecha de finalización es la del último registro que cuenta (no rechazado). */
    private static function revisarR8(Proyecto $proyecto, ?string $fecha): void
    {
        $ultimo = $proyecto->ultimoDiaRegistrado();

        if (! $ultimo) {
            throw ValidationException::withMessages(['fecha_finalizacion' => self::MENSAJE_SIN_REGISTROS]);
        }
        if ($fecha !== $ultimo) {
            throw ValidationException::withMessages(['fecha_finalizacion' => self::mensajeR8($ultimo)]);
        }
    }

    /** Mensaje de R8, también lo usa la pantalla para el aviso inmediato. */
    public static function mensajeR8(string $ultimo): string
    {
        return 'La fecha de finalización debe coincidir con tu último día registrado ('.Fechas::larga($ultimo).').';
    }

    private function estudiante(Request $request): ?Estudiante
    {
        return Gate::allows('sse-revisar') ? null : Estudiante::delUsuario($request->user());
    }
}
