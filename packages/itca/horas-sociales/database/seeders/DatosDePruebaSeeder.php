<?php

/* Datos de prueba con cinco estudiantes y un profesor solo para el proyecto de pruebas */

namespace Itca\HorasSociales\Database\Seeders;

use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Itca\HorasSociales\Models\Estudiante;
use Itca\HorasSociales\Models\Finalizacion;
use Itca\HorasSociales\Models\PeriodoNoHabil;
use Itca\HorasSociales\Models\Proyecto;
use Itca\HorasSociales\Models\Registro;

class DatosDePruebaSeeder extends Seeder
{
    public function run(): void
    {
        if (! config('horas-sociales.login_de_prueba')) {
            throw new \RuntimeException('Estos datos son solo para el proyecto de pruebas y no se cargaron. '
                .'Para cargarlos hace falta SSE_LOGIN_PRUEBA=true.');
        }

        $this->call(PeriodosNoHabilesSeeder::class);

        $this->usuario('coordinador', 'Coordinador de SSE', 'coordinador@ejemplo.edu.sv', 'profesor');

        $base = [
            'escuela' => 'Ingeniería en Computación', 'sede' => 'Santa Tecla', 'anio_academico' => now()->year,
            'jornada' => 'Diurna', 'modalidad' => 'Presencial', 'coordinador' => 'Coordinador de SSE (ejemplo)',
        ];

        /* Ana técnico con horas aprobadas en revisión y una no aprobada */
        $ana = $this->estudiante('251234', 'Ana Lucía Martínez Rivas', 'ana.martinez@ejemplo.edu.sv', $base + [
            'carrera' => 'Técnico en Ingeniería en Desarrollo de Software', 'tipo_carrera' => Estudiante::TECNICO,
            'anio_estudios' => 'Segundo', 'telefono' => '70000001',
            'emergencia_nombre' => 'Rosa Rivas (madre)', 'emergencia_telefono' => '70000002',
        ]);
        $sabados = $this->diasHabiles(CarbonImmutable::today()->previous(CarbonImmutable::SATURDAY), 11, 7);
        $proyectoAna = $this->proyecto($ana, Proyecto::APROBADO, 'Centro Escolar San José (ejemplo)', 'Lic. Marta Elena Pérez', end($sabados));
        $actividades = [
            'Apoyo en el centro de cómputo: mantenimiento de equipos',
            'Digitación del inventario de la biblioteca',
            'Clases de refuerzo de ofimática a estudiantes',
            'Actualización del sitio web de la institución',
            'Soporte técnico al personal administrativo',
        ];
        foreach ($sabados as $i => $fecha) {
            $estado = $i <= 1 ? Registro::ENVIADO : ($i === 4 ? Registro::RECHAZADO : Registro::APROBADO);
            $this->registro($proyectoAna, $fecha, $actividades[$i % 5], 8, Registro::GENERAL, $estado,
                $estado === Registro::RECHAZADO ? 'Ese día no aparece firmado por el supervisor en la hoja.' : null);
        }
        $ambiental = ['Campaña de limpieza en la zona verde', 'Jornada de reciclaje y clasificación de desechos', 'Siembra de árboles en el huerto escolar', 'Campaña de limpieza en los alrededores'];
        foreach ($this->diasHabiles(CarbonImmutable::today()->previous(CarbonImmutable::SUNDAY)->subWeeks(7), 4, 7) as $i => $fecha) {
            $this->registro($proyectoAna, $fecha, $ambiental[$i], $i === 3 ? 4 : 5, Registro::AMBIENTAL,
                $i === 0 ? Registro::ENVIADO : Registro::APROBADO);
        }

        /* Carlos ingeniería con el proyecto enviado y sin horas */
        $carlos = $this->estudiante('250042', 'Carlos Ernesto Flores Gómez', 'carlos.flores@ejemplo.edu.sv', $base + [
            'carrera' => 'Ingeniería en Desarrollo de Software', 'tipo_carrera' => Estudiante::INGENIERIA, 'anio_estudios' => 'Primero',
        ]);
        $this->proyecto($carlos, Proyecto::ENVIADO, 'Alcaldía Municipal (ejemplo)', 'Sr. Jorge Alas', CarbonImmutable::today()->addWeek());

        /* Diana técnico casi termina */
        $diana = $this->estudiante('249876', 'Diana Sofía Hernández López', 'diana.hernandez@ejemplo.edu.sv', $base + [
            'carrera' => 'Técnico en Ingeniería en Desarrollo de Software', 'tipo_carrera' => Estudiante::TECNICO, 'anio_estudios' => 'Segundo',
        ]);
        $dias = $this->diasHabiles(CarbonImmutable::today()->subDays(3), 36, 2);
        $proyectoDiana = $this->proyecto($diana, Proyecto::APROBADO, 'Casa Comunal Las Flores (ejemplo)', 'Sra. Elba Ramos', end($dias));
        foreach ($dias as $i => $fecha) {
            $this->registro($proyectoDiana, $fecha, $i >= 28 ? $ambiental[$i % 4] : $actividades[$i % 5], $i === 0 ? 6 : 8,
                $i >= 28 ? Registro::AMBIENTAL : Registro::GENERAL, $i === 0 ? Registro::ENVIADO : Registro::APROBADO);
        }

        /* Elena técnico con un proyecto finalizado y un segundo proyecto en curso */
        $elena = $this->estudiante('248765', 'Elena Beatriz Castillo Mejía', 'elena.castillo@ejemplo.edu.sv', $base + [
            'carrera' => 'Técnico en Ingeniería en Desarrollo de Software', 'tipo_carrera' => Estudiante::TECNICO, 'anio_estudios' => 'Segundo',
        ]);
        $diasPrimero = $this->diasHabiles(CarbonImmutable::today()->subMonths(4), 38, 2);
        $primero = $this->proyecto($elena, Proyecto::APROBADO, 'Biblioteca Municipal (ejemplo)', 'Lic. Óscar Menjívar', end($diasPrimero));
        foreach ($diasPrimero as $i => $fecha) {
            $this->registro($primero, $fecha, $i >= 30 ? $ambiental[$i % 4] : $actividades[$i % 5], 8,
                $i >= 30 ? Registro::AMBIENTAL : Registro::GENERAL, Registro::APROBADO);
        }
        $this->finalizacion($primero, $diasPrimero[0]);

        $sabadosSegundo = $this->diasHabiles(CarbonImmutable::today()->previous(CarbonImmutable::SATURDAY), 3, 7);
        $segundo = $this->proyecto($elena, Proyecto::APROBADO, 'Unidad de Salud Comunitaria (ejemplo)', 'Dra. Karla Portillo', end($sabadosSegundo));
        foreach ($sabadosSegundo as $i => $fecha) {
            $this->registro($segundo, $fecha, $actividades[$i % 5], 8, Registro::GENERAL, $i === 0 ? Registro::ENVIADO : Registro::APROBADO);
        }

        /* Ali en blanco sin proyectos ni horas para mostrar el sistema desde cero */
        $this->usuario('149525', 'Ali Emmanuel Velasquez Gomez', 'ali.velasquez@ejemplo.edu.sv', 'estudiante');
    }

