<?php

namespace Itca\HorasSociales\Tests\Feature;

use App\Models\User;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Itca\HorasSociales\Models\Estudiante;
use Itca\HorasSociales\Models\Proyecto;
use Itca\HorasSociales\Models\Registro;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * M7 · La vista del profesor apagada (SSE_VISTA_PROFESOR=false), como al instalar el módulo.
 *
 *   php artisan test --filter=VistaProfesorApagadaTest
 */
class VistaProfesorApagadaTest extends TestCase
{
    use RefreshDatabase;

    /** Las rutas se cargan al arrancar: la opción se apaga antes de ese momento. */
    public function createApplication()
    {
        $app = require Application::inferBasePath().'/bootstrap/app.php';
        $app->booting(fn () => config(['horas-sociales.vista_profesor' => false]));
        $app->make(Kernel::class)->bootstrap();

        return $app;
    }

    /** Sin la variable en el entorno, el módulo se instala con la vista apagada. */
    public function test_la_opcion_viene_apagada_por_defecto(): void
    {
        $nombre = 'SSE_VISTA_PROFESOR';
        [$env, $server, $sistema] = [$_ENV[$nombre] ?? null, $_SERVER[$nombre] ?? null, getenv($nombre)];
        unset($_ENV[$nombre], $_SERVER[$nombre]);
        putenv($nombre);

        try {
            $config = require __DIR__.'/../../config/horas-sociales.php';
            $this->assertFalse($config['vista_profesor']);
        } finally {
            if ($env !== null) {
                $_ENV[$nombre] = $env;
            }
            if ($server !== null) {
                $_SERVER[$nombre] = $server;
            }
            if ($sistema !== false) {
                putenv($nombre.'='.$sistema);
            }
        }
    }

    public function test_no_existen_las_rutas_de_revision(): void
    {
        foreach (['revision', 'revision.estudiante', 'revision.proyecto', 'revision.registro', 'revision.registros', 'revision.finalizacion'] as $nombre) {
            $this->assertFalse(Route::has('sse.'.$nombre), "sse.{$nombre} no debería existir");
        }

        $this->actingAs($this->crearUsuario('coordinador', 'coordinador'))
            ->get('/horas-sociales/revision')
            ->assertNotFound();
    }

    #[DataProvider('pantallasDelEstudiante')]
    public function test_el_profesor_ve_un_aviso_sin_enlace_a_revision(string $ruta): void
    {
        $this->actingAs($this->crearUsuario('coordinador', 'coordinador'))
            ->get(route($ruta))
            ->assertOk()
            ->assertSee('se revisan en tu aplicación, no en este módulo')
            ->assertDontSee('Revisión de horas');

        $this->assertDatabaseCount('sse_estudiantes', 0);
    }

    public static function pantallasDelEstudiante(): array
    {
        return [['sse.panel'], ['sse.proyecto'], ['sse.registro'], ['sse.finalizacion']];
    }

    public function test_el_menu_del_profesor_solo_muestra_reglas(): void
    {
        $respuesta = $this->actingAs($this->crearUsuario('coordinador', 'coordinador'))
            ->get(route('sse.reglas'))
            ->assertOk()
            ->assertSee('href="'.route('sse.reglas').'"', false)
            ->assertDontSee('Revisión de horas')
            ->assertDontSee('pendiente</small>', false);

        foreach (self::pantallasDelEstudiante() as [$ruta]) {
            $respuesta->assertDontSee('href="'.route($ruta).'"', false);
        }
    }

    public function test_el_estudiante_entra_a_sus_pantallas_como_siempre(): void
    {
        $this->actingAs($this->crearUsuario('251234'));

        foreach (self::pantallasDelEstudiante() as [$ruta]) {
            $this->get(route($ruta))
                ->assertOk()
                ->assertViewIs('horas-sociales::'.str_replace('sse.', '', $ruta))
                ->assertSee('href="'.route('sse.registro').'"', false);
        }
    }

    public function test_el_profesor_sigue_abriendo_las_fotos_de_evidencia(): void
    {
        Storage::fake('local');
        $estudiante = Estudiante::delUsuario($this->crearUsuario('251234'));
        $proyecto = Proyecto::create(['estudiante_id' => $estudiante->id, 'estado' => Proyecto::APROBADO]);
        $registro = $proyecto->registros()->create([
            'estudiante_id' => $estudiante->id, 'fecha' => '2026-11-18', 'actividad' => 'Siembra de árboles',
            'horas' => 4, 'tipo' => Registro::AMBIENTAL, 'estado' => Registro::PENDIENTE,
        ]);
        $foto = $registro->evidencias()->create(['ruta' => 'sse-evidencias/foto.jpg', 'nombre_original' => 'foto.jpg', 'bytes' => 4]);
        Storage::disk('local')->put($foto->ruta, 'foto');

        $this->actingAs($this->crearUsuario('coordinador', 'coordinador'))
            ->get(route('sse.registro.foto', [$registro, $foto]))
            ->assertOk();
    }

    private function crearUsuario(string $carnet, string $rol = 'estudiante'): User
    {
        $usuario = User::factory()->create();
        $usuario->forceFill(['carnet' => $carnet, 'rol' => $rol])->save();

        return $usuario;
    }
}
