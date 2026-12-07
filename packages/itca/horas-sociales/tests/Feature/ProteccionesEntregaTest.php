<?php

namespace Itca\HorasSociales\Tests\Feature;

use App\Models\User;
use Closure;
use Illuminate\Database\Events\TransactionBeginning;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Event;
use Illuminate\Testing\TestResponse;
use Itca\HorasSociales\Database\Seeders\DatosDePruebaSeeder;
use Itca\HorasSociales\Http\Controllers\ProyectoController;
use Itca\HorasSociales\Http\Requests\FinalizacionRequest;
use Itca\HorasSociales\Http\Requests\RegistroRequest;
use Itca\HorasSociales\Models\Estudiante;
use Itca\HorasSociales\Models\Finalizacion;
use Itca\HorasSociales\Models\Proyecto;
use Itca\HorasSociales\Models\Registro;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * M7 · Protecciones antes de entregar: los datos de prueba no se cargan en otra aplicación
 * y el proyecto no se reabre con la hoja de finalización enviada.
 *
 *   php artisan test --filter=ProteccionesEntregaTest
 */
class ProteccionesEntregaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow(Carbon::parse('2026-11-20 15:00:00', 'UTC'));
    }

    public function test_sin_el_ingreso_de_prueba_no_se_cargan_los_datos_de_prueba(): void
    {
        config(['horas-sociales.login_de_prueba' => false]);

        $detenido = null;
        try {
            $this->seed(DatosDePruebaSeeder::class);
        } catch (\RuntimeException $error) {
            $detenido = $error;
        }

        $this->assertNotNull($detenido, 'El seeder debió detenerse.');
        $this->assertStringContainsString('SSE_LOGIN_PRUEBA=true', $detenido->getMessage());
        $this->assertDatabaseCount('users', 0);
        $this->assertDatabaseCount('sse_estudiantes', 0);
        $this->assertDatabaseCount('sse_periodos_no_habiles', 0);
    }

    public function test_con_el_ingreso_de_prueba_si_se_cargan(): void
    {
        $this->seed(DatosDePruebaSeeder::class);

        $this->assertDatabaseCount('users', 5);
        $this->assertDatabaseCount('sse_estudiantes', 4);
        $this->assertDatabaseCount('sse_proyectos', 5);
        $this->assertDatabaseCount('sse_finalizaciones', 1);
    }

    #[DataProvider('hojasQueBloquean')]
    public function test_no_se_reabre_el_proyecto_con_la_hoja_enviada_o_aprobada(string $estadoHoja): void
    {
        $proyecto = $this->proyectoConHoja($estadoHoja);

        $this->post(route('sse.proyecto.reabrir'))
            ->assertRedirect(route('sse.proyecto'))
            ->assertSessionHas('sse_error', ProyectoController::MENSAJE_HOJA_ENVIADA);

        $this->assertSame(Proyecto::APROBADO, $proyecto->refresh()->estado);
        $this->get(route('sse.proyecto'))
            ->assertSee(ProyectoController::MENSAJE_HOJA_ENVIADA)
            ->assertDontSee('Editar y volver a enviar');
    }

    public static function hojasQueBloquean(): array
    {
        return [[Finalizacion::ENVIADO], [Finalizacion::APROBADO]];
    }

    #[DataProvider('hojasQueDejanEditar')]
    public function test_se_reabre_si_la_hoja_es_borrador_o_fue_devuelta(string $estadoHoja): void
    {
        $proyecto = $this->proyectoConHoja($estadoHoja);

        $this->get(route('sse.proyecto'))->assertSee('Editar y volver a enviar');
        $this->post(route('sse.proyecto.reabrir'))->assertSessionHas('sse_aviso');

        $this->assertSame(Proyecto::BORRADOR, $proyecto->refresh()->estado);
    }

    public static function hojasQueDejanEditar(): array
    {
        return [[Finalizacion::BORRADOR], [Finalizacion::RECHAZADO]];
    }

    #[DataProvider('proyectosEditablesConHojaEnviada')]
    public function test_con_la_hoja_enviada_no_se_guarda_aunque_el_proyecto_no_este_aprobado(string $estadoProyecto): void
    {
        $proyecto = $this->proyectoConHoja(Finalizacion::ENVIADO);
        $proyecto->forceFill(['estado' => $estadoProyecto])->save();

        $this->get(route('sse.proyecto'))
            ->assertSee(ProyectoController::MENSAJE_HOJA_ENVIADA)
            ->assertDontSee('Guardar borrador')
            ->assertDontSee('Editar y volver a enviar');
        $this->guardarBorradorDelProyecto()
            ->assertSessionHas('sse_error', ProyectoController::MENSAJE_HOJA_ENVIADA);

        $this->assertSame('Centro Escolar de prueba', $proyecto->refresh()->institucion);
    }

    public static function proyectosEditablesConHojaEnviada(): array
    {
        return [[Proyecto::BORRADOR], [Proyecto::RECHAZADO]];
    }

    /* ---------- Dos acciones a la vez: algo cambia después de validar y antes de guardar ---------- */

    public function test_no_se_guarda_el_proyecto_si_la_hoja_se_envia_en_ese_instante(): void
    {
        $proyecto = $this->proyectoConHoja(Finalizacion::BORRADOR);
        $proyecto->forceFill(['estado' => Proyecto::BORRADOR])->save();
        $this->alEmpezarAGuardar(fn () => Finalizacion::query()->update(['estado' => Finalizacion::ENVIADO]));

        $this->guardarBorradorDelProyecto()
            ->assertSessionHas('sse_error', ProyectoController::MENSAJE_HOJA_ENVIADA);

        $this->assertSame('Centro Escolar de prueba', $proyecto->refresh()->institucion);
    }

    public function test_no_se_guarda_la_hoja_si_el_proyecto_se_reabre_en_ese_instante(): void
    {
        $this->proyectoConHoja(Finalizacion::BORRADOR);
        $this->alEmpezarAGuardar(fn () => Proyecto::query()->update(['estado' => Proyecto::BORRADOR]));

        $this->post(route('sse.finalizacion.guardar'), ['accion' => 'borrador', 'observaciones' => 'Cambio tardío'])
            ->assertSessionHasErrors(['proyecto' => FinalizacionRequest::MENSAJE_R1]);

        $this->assertNull(Finalizacion::sole()->observaciones);
    }

    public function test_no_se_cambia_la_hoja_si_se_envia_en_ese_instante(): void
    {
        $this->proyectoConHoja(Finalizacion::BORRADOR);
        $this->alEmpezarAGuardar(fn () => Finalizacion::query()->update(['estado' => Finalizacion::ENVIADO]));

        $this->post(route('sse.finalizacion.guardar'), ['accion' => 'borrador', 'observaciones' => 'Cambio tardío'])
            ->assertSessionHas('sse_error');

        $this->assertNull(Finalizacion::sole()->observaciones);
    }

    public function test_no_entra_un_registro_si_el_proyecto_se_reabre_en_ese_instante(): void
    {
        $proyecto = $this->proyectoConHoja(Finalizacion::BORRADOR);
        $proyecto->forceFill(['fecha_inicio' => '2026-09-01'])->save();
        $this->alEmpezarAGuardar(fn () => Proyecto::query()->update(['estado' => Proyecto::BORRADOR]));

        $this->post(route('sse.registro.guardar'), [
            'tipo' => Registro::GENERAL, 'fecha' => '2026-11-18', 'actividad' => 'Apoyo en la biblioteca', 'horas' => '4',
        ])->assertSessionHasErrors(['proyecto' => RegistroRequest::MENSAJE_R1]);

        $this->assertDatabaseCount('sse_registros', 0);
    }

    private function guardarBorradorDelProyecto(): TestResponse
    {
        return $this->post(route('sse.proyecto.guardar'), [
            'accion' => 'borrador', 'nombre' => 'Ana Martínez', 'institucion' => 'Otra institución',
        ]);
    }

    /** Simula otra petición que cambia los datos justo cuando esta empieza a guardar. */
    private function alEmpezarAGuardar(Closure $cambio): void
    {
        $hecho = false;
        Event::listen(TransactionBeginning::class, function () use (&$hecho, $cambio) {
            if (! $hecho) {
                $hecho = true;
                $cambio();
            }
        });
    }

    /** Estudiante con la sesión iniciada, proyecto aprobado y una hoja en ese estado. */
    private function proyectoConHoja(string $estadoHoja): Proyecto
    {
        $usuario = User::factory()->create();
        $usuario->forceFill(['carnet' => '251234', 'rol' => 'estudiante'])->save();
        $this->actingAs($usuario);

        $proyecto = Proyecto::forceCreate([
            'estudiante_id' => Estudiante::delUsuario($usuario)->id,
            'estado' => Proyecto::APROBADO,
            'institucion' => 'Centro Escolar de prueba',
        ]);
        $proyecto->finalizacion()->forceCreate(['estado' => $estadoHoja]);

        return $proyecto;
    }
}
