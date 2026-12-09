@extends(config('horas-sociales.layout') ?: 'horas-sociales::layouts.modulo')

@section('titulo', 'Proyecto de trabajo')

@section('sse-contenido')
    @php
        /*
         Proyecto de trabajo del formulario FBSSE 001
         Solo se edita en borrador o no aprobado y todo llega calculado desde el controlador
        */
        $e = $estudiante;
        $p = $proyecto;
        $o = $opcionesCampo;
    @endphp

    <div>
        <div class="cabecera"><h1>Proyecto de trabajo</h1>
            <span class="pastilla {{ $claseEstado }}">{{ $textoEstado }}</span></div>
        <p class="bajada">Es lo primero que se llena. El coordinador debe aprobarlo antes de que empieces tu servicio social.</p>
    </div>

    @include('horas-sociales::partials.selector-proyecto', ['ruta' => 'sse.proyecto', 'conNuevo' => $puedeEmpezarOtro])

    @if (session('sse_aviso'))
        <p class="nota ok" role="status">{{ session('sse_aviso') }}</p>
    @endif
    @if (session('sse_error'))
        <p class="nota mal" role="alert">{{ session('sse_error') }}</p>
    @endif
    @if ($errors->has('proyecto'))
        <p class="nota mal" role="alert">{{ $errors->first('proyecto') }}</p>
    @elseif ($errors->any())
        <p class="nota mal" role="alert"><b>Revisa los campos marcados en rojo.</b> {{ $errors->count() === 1 ? 'Hay 1 dato' : 'Hay '.$errors->count().' datos' }} por corregir.</p>
    @endif

    @if ($estado === 'enviado')
        <p class="nota aviso">Enviaste este proyecto. El coordinador lo está revisando.</p>
    @elseif ($estado === 'aprobado')
        <p class="nota ok">El coordinador aprobó este proyecto. Ya puedes registrar horas.</p>
    @elseif ($estado === 'rechazado')
        <p class="nota mal"><b>No aprobado.</b> {{ $p->comentario_coordinador ?: 'Corrige y vuelve a enviar.' }}</p>
    @endif

    @if ($editable)
        <form class="pila" method="POST" action="{{ route('sse.proyecto.guardar') }}">
        @csrf
        @if ($p)
            <input type="hidden" name="proyecto_id" value="{{ $p->id }}">
        @endif
    @else
        <div class="pila">
    @endif

    <section class="hoja"><header><h2>1. Datos generales</h2></header>
        <div class="rejilla">
            @include('horas-sociales::partials.campo', ['name' => 'nombre', 'label' => 'Nombre completo del estudiante', 'valor' => $e->nombre, 'cls' => 'ancho'] + $o)
            @include('horas-sociales::partials.campo', ['name' => 'carnet', 'label' => 'N.º de carnet', 'valor' => $e->carnet, 'dis' => true])
            @include('horas-sociales::partials.campo', ['name' => 'anio_academico', 'label' => 'Año académico', 'valor' => $e->anio_academico, 'numerico' => 4, 'ayuda' => 'Por ejemplo: 2026'] + $o)
            @include('horas-sociales::partials.campo', ['name' => 'escuela', 'label' => 'Escuela', 'valor' => $e->escuela] + $o)
            @include('horas-sociales::partials.campo', ['name' => 'sede', 'label' => 'Sede de ITCA', 'valor' => $e->sede, 'opciones' => $sedes] + $o)
            @include('horas-sociales::partials.campo', ['name' => 'carrera', 'label' => 'Carrera', 'valor' => $e->carrera, 'cls' => 'ancho'] + $o)
            @include('horas-sociales::partials.campo', ['name' => 'tipo_carrera', 'label' => 'Tipo de carrera', 'valor' => $e->tipo_carrera, 'opciones' => $tiposCarrera, 'ayuda' => 'Define cuántas horas de servicio social te pide tu carrera.'] + $o)
            @include('horas-sociales::partials.campo', ['name' => 'anio_estudios', 'label' => 'Año de estudios', 'valor' => $e->anio_estudios, 'opciones' => $aniosEstudio] + $o)
            @include('horas-sociales::partials.campo', ['name' => 'jornada', 'label' => 'Jornada', 'valor' => $e->jornada, 'opciones' => $jornadas] + $o)
            @include('horas-sociales::partials.campo', ['name' => 'modalidad', 'label' => 'Modalidad', 'valor' => $e->modalidad, 'opciones' => $modalidades] + $o)
            @include('horas-sociales::partials.campo', ['name' => 'correo', 'label' => 'Correo electrónico', 'valor' => $e->correo, 'tipo' => 'email'] + $o)
            @include('horas-sociales::partials.campo', ['name' => 'telefono', 'label' => 'Teléfono de contacto', 'valor' => $e->telefono, 'numerico' => 8, 'ayuda' => '8 dígitos, sin guion'] + $o)
            @include('horas-sociales::partials.campo', ['name' => 'emergencia_nombre', 'label' => 'En caso de emergencia contactar a', 'valor' => $e->emergencia_nombre] + $o)
            @include('horas-sociales::partials.campo', ['name' => 'emergencia_telefono', 'label' => 'Teléfono de emergencia', 'valor' => $e->emergencia_telefono, 'numerico' => 8, 'ayuda' => '8 dígitos, sin guion'] + $o)
            @include('horas-sociales::partials.campo', ['name' => 'coordinador', 'label' => 'Coordinador de Servicio Social Estudiantil', 'valor' => $e->coordinador, 'cls' => 'ancho'] + $o)
        </div>
    </section>

    <section class="hoja"><header><h2>2. Institución donde harás tu servicio social</h2></header>
        <div class="rejilla">
            @include('horas-sociales::partials.campo', ['name' => 'institucion', 'label' => 'Nombre de la institución', 'valor' => $p?->institucion] + $o)
            @include('horas-sociales::partials.campo', ['name' => 'institucion_telefono', 'label' => 'Teléfono', 'valor' => $p?->institucion_telefono, 'numerico' => 8, 'ayuda' => '8 dígitos, sin guion'] + $o)
            @include('horas-sociales::partials.campo', ['name' => 'actividades_principales', 'label' => 'Principales actividades a realizar', 'valor' => $p?->actividades_principales, 'tipo' => 'area', 'cls' => 'ancho'] + $o)
            @include('horas-sociales::partials.campo', ['name' => 'supervisor_nombre', 'label' => 'Persona responsable de supervisarte', 'valor' => $p?->supervisor_nombre, 'cls' => 'ancho'] + $o)
            @include('horas-sociales::partials.campo', ['name' => 'supervisor_correo', 'label' => 'Correo de la persona responsable', 'valor' => $p?->supervisor_correo, 'tipo' => 'email'] + $o)
            @include('horas-sociales::partials.campo', ['name' => 'supervisor_telefono', 'label' => 'Teléfono de contacto', 'valor' => $p?->supervisor_telefono, 'numerico' => 8, 'ayuda' => '8 dígitos, sin guion'] + $o)
            @include('horas-sociales::partials.campo', ['name' => 'tiempo_estimado', 'label' => 'Tiempo estimado de las actividades', 'valor' => $p?->tiempo_estimado, 'ayuda' => 'Por ejemplo: 5 meses'] + $o)
            <div class="pila junta">
                @include('horas-sociales::partials.campo', ['name' => 'fecha_inicio', 'label' => 'Fecha de inicio del servicio social', 'valor' => $p?->fecha_inicio, 'tipo' => 'date', 'ayuda' => 'No puede ser asueto ni vacaciones.'] + $o)
                @if ($editable)
                    @include('horas-sociales::partials.dias-no-habiles', ['periodos' => $periodos, 'anios' => $aniosNoHabiles])
                @endif
            </div>
        </div>
    </section>

    <section class="hoja"><header><h2>3. Objetivos de las actividades</h2></header>
        @error('objetivos')<p class="nota mal sep-abajo">{{ $message }}</p>@enderror
        <div class="desliza">
            <table>
                <thead><tr><th>N.º</th><th>Actividad principal</th><th>Objetivo</th><th>Duración (horas)</th></tr></thead>
                <tbody id="filas-objetivos">
                @foreach ($objetivos as $i => $fila)
                    <tr>
                        <td class="num">{{ $i + 1 }}</td>
                        @foreach (['actividad' => [200, 'Actividad'], 'objetivo' => [200, 'Objetivo'], 'duracion_horas' => [90, 'Duración en horas']] as $col => [$ancho, $nombreCol])
                            <td>
                                @if ($col === 'duracion_horas')
                                    <input name="objetivos[{{ $i }}][{{ $col }}]" aria-label="{{ $nombreCol }} {{ $i + 1 }}"
                                           value="{{ $fila[$col] ?? '' }}" style="min-width:{{ $ancho }}px"
                                           type="text" inputmode="numeric" pattern="[0-9]*" maxlength="4" data-solo-numeros placeholder="Ej.: 160"
                                           @disabled(! $editable) @class(['con-error' => $errors->has("objetivos.$i.$col")])>
                                @else
                                    <input name="objetivos[{{ $i }}][{{ $col }}]" aria-label="{{ $nombreCol }} {{ $i + 1 }}"
                                           value="{{ $fila[$col] ?? '' }}" style="min-width:{{ $ancho }}px"
                                           @disabled(! $editable) @class(['con-error' => $errors->has("objetivos.$i.$col")])>
                                @endif
                                @error("objetivos.$i.$col")<small class="error">{{ $message }}</small>@enderror
                            </td>
                        @endforeach
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
        @if ($editable)
            <div class="fila sep-arriba">
                <button type="button" class="boton plano chico" id="mas-objetivo">Agregar otra actividad</button>
                <span class="gris">Las filas vacías no se guardan.</span>
            </div>
        @endif
    </section>

    <section class="hoja"><header><h2>4. Horario</h2></header>
        <p class="gris sep-abajo">Elige la hora de inicio y la de fin de cada turno en que asistirás. No puede coincidir con tus clases ni pasar de 8 horas por día. Deja vacío lo que no uses.</p>
        @if (collect($errors->keys())->contains(fn ($k) => str_starts_with($k, 'horario.')))
            <p class="nota mal sep-abajo">Revisa las celdas marcadas en rojo: cada una necesita hora de inicio y de fin, y el fin debe ser mayor que el inicio.</p>
        @endif
        <div class="desliza">
            <table class="horario">
                <thead><tr><th>Hora / Día</th>@foreach (\Itca\HorasSociales\Models\ProyectoHorario::DIAS as $nombreDia)<th>{{ $nombreDia }}</th>@endforeach</tr></thead>
                <tbody>
                @foreach (\Itca\HorasSociales\Models\ProyectoHorario::TURNOS as $turno => $nombreTurno)
                    <tr><th>{{ $nombreTurno }}</th>
                        @foreach (\Itca\HorasSociales\Models\ProyectoHorario::DIAS as $dia => $nombreDia)
                            <td>
                                <input type="time" name="horario[{{ $dia }}][{{ $turno }}][inicio]" aria-label="{{ $nombreDia }} {{ $nombreTurno }} inicio"
                                       value="{{ old("horario.$dia.$turno.inicio", $horario[$dia][$turno]['inicio'] ?? '') }}"
                                       @disabled(! $editable) @class(['con-error' => $errors->has("horario.$dia.$turno.inicio")])>
                                <input type="time" name="horario[{{ $dia }}][{{ $turno }}][fin]" aria-label="{{ $nombreDia }} {{ $nombreTurno }} fin"
                                       value="{{ old("horario.$dia.$turno.fin", $horario[$dia][$turno]['fin'] ?? '') }}"
                                       @disabled(! $editable) @class(['con-error' => $errors->has("horario.$dia.$turno.fin")])>
                            </td>
                        @endforeach
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
        <div class="rejilla sep-arriba-grande">
            @include('horas-sociales::partials.campo', ['name' => 'lugar_ejecucion', 'label' => 'Lugar donde se ejecutará el proyecto', 'valor' => $p?->lugar_ejecucion, 'cls' => 'ancho'] + $o)
            <div class="ancho">
                <label class="fila casilla">
                    <input type="hidden" name="declaracion_aceptada" value="0" @disabled(! $editable)>
                    <input type="checkbox" name="declaracion_aceptada" value="1" id="c-declaracion_aceptada"
                           @checked(old('declaracion_aceptada', $p?->declaracion_aceptada)) @disabled(! $editable) required>
                    <span>Doy fe de que he leído las reglas y recomendaciones de la charla informativa de Servicio Social Estudiantil, y me comprometo a realizar las actividades de este proyecto y a reportar cualquier anomalía a mi coordinador.</span>
                </label>
                @error('declaracion_aceptada')<small class="error">{{ $message }}</small>@enderror
            </div>
        </div>
    </section>

    <section class="hoja"><header><h2>5. Resolución del coordinador</h2>
            <span class="pastilla {{ $claseEstado }}">{{ $textoEstado }}</span></header>
        <p class="gris">La marca el coordinador desde su aplicación. La firma y el sello se siguen poniendo a mano en la hoja impresa.</p>
        @if ($p?->comentario_coordinador && $estado !== 'rechazado')
            <p class="sep-arriba"><b>Comentario:</b> {{ $p->comentario_coordinador }}</p>
        @endif
        <div class="fila sep-arriba">
            @if ($editable)
                @php /* formnovalidate deja guardar el borrador a medias */ @endphp
                <button type="submit" name="accion" value="borrador" class="boton suave" formnovalidate>Guardar borrador</button>
                <button type="submit" name="accion" value="enviar" class="boton">Enviar al coordinador</button>
            @endif
        </div>
    </section>

    @if ($editable)
        </form>
    @else
        </div>
    @endif

    @if ($editable)
        @include('horas-sociales::partials.aviso-fecha')
        <script>
            /* Avisa al momento si la fecha de inicio cae en asueto o vacaciones con el mismo mensaje del servidor */
            sseAvisoFecha({
                campo: document.getElementById('c-fecha_inicio'),
                periodos: @json($periodos),
                ayuda: 'No puede ser asueto ni vacaciones.',
            });

            /* En los campos de solo números se borra al instante cualquier letra o símbolo */
            document.addEventListener('input', function (ev) {
                if (ev.target.matches('[data-solo-numeros]')) {
                    ev.target.value = ev.target.value.replace(/\D/g, '');
                }
            });

            /* Agregar otra actividad copia una fila vacía con el siguiente número */
            document.getElementById('mas-objetivo').addEventListener('click', function () {
                var cuerpo = document.getElementById('filas-objetivos');
                var i = cuerpo.rows.length;
                if (i >= 10) { this.disabled = true; return; }
                var fila = cuerpo.rows[0].cloneNode(true);
                fila.cells[0].textContent = i + 1;
                fila.querySelectorAll('small').forEach(function (s) { s.remove(); });
                fila.querySelectorAll('input').forEach(function (inp) {
                    inp.value = '';
                    inp.classList.remove('con-error');
                    inp.name = inp.name.replace(/objetivos\[\d+\]/, 'objetivos[' + i + ']');
                    inp.setAttribute('aria-label', inp.getAttribute('aria-label').replace(/\d+$/, i + 1));
                });
                cuerpo.appendChild(fila);
                fila.querySelector('input').focus();
            });
        </script>
    @endif
@endsection

@section(config('horas-sociales.seccion', 'content'))
    @include('horas-sociales::partials.estilos')
    @include('horas-sociales::partials.marco', ['actual' => 'sse.proyecto'])
@endsection
