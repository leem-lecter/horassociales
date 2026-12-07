@extends(config('horas-sociales.layout') ?: 'horas-sociales::layouts.modulo')

@section('titulo', 'Mi avance')

@section('sse-contenido')
    @php
        $estados = [
            'aprobado' => ['ok', 'Aprobado'], 'rechazado' => ['mal', 'No aprobado'],
            'borrador' => ['', 'Borrador'], 'enviado' => ['aviso', 'Enviado, en revisión'],
        ];
        $estadosHoja = ['borrador' => 'Borrador', 'enviado' => 'Enviada, en revisión', 'aprobado' => 'Aprobada', 'rechazado' => 'Devuelta'];
        $fecha = fn ($f) => $f ? $f->locale('es')->isoFormat('D MMM YYYY') : '—';
    @endphp

    <div>
        <div class="cabecera"><h1>Mi avance</h1></div>
        @if ($resumen->meta)
            <p class="bajada">{{ $estudiante->carrera }}. Tu carrera pide <b>{{ $resumen->meta }} horas</b> de servicio social; al menos {{ $resumen->metaAmbiental }} deben ser en proyectos de medio ambiente.</p>
        @else
            <p class="bajada">Todavía no sabemos si tu carrera pide 300 o 500 horas. Complétalo en tu proyecto de trabajo.</p>
        @endif
    </div>

    <section class="hoja">
        <div class="cifras">
            <div class="cifra"><b>{{ $resumen->aprobadas }}</b><span>horas aprobadas</span></div>
            <div class="cifra"><b>{{ $resumen->pendientes }}</b><span>horas en revisión</span></div>
            <div class="cifra"><b>{{ $resumen->meta ? $resumen->faltan : '—' }}</b><span>horas que faltan</span></div>
            <div class="cifra"><b>{{ $resumen->ambientalAprobadas }}<span class="de"> / {{ $resumen->metaAmbiental ?? '—' }}</span></b><span>horas de medio ambiente</span></div>
        </div>
        @if ($resumen->meta)
            <div class="barra" role="img" aria-label="{{ $resumen->aprobadas }} de {{ $resumen->meta }} horas aprobadas">
                <i class="a" style="width: {{ $resumen->porcentaje($resumen->aprobadas) }}%"></i>
                <i class="p" style="width: {{ $resumen->porcentaje($resumen->pendientes) }}%"></i>
            </div>
            <div class="leyenda">
                <span><i class="a"></i>Aprobadas</span>
                <span><i class="p"></i>En revisión</span>
                <span><i class="f"></i>Faltan</span>
            </div>
        @endif
    </section>

    @if ($resumen->meta && ! $resumen->faltan && ! $resumen->faltaAmbiental())
        <p class="nota ok"><b>Completaste tus {{ $resumen->meta }} horas de servicio social.</b> Revisa que cada proyecto tenga su hoja de finalización aprobada.</p>
    @endif
    @if (! $proyectos->contains('estado', 'aprobado'))
        <p class="nota aviso"><b>Todavía no tienes un proyecto aprobado.</b> No puedes registrar horas hasta que el coordinador apruebe uno.</p>
    @endif
    @if ($noAprobados)
        <p class="nota mal"><b>{{ $noAprobados }} {{ $noAprobados > 1 ? 'registros no aprobados' : 'registro no aprobado' }}.</b> Revisa el comentario del coordinador en tu registro diario.</p>
    @endif
    @if ($resumen->faltaAmbiental())
        <p class="nota">Te faltan <b>{{ $resumen->faltaAmbiental() }} horas de medio ambiente</b> para llegar al {{ config('horas-sociales.porcentaje_ambiental') }} %. Recuerda guardar fotos como evidencia.</p>
    @endif

    <section class="hoja">
        <header><h2>Mis proyectos</h2>
            @if (\Itca\HorasSociales\Support\ProyectoElegido::puedeEmpezarOtro($estudiante))
                <a class="boton suave chico" href="{{ route('sse.proyecto', ['nuevo' => 1]) }}">Nuevo proyecto</a>
            @endif
        </header>
        @if ($proyectos->isEmpty())
            <p class="gris">Todavía no has llenado tu proyecto de trabajo.</p>
        @else
            <p class="gris sep-abajo">Puedes tener varios proyectos. Cada uno cierra con su propia hoja de finalización y las horas de todos suman para tu meta.</p>
            <div class="desliza">
                <table>
                    <thead><tr><th>Institución</th><th>Proyecto</th><th class="num">Horas aprobadas</th><th class="num">En revisión</th><th>Hoja de finalización</th></tr></thead>
                    <tbody>
                    @foreach ($proyectos as $p)
                        <tr>
                            <td><a href="{{ route('sse.proyecto', ['proyecto' => $p->id]) }}">{{ $p->institucion ?: 'Sin institución' }}</a></td>
                            <td><span class="pastilla {{ $estados[$p->estado][0] }}">{{ $estados[$p->estado][1] }}</span></td>
                            <td class="num">{{ (int) $p->horas_aprobadas }}</td>
                            <td class="num">{{ (int) $p->horas_en_revision }}</td>
                            <td>
                                @if ($p->finalizacion)
                                    <a href="{{ route('sse.finalizacion', ['proyecto' => $p->id]) }}">{{ $estadosHoja[$p->finalizacion->estado] }}</a>
                                @else
                                    <span class="gris">Sin llenar</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>

    <section class="hoja">
        <header><h2>Últimos registros</h2></header>
        <div class="desliza">
            <table>
                <thead><tr><th>Fecha</th><th>Actividad</th><th>Tipo</th><th class="num">Horas</th><th>Estado</th></tr></thead>
                <tbody>
                @forelse ($ultimos as $r)
                    <tr>
                        <td class="sin-corte">{{ $fecha($r->fecha) }}</td>
                        <td>{{ $r->actividad }}</td>
                        <td>{{ $r->tipo === 'ambiental' ? 'Medio ambiente' : 'General' }}</td>
                        <td class="num">{{ $r->horas }}</td>
                        <td><span class="pastilla {{ $estados[$r->estado][0] }}">{{ $estados[$r->estado][1] }}</span></td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="gris">Todavía no hay registros.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </section>
@endsection

@section(config('horas-sociales.seccion', 'content'))
    @include('horas-sociales::partials.estilos')
    @include('horas-sociales::partials.marco', ['actual' => 'sse.panel'])
@endsection
