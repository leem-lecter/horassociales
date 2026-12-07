<?php

/* Pruebas del horario del proyecto con hora de inicio y hora de fin */

namespace Itca\HorasSociales\Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Itca\HorasSociales\Models\Estudiante;
use Itca\HorasSociales\Models\ProyectoHorario;
use Tests\TestCase;

class ProyectoHorarioTest extends TestCase
{
    use RefreshDatabase;

    public function test_guarda_el_horario_con_hora_de_inicio_y_de_fin(): void
    {
        $this->guardar(['6' => ['am' => ['inicio' => '08:00', 'fin' => '12:00'], 'pm' => ['inicio' => '13:00', 'fin' => '17:00']]])
            ->assertSessionHasNoErrors();

        $horarios = ProyectoHorario::orderBy('turno')->get();
        $this->assertCount(2, $horarios);
        $this->assertSame('08:00', $horarios[0]->inicio());
        $this->assertSame('12:00', $horarios[0]->fin());
        $this->assertSame('13:00', $horarios[1]->inicio());

        $this->get(route('sse.proyecto'))->assertOk()->assertSee('value="13:00"', false);
    }

    public function test_la_hora_de_fin_debe_ser_mayor_que_la_de_inicio(): void
    {
        $this->guardar(['6' => ['am' => ['inicio' => '12:00', 'fin' => '08:00']]])
            ->assertSessionHasErrors(['horario.6.am.fin' => 'La hora de fin debe ser mayor que la de inicio.']);

        $this->assertDatabaseCount('sse_proyecto_horarios', 0);
    }

    public function test_pide_las_dos_horas(): void
    {
        $this->guardar(['6' => ['am' => ['inicio' => '08:00']]])
            ->assertSessionHasErrors(['horario.6.am.fin' => 'Escribe la hora de inicio y la de fin.']);
    }

    private function guardar(array $horario)
    {
        $modelo = config('horas-sociales.modelo_usuario');
        $usuario = $modelo::forceCreate([
            'name' => 'Usuario 251234',
            'email' => '251234@ejemplo.test',
            'password' => bcrypt('demo1234'),
            config('horas-sociales.campo_carnet') => '251234',
            config('horas-sociales.campo_rol') => 'estudiante',
        ]);
        Estudiante::delUsuario($usuario);

        return $this->actingAs($usuario)->post(route('sse.proyecto.guardar'), [
            'accion' => 'borrador',
            'nombre' => 'Ana Prueba',
            'horario' => $horario,
        ]);
    }
}
