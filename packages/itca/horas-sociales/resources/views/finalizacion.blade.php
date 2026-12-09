@extends(config('horas-sociales.layout') ?: 'horas-sociales::layouts.modulo')

@section('titulo', 'Hoja de finalización')

@section('sse-contenido')
    @php
        /*
         Pantalla de la hoja de finalización de un proyecto
         Se guarda como borrador o se envía al coordinador y la fecha de finalización la pone el servidor
        */
    @endphp

    <div>
        <div class="cabecera"><h1>Hoja de finalización</h1>
            <span class="pastilla {{ $claseEstado }}">{{ $textoEstado }}</span></div>
        <p class="bajada">Se llena cuando terminas tu servicio social en la institución. Las fechas deben ser las mismas que aparecen en tu proyecto y en tu registro diario.</p>
    </div>

    @include('horas-sociales::partials.selector-proyecto', ['ruta' => 'sse.finalizacion'])

    @if (session('sse_aviso'))
        <p class="nota ok" role="status">{{ session('sse_aviso') }}</p>
    @endif
    @if (session('sse_error'))
        <p class="nota mal" role="alert">{{ session('sse_error') }}</p>
    @endif

    @if (! $puede)
        <p class="nota aviso"><b>Todavía no puedes llenar esta hoja.</b> Primero el coordinador debe aprobar tu <a href="{{ route('sse.proyecto', ['proyecto' => $proyecto?->id]) }}">proyecto de trabajo</a>.</p>
    @elseif ($errors->has('proyecto'))
        <p class="nota mal" role="alert">{{ $errors->first('proyecto') }}</p>
    @endif
    @if ($errors->any() && ! $errors->has('proyecto'))
        <p class="nota mal" role="alert"><b>Revisa los campos marcados en rojo.</b> {{ $errors->count() === 1 ? 'Hay 1 dato' : 'Hay '.$errors->count().' datos' }} por corregir.</p>
    @endif

    @if ($estado === 'enviado')
        <p class="nota aviso">Enviaste esta hoja. El coordinador la está revisando. Tu registro diario de este proyecto quedó cerrado: ya no se agregan ni se borran horas.</p>
    @elseif ($estado === 'aprobado')
        <p class="nota ok">El coordinador aprobó tu hoja de finalización.</p>
    @elseif ($estado === 'rechazado')
        <p class="nota mal"><b>El coordinador te devolvió la hoja.</b> {{ $finalizacion->comentario_coordinador ?: 'Corrige y vuelve a enviarla.' }} Tu registro diario se abrió otra vez por si necesitas corregir horas.</p>
    @endif

    @if ($puede && $editable && $pendientes)
        <p class="nota aviso">Tienes <b>{{ $pendientes }} {{ $pendientes === 1 ? 'hora' : 'horas' }} en revisión</b> en este proyecto. Conviene esperar a que el coordinador las revise antes de finalizar: al enviar la hoja ya no podrás borrar registros.</p>
    @endif

    @if ($puede && $limiteLargo)
        <p class="nota">
            {{ $textoTermino }}
            {{ $fechaFinLarga }}, tienes hasta el
            <b>{{ $limiteLargo }}</b> para entregar la documentación al coordinador.
            Después de {{ $meses }} meses el servicio social se anula.
        </p>
    @endif

    @if ($editable)
        <form class="pila" method="POST" action="{{ route('sse.finalizacion.guardar') }}">
        @csrf
        <input type="hidden" name="proyecto_id" value="{{ $proyecto?->id }}">
    @else
        <div class="pila">
    @endif

    <section class="hoja"><header><h2>Datos del estudiante</h2></header>
        <div class="rejilla">
            @include('horas-sociales::partials.campo', ['name' => 'x_nombre', 'label' => 'Nombre completo', 'valor' => $estudiante->nombre, 'dis' => true, 'cls' => 'ancho'])
            @include('horas-sociales::partials.campo', ['name' => 'x_escuela', 'label' => 'Escuela de ITCA-FEPADE', 'valor' => $estudiante->escuela, 'dis' => true])
            @include('horas-sociales::partials.campo', ['name' => 'sede', 'label' => 'Sede donde estudia', 'valor' => $estudiante->sede, 'opciones' => $sedes] + $opcionesCampo)
            @include('horas-sociales::partials.campo', ['name' => 'x_carrera', 'label' => 'Carrera que estudia', 'valor' => $estudiante->carrera, 'dis' => true, 'cls' => 'ancho'])
            @include('horas-sociales::partials.campo', ['name' => 'x_carnet', 'label' => 'Carné N.º', 'valor' => $estudiante->carnet, 'dis' => true])
            @include('horas-sociales::partials.campo', ['name' => 'jornada', 'label' => 'Jornada', 'valor' => $estudiante->jornada, 'opciones' => $jornadas] + $opcionesCampo)
            @include('horas-sociales::partials.campo', ['name' => 'modalidad', 'label' => 'Modalidad de estudio', 'valor' => $estudiante->modalidad, 'opciones' => $modalidades] + $opcionesCampo)
            @include('horas-sociales::partials.campo', ['name' => 'anio_estudios', 'label' => 'Año de estudios', 'valor' => $estudiante->anio_estudios, 'opciones' => $aniosEstudio] + $opcionesCampo)
            @include('horas-sociales::partials.campo', ['name' => 'telefono', 'label' => 'Teléfono', 'valor' => $estudiante->telefono, 'numerico' => 8, 'ayuda' => '8 dígitos, sin guion'] + $opcionesCampo)
            @include('horas-sociales::partials.campo', ['name' => 'correo', 'label' => 'Correo electrónico', 'valor' => $estudiante->correo, 'tipo' => 'email'] + $opcionesCampo)
        </div>
        <p class="gris sep-arriba">Nombre, escuela, carrera y carné vienen de tu proyecto de trabajo y no se cambian aquí.</p>
    </section>

    <section class="hoja"><header><h2>Datos de la institución</h2></header>
        <div class="rejilla">
            @include('horas-sociales::partials.campo', ['name' => 'x_institucion', 'label' => 'Nombre completo de la institución', 'valor' => $proyecto?->institucion, 'dis' => true, 'cls' => 'ancho'])
            @include('horas-sociales::partials.campo', ['name' => 'institucion_direccion', 'label' => 'Dirección', 'valor' => $finalizacion?->institucion_direccion, 'cls' => 'ancho'] + $opcionesCampo)
            @include('horas-sociales::partials.campo', ['name' => 'institucion_telefono', 'label' => 'Teléfono', 'valor' => $finalizacion?->institucion_telefono ?? $proyecto?->institucion_telefono, 'numerico' => 8, 'ayuda' => '8 dígitos, sin guion'] + $opcionesCampo)
            @include('horas-sociales::partials.campo', ['name' => 'institucion_correo', 'label' => 'Correo electrónico institucional', 'valor' => $finalizacion?->institucion_correo ?? $proyecto?->supervisor_correo, 'tipo' => 'email'] + $opcionesCampo)
            @include('horas-sociales::partials.campo', ['name' => 'x_inicio', 'label' => 'Fecha de inicio', 'valor' => $proyecto?->fecha_inicio, 'tipo' => 'date', 'dis' => true, 'ayuda' => 'Viene de tu proyecto de trabajo.'])
            @include('horas-sociales::partials.campo', ['name' => 'x_fecha_finalizacion', 'label' => 'Fecha de finalización', 'valor' => $fechaFin, 'tipo' => 'date', 'dis' => true, 'ayuda' => $ayudaFecha])
            @include('horas-sociales::partials.campo', ['name' => 'observaciones', 'label' => 'Observaciones (opcional)', 'valor' => $finalizacion?->observaciones, 'tipo' => 'area', 'cls' => 'ancho', 'dis' => ! $editable])
        </div>

        <div class="fila sep-arriba-grande">
            @if ($editable)
                @php /* el borrador se puede guardar a medias y por eso lleva formnovalidate */ @endphp
                <button type="submit" name="accion" value="borrador" class="boton suave" formnovalidate>Guardar borrador</button>
                <button type="submit" name="accion" value="enviar" class="boton">Enviar hoja de finalización</button>
                <span class="gris">Al enviarla se cierra tu registro diario de este proyecto.</span>
                @if ($pendientes)
                    <span class="pastilla aviso">{{ $pendientes }} h en revisión</span>
                @endif
            @elseif ($puede)
                <span class="gris">Enviada al coordinador. La firma y el sello van en la hoja impresa.</span>
            @endif
        </div>
    </section>

    @if ($editable)
        </form>
    @else
        </div>
    @endif

    @if ($editable)
        <script>
            /* En los teléfonos se borra al instante cualquier letra o símbolo */
            document.addEventListener('input', function (ev) {
                if (ev.target.matches('[data-solo-numeros]')) {
                    ev.target.value = ev.target.value.replace(/\D/g, '');
                }
            });
        </script>
    @endif
@endsection

@section(config('horas-sociales.seccion', 'content'))
    @include('horas-sociales::partials.estilos')
    @include('horas-sociales::partials.marco', ['actual' => 'sse.finalizacion'])
@endsection
