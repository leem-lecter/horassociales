<?php

/*
 Pantalla Mi avance la primera del estudiante
 Prepara las cifras los proyectos y los últimos registros ya listos para mostrar
*/

namespace Itca\HorasSociales\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Gate;
use Itca\HorasSociales\Models\Estudiante;
use Itca\HorasSociales\Models\Finalizacion;
use Itca\HorasSociales\Models\Proyecto;
use Itca\HorasSociales\Models\Registro;
use Itca\HorasSociales\Support\ProyectoElegido;
use Itca\HorasSociales\Support\Resumen;

class PanelController extends Controller
{
    public function index(Request $request)
    {
        $esProfesor = Gate::allows('sse-revisar');
        /* El profesor no tiene perfil de estudiante y con la vista encendida el filtro sse estudiante ya lo mandó a Revisión */
        $estudiante = $esProfesor ? null : Estudiante::delUsuario($request->user());

        if (! $estudiante) {
            return view('horas-sociales::sin-perfil', ['esProfesor' => $esProfesor]);
        }

        $resumen = Resumen::de($estudiante);

        /* Los registros usan los mismos estados que los proyectos */
        $estados = [
            Proyecto::BORRADOR => ['', 'Borrador'],
            Proyecto::ENVIADO => ['aviso', 'Enviado, en revisión'],
            Proyecto::APROBADO => ['ok', 'Aprobado'],
            Proyecto::RECHAZADO => ['mal', 'No aprobado'],
        ];
        $estadosHoja = [
            Finalizacion::BORRADOR => 'Borrador',
            Finalizacion::ENVIADO => 'Enviada, en revisión',
            Finalizacion::APROBADO => 'Aprobada',
            Finalizacion::RECHAZADO => 'Devuelta',
        ];

        /* Todos sus proyectos con sus horas porque pueden ser varios proyectos pequeños que suman la meta */
        $proyectos = $estudiante->proyectos()
            ->with('finalizacion')
            ->withSum(['registros as horas_aprobadas' => fn ($q) => $q->where('estado', Registro::APROBADO)], 'horas')
            ->withSum(['registros as horas_en_revision' => fn ($q) => $q->where('estado', Registro::ENVIADO)], 'horas')
            ->latest('id')
            ->get();

        $ultimos = $estudiante->registros()->with('proyecto:id,institucion')->orderByDesc('fecha')->limit(6)->get();
        $noAprobados = $estudiante->registros()->where('estado', Registro::RECHAZADO)->count();
        $faltaAmbiental = $resumen->faltaAmbiental();

        return view('horas-sociales::panel', [
            'estudiante' => $estudiante,
            'resumen' => $resumen,
            'filasProyectos' => $proyectos->map(fn ($p) => [
                'id' => $p->id,
                'institucion' => $p->institucion ?: 'Sin institución',
                'claseEstado' => $estados[$p->estado][0],
                'textoEstado' => $estados[$p->estado][1],
                'horasAprobadas' => (int) $p->horas_aprobadas,
                'horasEnRevision' => (int) $p->horas_en_revision,
                'textoHoja' => $p->finalizacion ? $estadosHoja[$p->finalizacion->estado] : null,
            ]),
            'filasRegistros' => $ultimos->map(fn ($r) => [
                'fecha' => $r->fecha ? $r->fecha->locale('es')->isoFormat('D MMM YYYY') : '—',
                'actividad' => $r->actividad,
                'institucion' => $r->proyecto?->institucion ?: 'Sin institución',
                'tipo' => $r->tipo === Registro::AMBIENTAL ? 'Medio ambiente' : 'General',
                'horas' => $r->horas,
                'claseEstado' => $estados[$r->estado][0],
                'textoEstado' => $estados[$r->estado][1],
            ]),
            'puedeEmpezarOtro' => ProyectoElegido::puedeEmpezarOtro($estudiante),
            'mostrarCompletaste' => $resumen->meta && ! $resumen->faltan && ! $faltaAmbiental,
            'sinProyectoAprobado' => ! $proyectos->contains('estado', Proyecto::APROBADO),
            'noAprobados' => $noAprobados,
            'textoNoAprobados' => $noAprobados > 1 ? 'registros no aprobados' : 'registro no aprobado',
            'faltaAmbiental' => $faltaAmbiental,
            'porcentajeAmbiental' => config('horas-sociales.porcentaje_ambiental'),
        ]);
    }
}
