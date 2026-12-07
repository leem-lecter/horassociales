<?php

namespace Itca\HorasSociales\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Gate;
use Itca\HorasSociales\Models\Estudiante;
use Itca\HorasSociales\Models\Registro;
use Itca\HorasSociales\Support\ProyectoElegido;
use Itca\HorasSociales\Support\Resumen;

/** "Mi avance": la primera pantalla del estudiante. */
class PanelController extends Controller
{
    public function index(Request $request)
    {
        $esProfesor = Gate::allows('sse-revisar');
        // El profesor no tiene perfil de estudiante (con la vista encendida, sse.estudiante ya lo mandó a Revisión).
        $estudiante = $esProfesor ? null : Estudiante::delUsuario($request->user());

        if (! $estudiante) {
            return view('horas-sociales::sin-perfil', ['esProfesor' => $esProfesor]);
        }

        return view('horas-sociales::panel', [
            'estudiante' => $estudiante,
            'resumen' => Resumen::de($estudiante),
            /* Todos sus proyectos con sus horas porque pueden ser varios proyectos pequeños que suman la meta */
            'proyectos' => $estudiante->proyectos()
                ->with('finalizacion')
                ->withSum(['registros as horas_aprobadas' => fn ($q) => $q->where('estado', Registro::APROBADO)], 'horas')
                ->withSum(['registros as horas_en_revision' => fn ($q) => $q->where('estado', Registro::ENVIADO)], 'horas')
                ->latest('id')
                ->get(),
            'puedeEmpezarOtro' => ProyectoElegido::puedeEmpezarOtro($estudiante),
            'ultimos' => $estudiante->registros()->orderByDesc('fecha')->limit(6)->get(),
            'noAprobados' => $estudiante->registros()->where('estado', Registro::RECHAZADO)->count(),
        ]);
    }
}
