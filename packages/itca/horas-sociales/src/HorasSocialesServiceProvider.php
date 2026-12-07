<?php

namespace Itca\HorasSociales;

use Illuminate\Auth\Middleware\Authenticate;
use Illuminate\Contracts\Debug\ExceptionHandler;
use Illuminate\Http\Exceptions\PostTooLargeException;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Itca\HorasSociales\Console\GenerarPeriodosNoHabiles;
use Itca\HorasSociales\Http\Middleware\SoloEstudiante;

/**
 * Punto de entrada del módulo. Laravel lo carga solo gracias a
 * "extra.laravel.providers" del composer.json del paquete.
 */
class HorasSocialesServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/horas-sociales.php', 'horas-sociales');
    }

    public function boot(): void
    {
        // Pantallas del estudiante: con 'vista_profesor' encendida, el profesor va a Revisión (M6).
        $this->app['router']->aliasMiddleware('sse.estudiante', SoloEstudiante::class);

        $this->loadRoutesFrom(__DIR__.'/../routes/web.php');
        $this->loadViewsFrom(__DIR__.'/../resources/views', 'horas-sociales');
        $this->loadMigrationsFrom(__DIR__.'/../database/migrations');

        if (config('horas-sociales.login_de_prueba')) {
            // Agrega carnet y rol a la tabla users del proyecto de pruebas.
            $this->loadMigrationsFrom(__DIR__.'/../database/migrations-prueba');
            // Quien no ha iniciado sesión va a la pantalla de ingreso de prueba.
            Authenticate::redirectUsing(fn () => route('sse.ingreso'));
        }

        // Permiso para la pantalla de revisión del profesor.
        // La aplicación puede definir el suyo en su AppServiceProvider: arranca después del módulo y lo reemplaza.
        if (! Gate::has('sse-revisar')) {
            Gate::define('sse-revisar', function ($usuario) {
                $rol = $usuario->{config('horas-sociales.campo_rol')} ?? null;

                return in_array($rol, config('horas-sociales.roles_profesor'), true);
            });
        }

        /*
         Si las fotos del registro diario pesan más de lo que acepta PHP en post max size
         Laravel corta el envío antes de llegar al módulo y mostraría una página de error
         En su lugar vuelve al registro con un aviso que va en la dirección porque en ese
         momento todavía no existe la sesión
        */
        $this->callAfterResolving(ExceptionHandler::class, function ($handler) {
            if (! method_exists($handler, 'renderable')) {
                return;
            }
            $handler->renderable(function (PostTooLargeException $e, $request) {
                $prefijo = trim(config('horas-sociales.prefijo'), '/');
                if ($request->is($prefijo.'/registro') && Route::has('sse.registro')) {
                    return redirect()->route('sse.registro', ['pestana' => 'ambiental', 'error' => 'fotos']);
                }
            });
        });

        if ($this->app->runningInConsole()) {
            $this->commands([GenerarPeriodosNoHabiles::class]);

            $this->publishes([
                __DIR__.'/../config/horas-sociales.php' => config_path('horas-sociales.php'),
            ], 'horas-sociales-config');

            $this->publishes([
                __DIR__.'/../resources/views' => resource_path('views/vendor/horas-sociales'),
            ], 'horas-sociales-vistas');
        }
    }
}
