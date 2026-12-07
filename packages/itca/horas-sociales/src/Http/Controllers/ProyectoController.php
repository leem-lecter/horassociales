<?php

namespace Itca\HorasSociales\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Itca\HorasSociales\Http\Requests\ProyectoRequest;
use Itca\HorasSociales\Models\Estudiante;
use Itca\HorasSociales\Models\PeriodoNoHabil;
use Itca\HorasSociales\Models\Proyecto;
use Itca\HorasSociales\Models\Registro;

/**
 * Proyecto de trabajo (FBSSE-001).
 * Flujo: borrador -> enviado -> (aprobado | rechazado). R10: enviado o aprobado
 * no se edita; "Editar y volver a enviar" lo regresa a borrador.
 */
class ProyectoController extends Controller
{
    public const MENSAJE_HOJA_ENVIADA = 'Tu hoja de finalización está enviada o aprobada: el proyecto ya no se puede editar. '
        .'Solo se abre otra vez si el coordinador te devuelve la hoja.';

    public function editar(Request $request)
    {
        $estudiante = $this->estudiante($request);
        if (! $estudiante) {
            return view('horas-sociales::sin-perfil', ['esProfesor' => Gate::allows('sse-revisar')]);
        }

        $proyecto = $this->proyectoActual($estudiante)?->load(['objetivos', 'horarios']);

        // Horario como [dia][turno] => "8:00 a 12:00"
        $horario = [];
        foreach ($proyecto?->horarios ?? [] as $h) {
            $horario[$h->dia][$h->turno] = ['inicio' => $h->inicio(), 'fin' => $h->fin()];
        }

        $hojaEnviada = (bool) $proyecto?->registroCerrado();

        return view('horas-sociales::proyecto', [
            'estudiante' => $estudiante,
            'proyecto' => $proyecto,
            'horario' => $horario,
            'editable' => ! $proyecto || ($proyecto->editable() && ! $hojaEnviada),
            // Con la hoja de finalización enviada o aprobada no se ofrece "Editar y volver a enviar".
            'hojaEnviada' => $hojaEnviada,
            // Para avisar al instante si la fecha de inicio cae en día no hábil (R5): [nombre, inicio, fin]
            'periodos' => PeriodoNoHabil::paraPantalla(),
            // Primer día con horas registradas: la fecha de inicio no puede quedar después
            'primeraHora' => $proyecto?->registros()->where('estado', '!=', Registro::RECHAZADO)->min('fecha'),
        ]);
    }

    public function guardar(ProyectoRequest $request)
    {
        $estudiante = $this->estudiante($request);
        abort_unless($estudiante, 403);

        $motivo = DB::transaction(function () use ($request, $estudiante) {
            // Se lee y se revisa ya con el bloqueo: nada cambia entre la revisión y el guardado.
            $estudiante->bloquear();
            $proyecto = $this->proyectoActual($estudiante)
                ?? (new Proyecto)->forceFill(['estudiante_id' => $estudiante->id, 'estado' => Proyecto::BORRADOR]);

            $motivo = $this->motivoParaNoGuardar($proyecto);
            if (! $motivo) {
                $this->escribir($request, $estudiante, $proyecto);
            }

            return $motivo;
        });

        if ($motivo) {
            return redirect()->route('sse.proyecto')->with('sse_error', $motivo);
        }

        return redirect()->route('sse.proyecto')->with('sse_aviso', $request->enviando()
            ? 'Proyecto enviado al coordinador. Te avisará si lo aprueba.'
            : 'Borrador guardado.');
    }

    /** Se revisa en el servidor aunque la pantalla deshabilite los campos. */
    private function motivoParaNoGuardar(Proyecto $proyecto): ?string
    {
        if (! $proyecto->exists) {
            return null;
        }
        if ($proyecto->registroCerrado()) {
            return self::MENSAJE_HOJA_ENVIADA;
        }

        // R10
        return $proyecto->editable() ? null
            : 'Este proyecto ya está enviado o aprobado y no se puede cambiar. Usa "Editar y volver a enviar" primero.';
    }

    /** Guarda las secciones del formulario; al enviar, el proyecto vuelve a revisión. */
    private function escribir(ProyectoRequest $request, Estudiante $estudiante, Proyecto $proyecto): void
    {
        $estudiante->update($request->datosEstudiante());

        $proyecto->fill($request->datosProyecto());
        if ($request->enviando()) {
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
        $proyecto->objetivos()->createMany($request->objetivos());

        $proyecto->horarios()->delete();
        $proyecto->horarios()->createMany($request->horarios());
    }

    /**
     * "Editar y volver a enviar": enviado o aprobado vuelve a borrador sin perder datos.
     * No se puede con la hoja de finalización enviada o aprobada (como R13).
     */
    public function reabrir(Request $request)
    {
        $estudiante = $this->estudiante($request);
        abort_unless($estudiante, 403);

        $proyecto = $this->proyectoActual($estudiante);
        abort_unless($proyecto, 404);

        if (! $this->volverABorrador($estudiante, $proyecto)) {
            return redirect()->route('sse.proyecto')->with('sse_error', self::MENSAJE_HOJA_ENVIADA);
        }

        return redirect()->route('sse.proyecto')->with('sse_aviso',
            'Ya puedes editar tu proyecto. Cuando termines, envíalo de nuevo: necesita una nueva aprobación.');
    }

    /** false si la hoja de finalización lo impide. */
    private function volverABorrador(Estudiante $estudiante, Proyecto $proyecto): bool
    {
        return DB::transaction(function () use ($estudiante, $proyecto) {
            // El mismo bloqueo que al enviar la hoja: no pueden pasar las dos cosas a la vez.
            $estudiante->bloquear();
            // El profesor bloquea la fila del proyecto al resolverlo: se bloquea y se lee de nuevo,
            // para no cambiar con un estado viejo (por ejemplo, borrar un rechazo recién puesto).
            $proyecto = Proyecto::whereKey($proyecto->id)->lockForUpdate()->firstOrFail();

            if ($proyecto->registroCerrado()) {
                return false;
            }

            if (in_array($proyecto->estado, [Proyecto::ENVIADO, Proyecto::APROBADO], true)) {
                $proyecto->forceFill(['estado' => Proyecto::BORRADOR])->save();
            }

            return true;
        });
    }

    private function estudiante(Request $request): ?Estudiante
    {
        return Gate::allows('sse-revisar') ? null : Estudiante::delUsuario($request->user());
    }

    /** Por ahora la pantalla trabaja con el proyecto más reciente del estudiante. */
    private function proyectoActual(Estudiante $estudiante): ?Proyecto
    {
        return $estudiante->proyectos()->latest('id')->first();
    }
}
