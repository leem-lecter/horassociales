<?php

/*
 Pruebas de un estudiante con varios proyectos
 En ITCA es común hacer varios proyectos pequeños que juntos suman las 300 o 500 horas
 Cada pantalla trabaja con el proyecto elegido y cada hoja de finalización cierra solo su proyecto

   php artisan test filter VariosProyectosTest
*/

namespace Itca\HorasSociales\Tests\Feature;

use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Itca\HorasSociales\Actions\GuardarProyecto;
use Itca\HorasSociales\Models\Estudiante;
use Itca\HorasSociales\Models\Finalizacion;
use Itca\HorasSociales\Models\Proyecto;
use Itca\HorasSociales\Models\Registro;
use Tests\TestCase;

class VariosProyectosTest extends TestCase
{
    use RefreshDatabase;

    private $usuario;

    private Estudiante $estudiante;

    private Proyecto $biblioteca;

    protected function setUp(): void
    {
        parent::setUp();

        /* Hoy es el viernes 20 de noviembre de 2026 a las 9 de la mañana en El Salvador */
        $momento = Carbon::parse('2026-11-20 15:00:00', 'UTC');
        Carbon::setTestNow($momento);
        CarbonImmutable::setTestNow($momento);

        $this->usuario = $this->crearUsuario('251234');
        $this->estudiante = Estudiante::delUsuario($this->usuario);
        $this->estudiante->forceFill(['tipo_carrera' => Estudiante::TECNICO])->save();
        $this->biblioteca = $this->proyecto('Biblioteca municipal', Proyecto::APROBADO);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        CarbonImmutable::setTestNow();
        parent::tearDown();
    }

    public function test_empieza_otro_proyecto_mientras_el_primero_sigue_aprobado(): void
    {
        $this->actingAs($this->usuario)->get(route('sse.proyecto'))->assertSee('Nuevo proyecto');

        $this->guardarProyectoNuevo('Casa de la cultura')->assertSessionHasNoErrors();

        $this->assertSame(2, $this->estudiante->proyectos()->count());
        $this->assertSame(Proyecto::APROBADO, $this->biblioteca->refresh()->estado);
        $this->assertSame('Biblioteca municipal', $this->biblioteca->institucion);
    }

    public function test_no_empieza_otro_con_uno_en_borrador_o_en_revision(): void
    {
        $this->proyecto('Casa de la cultura', Proyecto::ENVIADO);

        $this->actingAs($this->usuario)->get(route('sse.proyecto'))->assertDontSee('Nuevo proyecto');
        $this->guardarProyectoNuevo('Alcaldía')->assertSessionHasErrors(['proyecto' => GuardarProyecto::YA_HAY_UNO_ABIERTO]);

        $this->assertSame(2, $this->estudiante->proyectos()->count());
    }

    public function test_cada_pantalla_muestra_el_proyecto_elegido(): void
    {
        $cultura = $this->proyecto('Casa de la cultura', Proyecto::APROBADO);
        $this->registro($this->biblioteca, 'Ordenar libros');
        $this->registro($cultura, 'Pintar murales');

        $this->actingAs($this->usuario)->get(route('sse.registro', ['proyecto' => $this->biblioteca->id]))
            ->assertOk()
            ->assertSee('Ordenar libros')
            ->assertDontSee('Pintar murales')
            ->assertSee('Casa de la cultura · Aprobado');

        $this->get(route('sse.registro', ['proyecto' => $cultura->id]))
            ->assertSee('Pintar murales')
            ->assertDontSee('Ordenar libros');

        $this->get(route('sse.proyecto', ['proyecto' => $this->biblioteca->id]))
            ->assertSee('value="Biblioteca municipal"', false);
    }

    public function test_las_horas_van_al_proyecto_elegido(): void
    {
        $cultura = $this->proyecto('Casa de la cultura', Proyecto::APROBADO);

        $this->actingAs($this->usuario)->post(route('sse.registro.guardar'), [
            'proyecto_id' => $cultura->id,
            'fecha' => '2026-11-19',
            'tipo' => Registro::GENERAL,
            'actividad' => 'Pintar murales',
            'horas' => '4',
        ])->assertSessionHasNoErrors();

        $this->assertSame($cultura->id, Registro::sole()->proyecto_id);
    }

    public function test_no_se_puede_usar_el_proyecto_de_otro_estudiante(): void
    {
        $otro = Estudiante::delUsuario($this->crearUsuario('259999'));
        $ajeno = Proyecto::forceCreate(['estudiante_id' => $otro->id, 'estado' => Proyecto::APROBADO, 'institucion' => 'Ajena']);

        $this->actingAs($this->usuario)->get(route('sse.registro', ['proyecto' => $ajeno->id]))->assertNotFound();
        $this->post(route('sse.registro.guardar'), [
            'proyecto_id' => $ajeno->id, 'fecha' => '2026-11-19', 'tipo' => Registro::GENERAL, 'actividad' => 'Algo', 'horas' => '2',
        ])->assertNotFound();
        $this->post(route('sse.proyecto.guardar'), [
            'accion' => 'borrador', 'proyecto_id' => $ajeno->id, 'nombre' => 'Ana Martínez', 'institucion' => 'Cambio',
        ])->assertNotFound();

        $this->assertSame('Ajena', $ajeno->refresh()->institucion);
        $this->assertDatabaseCount('sse_registros', 0);
    }

