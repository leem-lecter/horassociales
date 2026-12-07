@extends(config('horas-sociales.layout') ?: 'horas-sociales::layouts.modulo')

@section('titulo', 'Hoja de finalización')

@section('sse-contenido')
    @php
        $estados = [
            'borrador' => ['', 'Borrador'], 'enviado' => ['aviso', 'Enviada, en revisión'],
            'aprobado' => ['ok', 'Aprobada'], 'rechazado' => ['mal', 'Devuelta'],
        ];
        $estado = $finalizacion->estado ?? 'borrador';
        $e = $estudiante;
        $p = $proyecto;
        $f = $finalizacion;
        $o = ['dis' => ! $editable, 'req' => true];
        $lista = fn (array $valores) => array_combine($valores, $valores);
        $Est = \Itca\HorasSociales\Models\Estudiante::class;
        $largo = fn ($fecha) => \Itca\HorasSociales\Support\Fechas::larga($fecha);
        /* La fecha de finalización no se escribe porque la pone el servidor al enviar la hoja */
        $limite = $fechaFin ? \Itca\HorasSociales\Models\Finalizacion::limitePara($fechaFin)->format('Y-m-d') : null;
        $ayudaFecha = match (true) {
            (bool) $f?->fecha_finalizacion => 'Se fijó al enviar la hoja.',
            (bool) $ultimo => 'Es tu último día con horas en este proyecto. Se fija al enviar la hoja.',
            default => 'Todavía no tienes horas registradas.',
        };
    @endphp

    <div>
        <div class="cabecera"><h1>Hoja de finalización</h1>
            <span class="pastilla {{ $estados[$estado][0] }}">{{ $estados[$estado][1] }}</span></div>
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
        <p class="nota mal"><b>El coordinador te devolvió la hoja.</b> {{ $f->comentario_coordinador ?: 'Corrige y vuelve a enviarla.' }} Tu registro diario se abrió otra vez por si necesitas corregir horas.</p>
    @endif

    @if ($puede && $editable && $pendientes)
        <p class="nota aviso">Tienes <b>{{ $pendientes }} {{ $pendientes === 1 ? 'hora' : 'horas' }} en revisión</b> en este proyecto. Conviene esperar a que el coordinador las revise antes de finalizar: al enviar la hoja ya no podrás borrar registros.</p>
    @endif

    @if ($puede && $limite)
        <p class="nota">
            {{ $estado === 'borrador' || $estado === 'rechazado' ? 'Si terminas el' : 'Terminaste el' }}
            {{ $largo($fechaFin) }}, tienes hasta el
            <b>{{ $largo($limite) }}</b> para entregar la documentación al coordinador.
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
            @include('horas-sociales::partials.campo', ['name' => 'x_nombre', 'label' => 'Nombre completo', 'valor' => $e->nombre, 'dis' => true, 'cls' => 'ancho'])
            @include('horas-sociales::partials.campo', ['name' => 'x_escuela', 'label' => 'Escuela de ITCA-FEPADE', 'valor' => $e->escuela, 'dis' => true])
            @include('horas-sociales::partials.campo', ['name' => 'sede', 'label' => 'Sede donde estudia', 'valor' => $e->sede, 'opciones' => $lista($Est::SEDES)] + $o)
            @include('horas-sociales::partials.campo', ['name' => 'x_carrera', 'label' => 'Carrera que estudia', 'valor' => $e->carrera, 'dis' => true, 'cls' => 'ancho'])
            @include('horas-sociales::partials.campo', ['name' => 'x_carnet', 'label' => 'Carné N.º', 'valor' => $e->carnet, 'dis' => true])
            @include('horas-sociales::partials.campo', ['name' => 'jornada', 'label' => 'Jornada', 'valor' => $e->jornada, 'opciones' => $lista($Est::JORNADAS)] + $o)
            @include('horas-sociales::partials.campo', ['name' => 'modalidad', 'label' => 'Modalidad de estudio', 'valor' => $e->modalidad, 'opciones' => $lista($Est::MODALIDADES)] + $o)
            @include('horas-sociales::partials.campo', ['name' => 'anio_estudios', 'label' => 'Año de estudios', 'valor' => $e->anio_estudios, 'opciones' => $lista($Est::ANIOS_ESTUDIO)] + $o)
            @include('horas-sociales::partials.campo', ['name' => 'telefono', 'label' => 'Teléfono', 'valor' => $e->telefono, 'numerico' => 8, 'ayuda' => '8 dígitos, sin guion'] + $o)
            @include('horas-sociales::partials.campo', ['name' => 'correo', 'label' => 'Correo electrónico', 'valor' => $e->correo, 'tipo' => 'email'] + $o)
        </div>
        <p class="gris sep-arriba">Nombre, escuela, carrera y carné vienen de tu proyecto de trabajo y no se cambian aquí.</p>
    </section>

    <section class="hoja"><header><h2>Datos de la institución</h2></header>
        <div class="rejilla">
            @include('horas-sociales::partials.campo', ['name' => 'x_institucion', 'label' => 'Nombre completo de la institución', 'valor' => $p?->institucion, 'dis' => true, 'cls' => 'ancho'])
            @include('horas-sociales::partials.campo', ['name' => 'institucion_direccion', 'label' => 'Dirección', 'valor' => $f?->institucion_direccion, 'cls' => 'ancho'] + $o)
            @include('horas-sociales::partials.campo', ['name' => 'institucion_telefono', 'label' => 'Teléfono', 'valor' => $f?->institucion_telefono ?? $p?->institucion_telefono, 'numerico' => 8, 'ayuda' => '8 dígitos, sin guion'] + $o)
            @include('horas-sociales::partials.campo', ['name' => 'institucion_correo', 'label' => 'Correo electrónico institucional', 'valor' => $f?->institucion_correo ?? $p?->supervisor_correo, 'tipo' => 'email'] + $o)
            @include('horas-sociales::partials.campo', ['name' => 'x_inicio', 'label' => 'Fecha de inicio', 'valor' => $p?->fecha_inicio, 'tipo' => 'date', 'dis' => true, 'ayuda' => 'Viene de tu proyecto de trabajo.'])
            @include('horas-sociales::partials.campo', ['name' => 'x_fecha_finalizacion', 'label' => 'Fecha de finalización', 'valor' => $fechaFin, 'tipo' => 'date', 'dis' => true, 'ayuda' => $ayudaFecha])
            @include('horas-sociales::partials.campo', ['name' => 'observaciones', 'label' => 'Observaciones (opcional)', 'valor' => $f?->observaciones, 'tipo' => 'area', 'cls' => 'ancho', 'dis' => ! $editable])
        </div>

        <div class="fila sep-arriba-grande">
            @if ($editable)
                {{-- formnovalidate: el borrador se puede guardar a medias --}}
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
            // Teléfonos: se borra al instante cualquier letra o símbolo.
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