    private function finalizacion(Proyecto $p, $fecha): void
    {
        $finalizacion = Finalizacion::firstOrNew(['proyecto_id' => $p->id]);
        $finalizacion->forceFill([
            'proyecto_id' => $p->id,
            'institucion_direccion' => 'Avenida Principal 10, Santa Tecla (ejemplo)',
            'institucion_telefono' => '22000000',
            'institucion_correo' => 'contacto@ejemplo.sv',
            'fecha_finalizacion' => $fecha->format('Y-m-d'),
            'estado' => Finalizacion::APROBADO,
            'enviado_at' => now(),
            'resuelto_at' => now(),
        ])->save();
    }

    private function usuario(string $carnet, string $nombre, string $correo, string $rol)
    {
        $modelo = config('horas-sociales.modelo_usuario');
        $usuario = $modelo::query()->firstOrNew(['email' => $correo]);
        $usuario->forceFill([
            'name' => $nombre,
            'password' => Hash::make('demo1234'),
            config('horas-sociales.campo_carnet') => $carnet,
            config('horas-sociales.campo_rol') => $rol,
        ])->save();

        return $usuario;
    }

    private function estudiante(string $carnet, string $nombre, string $correo, array $datos): Estudiante
    {
        $usuario = $this->usuario($carnet, $nombre, $correo, 'estudiante');

        return Estudiante::updateOrCreate(['carnet' => $carnet], ['nombre' => $nombre, 'correo' => $correo] + $datos);
    }