    public function test_la_hoja_cierra_solo_su_proyecto_aunque_no_llegue_a_la_meta(): void
    {
        $cultura = $this->proyecto('Casa de la cultura', Proyecto::APROBADO);
        $this->registro($this->biblioteca, 'Ordenar libros');

        $this->actingAs($this->usuario)
            ->post(route('sse.finalizacion.guardar'), $this->datosHoja() + ['proyecto_id' => $this->biblioteca->id])
            ->assertSessionHasNoErrors();

        $this->assertSame(Finalizacion::ENVIADO, $this->biblioteca->finalizacion()->value('estado'));
        $this->assertTrue($this->biblioteca->registroCerrado());
        $this->assertFalse($cultura->registroCerrado());

        $this->post(route('sse.registro.guardar'), [
            'proyecto_id' => $cultura->id, 'fecha' => '2026-11-19', 'tipo' => Registro::GENERAL, 'actividad' => 'Pintar murales', 'horas' => '4',
        ])->assertSessionHasNoErrors();
    }

    public function test_mi_avance_lista_todos_los_proyectos_y_suma_la_meta(): void
    {
        $cultura = $this->proyecto('Casa de la cultura', Proyecto::APROBADO);
        $this->registro($this->biblioteca, 'Ordenar libros', ['horas' => 240, 'estado' => Registro::APROBADO]);
        $this->registro($cultura, 'Sembrar árboles', ['horas' => 60, 'estado' => Registro::APROBADO, 'tipo' => Registro::AMBIENTAL]);

        $this->actingAs($this->usuario)->get(route('sse.panel'))
            ->assertOk()
            ->assertSee('Mis proyectos')
            ->assertSee('Biblioteca municipal')
            ->assertSee('Casa de la cultura')
            ->assertSee('Completaste tus 300 horas de servicio social.');
    }

    public function test_la_ficha_del_profesor_muestra_el_proyecto_elegido(): void
    {
        $cultura = $this->proyecto('Casa de la cultura', Proyecto::APROBADO);
        $this->registro($this->biblioteca, 'Ordenar libros');
        $this->registro($cultura, 'Pintar murales');
        $profesor = $this->crearUsuario('coordinador', 'profesor');

        $this->actingAs($profesor)->get(route('sse.revision.estudiante', ['estudiante' => $this->estudiante, 'proyecto' => $this->biblioteca->id]))
            ->assertOk()
            ->assertSee('Ordenar libros')
            ->assertDontSee('Pintar murales')
            ->assertSee('Casa de la cultura · Aprobado');
    }

    private function guardarProyectoNuevo(string $institucion)
    {
        return $this->actingAs($this->usuario)->from(route('sse.proyecto'))
            ->post(route('sse.proyecto.guardar'), ['accion' => 'borrador', 'nombre' => 'Ana Martínez', 'institucion' => $institucion]);
    }

    private function proyecto(string $institucion, string $estado): Proyecto
    {
        return Proyecto::forceCreate([
            'estudiante_id' => $this->estudiante->id,
            'estado' => $estado,
            'institucion' => $institucion,
            'fecha_inicio' => '2026-09-01',
        ]);
    }

    private function registro(Proyecto $proyecto, string $actividad, array $datos = []): Registro
    {
        return Registro::forceCreate($datos + [
            'proyecto_id' => $proyecto->id,
            'fecha' => '2026-11-18',
            'actividad' => $actividad,
            'horas' => 4,
            'tipo' => Registro::GENERAL,
            'estado' => Registro::ENVIADO,
        ]);
    }

    private function datosHoja(): array
    {
        return [
            'accion' => 'enviar',
            'sede' => 'Santa Tecla',
            'jornada' => 'Diurna',
            'modalidad' => 'Presencial',
            'anio_estudios' => 'Segundo',
            'telefono' => '70000001',
            'correo' => 'estudiante@ejemplo.test',
            'institucion_direccion' => 'Calle principal, Santa Tecla',
            'institucion_telefono' => '22345678',
            'institucion_correo' => 'contacto@ejemplo.test',
        ];
    }

    private function crearUsuario(string $carnet, string $rol = 'estudiante')
    {
        $modelo = config('horas-sociales.modelo_usuario');

        return $modelo::forceCreate([
            'name' => "Usuario {$carnet}",
            'email' => "{$carnet}@ejemplo.test",
            'password' => bcrypt('demo1234'),
            config('horas-sociales.campo_carnet') => $rol === 'estudiante' ? $carnet : null,
            config('horas-sociales.campo_rol') => $rol,
        ]);
    }
}
