<?php

/*
 Pruebas de la pantalla Mi avance
 Las horas de medio ambiente en revisión no cuentan como cumplidas
 Los últimos registros muestran la institución de su proyecto
*/

namespace Itca\HorasSociales\Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Itca\HorasSociales\Models\Estudiante;
use Itca\HorasSociales\Models\Proyecto;
use Itca\HorasSociales\Models\Registro;
use Tests\TestCase;

class MiAvanceTest extends TestCase
{
    use RefreshDatabase;

    private $usuario;

    private Proyecto $proyecto;

    protected function setUp(): void
    {
        parent::setUp();

        $modelo = config('horas-sociales.modelo_usuario');
        $this->usuario = $modelo::forceCreate([
            'name' => 'Usuario 251234',
            'email' => '251234@ejemplo.test',
            'password' => bcrypt('demo1234'),
            config('horas-sociales.campo_carnet') => '251234',
            config('horas-sociales.campo_rol') => 'estudiante',
        ]);
        $estudiante = Estudiante::delUsuario($this->usuario);
        $estudiante->forceFill(['tipo_carrera' => Estudiante::TECNICO])->save();
        $this->proyecto = Proyecto::forceCreate([
            'estudiante_id' => $estudiante->id,
            'estado' => Proyecto::APROBADO,
            'institucion' => 'Biblioteca municipal',
            'fecha_inicio' => '2026-09-01',
        ]);
    }

    public function test_horas_ambientales_en_revision_no_completan_la_meta(): void
    {
        $this->registro(['horas' => 300, 'estado' => Registro::APROBADO]);
        $this->registro(['horas' => 60, 'tipo' => Registro::AMBIENTAL]);

        $this->actingAs($this->usuario)->get(route('sse.panel'))
            ->assertDontSee('Completaste tus')
            ->assertSee('60 horas de medio ambiente');
    }

    public function test_ultimos_registros_muestran_la_institucion(): void
    {
        $this->registro(['horas' => 4]);

        $this->actingAs($this->usuario)->get(route('sse.panel'))
            ->assertSee('<th>Institución</th><th>Tipo</th>', false)
            ->assertSee('<td>Biblioteca municipal</td>', false);
    }

    private function registro(array $datos): Registro
    {
        return Registro::forceCreate($datos + [
            'proyecto_id' => $this->proyecto->id,
            'fecha' => '2026-11-18',
            'actividad' => 'Catalogar libros',
            'horas' => 4,
            'tipo' => Registro::GENERAL,
            'estado' => Registro::ENVIADO,
        ]);
    }
}
