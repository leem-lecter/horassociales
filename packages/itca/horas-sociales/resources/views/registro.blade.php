@extends(config('horas-sociales.layout') ?: 'horas-sociales::layouts.modulo')

@section('titulo', 'Registro diario')

@section('sse-contenido')
    @php
        /*
         Pantalla del registro diario
         A la izquierda el formulario para enviar un día de servicio social y a la derecha
         la tabla de registros del proyecto elegido separada en control general y medio ambiente
         El servidor revisa todas las reglas y el script de abajo solo adelanta los avisos
        */
        $estados = [
            'enviado' => ['aviso', 'En revisión'],
            'aprobado' => ['ok', 'Aprobado'],
            'rechazado' => ['mal', 'No aprobado'],
        ];
        $fechaCorta = fn ($fecha) => $fecha->locale('es')->isoFormat('D MMM YYYY');
        $esAmbiental = $pestana === 'ambiental';
        $tipoElegido = old('tipo', $pestana);
        $maxHorasDia = (int) config('horas-sociales.max_horas_por_dia');
        $maxFotos = (int) config('horas-sociales.max_fotos');
        $maxKbFoto = (int) config('horas-sociales.max_kb_foto');
        $maxMbFoto = round($maxKbFoto / 1024, 1);
        $errorFotos = $errors->first('fotos*');
        $ayudaFotos = "Obligatorias en medio ambiente. Hasta {$maxFotos} fotos de {$maxMbFoto} MB cada una.";
        $tipos = ['general' => 'Servicio social general', 'ambiental' => 'Cuido y conservación del medio ambiente'];
        $columnas = $esAmbiental ? 5 : 4;
    @endphp

    <div>
        <div class="cabecera"><h1>Registro diario</h1></div>
        <p class="bajada">Anota cada día que hagas servicio social. El coordinador revisa lo que envías y decide si las horas quedan aprobadas.</p>
    </div>

    @include('horas-sociales::partials.selector-proyecto', ['ruta' => 'sse.registro'])

    @if (session('sse_aviso'))
        <p class="nota ok" role="status">{{ session('sse_aviso') }}</p>
    @endif
    @if (session('sse_error'))
        <p class="nota mal" role="alert">{{ session('sse_error') }}</p>
    @endif
    @if ($envioMuyPesado)
        <p class="nota mal" role="alert"><b>Las fotos pesaban demasiado y el registro no se guardó.</b> Vuelve a intentarlo con menos fotos o con fotos más livianas.</p>
    @endif
    @if ($cerrado)
        <p class="nota aviso"><b>Tu registro de horas quedó cerrado.</b> Ya enviaste tu <a href="{{ route('sse.finalizacion', ['proyecto' => $proyecto?->id]) }}">hoja de finalización</a>: no se agregan ni se borran registros de este proyecto. Si el coordinador te la devuelve, se abre otra vez.</p>
    @elseif (! $activo)
        <p class="nota aviso"><b>Aún no puedes registrar horas.</b> Primero el coordinador debe aprobar tu <a href="{{ route('sse.proyecto', ['proyecto' => $proyecto?->id]) }}">proyecto de trabajo</a>.</p>
    @elseif ($errors->has('proyecto'))
        <p class="nota mal" role="alert">{{ $errors->first('proyecto') }}</p>
    @endif
    @if ($errors->any() && ! $errors->has('proyecto'))
        <p class="nota mal" role="alert"><b>Revisa los campos marcados en rojo.</b>
            @if (old('tipo') === 'ambiental') Vuelve a elegir las fotos: el navegador no las guarda después de un error. @endif
        </p>
    @endif

    <div class="dos">
        <form class="hoja pila media" id="form-registro" method="POST" action="{{ route('sse.registro.guardar') }}" enctype="multipart/form-data">
            @csrf
            <input type="hidden" name="proyecto_id" value="{{ $proyecto?->id }}">
            <header><h2>Nuevo registro</h2></header>

            <div class="pila junta">
                @include('horas-sociales::partials.campo', ['name' => 'fecha', 'label' => 'Fecha', 'valor' => $hoy, 'tipo' => 'date', 'ayuda' => 'No se aceptan asuetos ni vacaciones.', 'req' => true, 'dis' => ! $activo])
                @include('horas-sociales::partials.dias-no-habiles', ['periodos' => $periodos, 'anios' => $anios])
            </div>
            @include('horas-sociales::partials.campo', ['name' => 'tipo', 'label' => 'Tipo de actividad', 'valor' => $pestana, 'opciones' => $tipos, 'req' => true, 'dis' => ! $activo])
            @include('horas-sociales::partials.campo', ['name' => 'actividad', 'label' => 'Actividad desarrollada', 'tipo' => 'area', 'req' => true, 'dis' => ! $activo])
            @include('horas-sociales::partials.campo', ['name' => 'horas', 'label' => 'Total de horas del día', 'numerico' => 1, 'ayuda' => "Solo horas enteras. Máximo {$maxHorasDia} por día.", 'req' => true, 'dis' => ! $activo])

            <label class="campo" for="c-fotos" id="caja-fotos" @if ($tipoElegido !== 'ambiental') hidden @endif>
                <span>Fotos de evidencia</span>
                <input type="file" name="fotos[]" id="c-fotos" accept="image/*" multiple
                       @disabled(! $activo || $tipoElegido !== 'ambiental') @class(['con-error' => $errorFotos])>
                @if ($errorFotos)
                    <small class="error">{{ $errorFotos }}</small>
                @else
                    <small>{{ $ayudaFotos }}</small>
                @endif
            </label>

            <button class="boton" id="enviar-registro" @disabled(! $activo)>Enviar a revisión</button>
        </form>

        <section class="hoja">
            <header>
                <nav class="pestanas" aria-label="Hojas del registro">
                    <a href="{{ route('sse.registro', ['proyecto' => $proyecto?->id]) }}" @if (! $esAmbiental) aria-current="page" @endif>Control general</a>
                    <a href="{{ route('sse.registro', ['proyecto' => $proyecto?->id, 'pestana' => 'ambiental']) }}" @if ($esAmbiental) aria-current="page" @endif>Medio ambiente ({{ config('horas-sociales.porcentaje_ambiental') }} %)</a>
                </nav>
            </header>
            @if ($esAmbiental && $resumen->metaAmbiental)
                <p class="gris sep-abajo">Llevas {{ $resumen->ambientalAprobadas }} horas aprobadas de las {{ $resumen->metaAmbiental }} que pide tu carrera.</p>
            @endif

            <div class="desliza">
                <table>
                    <thead>
                        <tr>
                            <th>Fecha</th>
                            <th>Actividad desarrollada</th>
                            <th class="num">Horas</th>
                            @if ($esAmbiental)<th>Fotos</th>@endif
                            <th>Estado</th>
                        </tr>
                    </thead>
                    <tbody>
                    @forelse ($registros as $registro)
                        <tr>
                            <td class="sin-corte">{{ $fechaCorta($registro->fecha) }}</td>
                            <td>{{ $registro->actividad }}
                                @if ($registro->comentario_coordinador)
                                    <br><small class="comentario{{ $registro->estado === 'rechazado' ? ' mal' : '' }}">Coordinador: {{ $registro->comentario_coordinador }}</small>
                                @endif
                            </td>
                            <td class="num">{{ $registro->horas }}</td>
                            @if ($esAmbiental)
                                <td class="sin-corte">
                                    @forelse ($registro->evidencias as $numero => $evidencia)
                                        <a href="{{ route('sse.registro.foto', [$registro, $evidencia]) }}" target="_blank" rel="noopener" title="{{ $evidencia->nombre_original }}">Foto {{ $numero + 1 }}</a>@if (! $loop->last)<br>@endif
                                    @empty
                                        <span class="gris">—</span>
                                    @endforelse
                                </td>
                            @endif
                            <td>
                                <div class="estado-acciones">
                                    <span class="pastilla {{ $estados[$registro->estado][0] }}">{{ $estados[$registro->estado][1] }}</span>
                                    @if ($registro->borrable() && ! $cerrado)
                                        <form method="POST" action="{{ route('sse.registro.borrar', $registro) }}"
                                              data-confirmar="¿Eliminar el registro del {{ $fechaCorta($registro->fecha) }}?{{ $registro->evidencias->isNotEmpty() ? ' También se borran sus fotos.' : '' }}">
                                            @csrf
                                            @method('DELETE')
                                            <button class="boton plano chico">Eliminar</button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="{{ $columnas }}" class="gris">Todavía no hay registros aquí.</td></tr>
                    @endforelse
                    </tbody>
                    <tfoot>
                        <tr><td colspan="2">Total de horas (sin las no aprobadas)</td><td class="num">{{ $totalHoras }}</td><td colspan="{{ $columnas - 3 }}"></td></tr>
                    </tfoot>
                </table>
            </div>
        </section>
    </div>

    <script>
        /* Pide confirmación antes de eliminar un registro */
        document.addEventListener('submit', function (evento) {
            var mensaje = evento.target.getAttribute('data-confirmar');
            if (mensaje && ! window.confirm(mensaje)) evento.preventDefault();
        });
    </script>

    @if ($activo)
        @include('horas-sociales::partials.aviso-fecha')
        <script>
            (function () {
                var hoy = @json($hoy);
                var inicio = @json($inicio);
                var maxFotos = @json($maxFotos);
                var maxBytesFoto = @json($maxKbFoto * 1024);
                var maxMbFoto = @json($maxMbFoto);
                var ayudaFotos = @json($ayudaFotos);

                var formulario = document.getElementById('form-registro');
                var fecha = document.getElementById('c-fecha');
                var tipo = document.getElementById('c-tipo');
                var cajaFotos = document.getElementById('caja-fotos');
                var fotos = document.getElementById('c-fotos');
                var avisoFotos = cajaFotos.querySelector('small');
                var boton = document.getElementById('enviar-registro');

                /* En el campo de horas se borra al instante cualquier letra o símbolo */
                document.addEventListener('input', function (evento) {
                    if (evento.target.matches('[data-solo-numeros]')) {
                        evento.target.value = evento.target.value.replace(/\D/g, '');
                    }
                });

                /* R4 y R5 avisan al elegir la fecha con el mismo mensaje del servidor */
                fecha.max = hoy;
                if (inicio) fecha.min = inicio;
                sseAvisoFecha({
                    campo: fecha,
                    periodos: @json($periodos),
                    ayuda: 'No se aceptan asuetos ni vacaciones.',
                    antes: function (dia) {
                        if (dia > hoy) return 'La fecha no puede ser futura.';
                        if (inicio && dia < inicio) return 'Es anterior al inicio de tu proyecto (' + sseAvisoFecha.largo(inicio) + ').';
                        return '';
                    },
                });

                /* R7 revisa cantidad y tamaño de las fotos antes de enviarlas */
                function revisarFotos(mostrarAviso) {
                    var esAmbiental = tipo.value === 'ambiental';
                    var lista = Array.prototype.slice.call(fotos.files);
                    var problema = '';
                    if (! lista.length) problema = 'Sube al menos una foto de evidencia: es obligatoria para las horas de medio ambiente.';
                    else if (lista.length > maxFotos) problema = 'Puedes subir hasta ' + maxFotos + ' fotos por registro.';
                    else if (lista.some(function (foto) { return foto.size > maxBytesFoto; })) problema = 'Cada foto debe ser JPG, PNG o WEBP de hasta ' + maxMbFoto + ' MB.';
                    fotos.setCustomValidity(esAmbiental ? problema : '');
                    if (! mostrarAviso) return;

                    var hayError = problema !== '' && lista.length > 0;
                    fotos.classList.toggle('con-error', hayError);
                    avisoFotos.classList.toggle('error', hayError);
                    if (hayError) avisoFotos.textContent = problema;
                    else if (lista.length === 1) avisoFotos.textContent = '1 foto lista.';
                    else if (lista.length > 1) avisoFotos.textContent = lista.length + ' fotos listas.';
                    else avisoFotos.textContent = ayudaFotos;
                }
                fotos.addEventListener('change', function () { revisarFotos(true); });

                /* El campo de fotos solo aparece y solo se envía en medio ambiente */
                function cambiarTipo() {
                    var esAmbiental = tipo.value === 'ambiental';
                    cajaFotos.hidden = ! esAmbiental;
                    fotos.disabled = ! esAmbiental;
                    revisarFotos(false);
                }
                tipo.addEventListener('change', cambiarTipo);
                cambiarTipo();

                /* Se desactiva el botón al enviar para que un doble clic no mande el registro dos veces */
                formulario.addEventListener('submit', function () {
                    boton.disabled = true;
                    boton.textContent = 'Enviando…';
                });

                /* Al volver con el botón atrás del navegador el botón queda activo otra vez */
                window.addEventListener('pageshow', function () {
                    boton.disabled = false;
                    boton.textContent = 'Enviar a revisión';
                });
            })();
        </script>
    @endif
@endsection

@section(config('horas-sociales.seccion', 'content'))
    @include('horas-sociales::partials.estilos')
    @include('horas-sociales::partials.marco', ['actual' => 'sse.registro'])
@endsection
