<?php

namespace Itca\HorasSociales\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Itca\HorasSociales\Support\VistaProfesor;

/**
 * Pantallas del estudiante (Mi avance, Proyecto, Registro, Finalización).
 * El profesor no tiene perfil de estudiante: si la vista del profesor está encendida, va a Revisión.
 */
class SoloEstudiante
{
    public function handle(Request $request, Closure $next)
    {
        if (Gate::allows('sse-revisar') && VistaProfesor::encendida()) {
            return redirect()->route('sse.revision');
        }

        return $next($request);
    }
}
