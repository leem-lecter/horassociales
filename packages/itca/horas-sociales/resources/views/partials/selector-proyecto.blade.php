@php
    /*
     Selector para elegir con cuál de sus proyectos trabaja el estudiante en esta pantalla
     Recibe la lista de proyectos el proyecto actual la ruta de la pantalla y si hace falta sus parámetros
     Con un solo proyecto no se muestra y con Nuevo proyecto agrega el enlace para empezar otro
    */
    $nombresEstado = ['borrador' => 'Borrador', 'enviado' => 'En revisión', 'aprobado' => 'Aprobado', 'rechazado' => 'No aprobado'];
    $conNuevo = $conNuevo ?? false;
    $parametros = $parametros ?? [];
@endphp

@if ($proyectos->count() > 1 || $conNuevo)
    <div class="fila selector-proyecto">
        @if ($proyectos->count() > 1)
            <form class="fila junta" method="GET" action="{{ route($ruta, $parametros) }}">
                <label for="c-elegir-proyecto">Proyecto</label>
                <select name="proyecto" id="c-elegir-proyecto">
                    @foreach ($proyectos as $opcion)
                        <option value="{{ $opcion->id }}" @selected($opcion->id === $proyecto?->id)>
                            {{ $opcion->institucion ?: 'Sin institución' }} · {{ $nombresEstado[$opcion->estado] }}
                        </option>
                    @endforeach
                </select>
                <button class="boton plano">Ver</button>
            </form>
        @endif
        @if ($conNuevo)
            <a class="boton suave" href="{{ route('sse.proyecto', ['nuevo' => 1]) }}">Nuevo proyecto</a>
        @endif
    </div>
@endif