    private function proyecto(Estudiante $e, string $estado, string $institucion, string $supervisor, $inicio): Proyecto
    {
        $proyecto = Proyecto::firstOrNew(['estudiante_id' => $e->id, 'institucion' => $institucion]);
        $proyecto->forceFill([
            'estudiante_id' => $e->id,
            'institucion' => $institucion,
            'estado' => $estado,
            'institucion_telefono' => '22000000',
            'actividades_principales' => 'Soporte técnico, digitación de inventario y clases de refuerzo de ofimática.',
            'supervisor_nombre' => $supervisor,
            'supervisor_correo' => 'supervision@ejemplo.sv',
            'supervisor_telefono' => '71000000',
            'tiempo_estimado' => '5 meses',
            'fecha_inicio' => $inicio,
            'lugar_ejecucion' => $institucion,
            'declaracion_aceptada' => true,
            'enviado_at' => now(),
            'resuelto_at' => $estado === Proyecto::APROBADO ? now() : null,
        ])->save();

        $proyecto->objetivos()->delete();
        $proyecto->objetivos()->createMany([
            ['actividad' => 'Soporte técnico y mantenimiento del centro de cómputo', 'objetivo' => 'Mantener los equipos en funcionamiento para las clases', 'duracion_horas' => 160],
            ['actividad' => 'Refuerzo de ofimática', 'objetivo' => 'Que los estudiantes manejen documentos y hojas de cálculo', 'duracion_horas' => 80],
        ]);
        $proyecto->horarios()->delete();
        $proyecto->horarios()->createMany([
            ['dia' => 6, 'turno' => 'am', 'hora_inicio' => '08:00', 'hora_fin' => '12:00'],
            ['dia' => 6, 'turno' => 'pm', 'hora_inicio' => '13:00', 'hora_fin' => '17:00'],
            ['dia' => 7, 'turno' => 'am', 'hora_inicio' => '08:00', 'hora_fin' => '12:00'],
        ]);

        return $proyecto;
    }

    private function registro(Proyecto $p, $fecha, string $actividad, int $horas, string $tipo, string $estado, ?string $comentario = null): void
    {
        $registro = Registro::where('proyecto_id', $p->id)->where('tipo', $tipo)
            ->whereDate('fecha', $fecha->format('Y-m-d'))
            ->first() ?? new Registro(['tipo' => $tipo, 'fecha' => $fecha->format('Y-m-d')]);

        $registro->forceFill(['proyecto_id' => $p->id, 'actividad' => $actividad, 'horas' => $horas, 'estado' => $estado,
            'comentario_coordinador' => $comentario, 'resuelto_at' => $estado === Registro::ENVIADO ? null : now()])->save();
    }

    private function diasHabiles(CarbonImmutable $desde, int $cantidad, int $paso): array
    {
        $fechas = [];
        for ($f = $desde; count($fechas) < $cantidad; $f = $f->subDays($paso)) {
            if (! PeriodoNoHabil::para($f)) {
                $fechas[] = $f;
            }
        }

        return $fechas;
    }
}
