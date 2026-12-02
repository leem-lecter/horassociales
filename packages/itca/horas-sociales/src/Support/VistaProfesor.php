<?php

namespace Itca\HorasSociales\Support;

use Illuminate\Support\Facades\Route;

/**
 * Vista del profesor del módulo (SSE_VISTA_PROFESOR).
 * Pregunta por la ruta y no por el config: así responde lo que de verdad quedó registrado,
 * también con las rutas en caché.
 */
class VistaProfesor
{
    public static function encendida(): bool
    {
        return Route::has('sse.revision');
    }
}
