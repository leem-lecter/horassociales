# CLAUDE.md · sse-host (módulo de horas sociales ITCA-FEPADE)

Instrucciones fijas para Claude Code en este proyecto. Responde siempre en español.

## Qué es

Proyecto Laravel de pruebas que aloja un módulo de Composer: el Servicio Social Estudiantil (SSE) de
ITCA-FEPADE. El estudiante registra su proyecto (FBSSE-001), sus horas diarias (FBSSE-002) y su hoja de
finalización (FBSSE-003); el profesor aprueba. El módulo se acopla después a la app Laravel + MySQL del profesor.

- **Lo único que se entrega:** `packages/itca/horas-sociales/`.
- **Fuente de verdad:** `docs/CONTEXTO-PARA-CLAUDE.md` (léelo completo al empezar un módulo). Está solo en esta
  computadora: lo ignora `.gitignore` y no va en los commits.
- **Pre-coding:** `docs/pre-coding.md` (plan, reglas R1–R13, decisiones y módulos M0–M7).
- **Prototipo visual original:** `docs/prototipo-horas-sociales.html`.
- **Repositorio:** https://github.com/leem-lecter/horassociales (rama `main`).

## Tecnología (no cambiar)

- Laravel 13, PHP 8.3+, MySQL (pruebas locales con SQLite en `database/database.sqlite`).
- Vistas en Blade con CSS propio. **Sin** Vite, Tailwind, Vue, Livewire ni dependencias nuevas sin preguntar.
- Todo el CSS vive en `resources/views/partials/estilos.blade.php`, aislado bajo `.sse` (estilo del portal
  estudiantil de ITCA: blanco, rojo `#a80012`, grises, esquinas rectas, sin modo oscuro). No escribas estilos en
  línea: agrega una clase al CSS (solo se permiten en línea los anchos que salen de los datos).

## Cómo se trabaja

1. Un módulo a la vez. Antes de programar, su pre-coding va en `docs/pre-coding.md` y el usuario confirma las decisiones.
2. Cada módulo en su rama, creada desde `main` (por ejemplo `m7-entrega`).
3. Corre `php artisan test` después de cada cambio. Deben seguir pasando todas las pruebas (108 al cerrar M7, también con `php artisan test --configuration=phpunit.mysql.xml`).
4. "Terminado" = probado por el usuario en el navegador, no solo escrito. Avisa qué pantalla revisar antes de cada commit.
5. Al terminar: commit, `git push`, marcar el módulo en `docs/pre-coding.md` y actualizar `docs/CONTEXTO-PARA-CLAUDE.md`.
6. Explica los pasos de uno en uno, en lenguaje sencillo: el usuario está aprendiendo.

## No tocar sin preguntar

- Reglas de negocio R1–R13 y su lógica (controladores, requests, modelos).
- Nombres de rutas (`sse.*`), nombres de campos (`name=`), `id` y `data-*` que usan los scripts.
- Migraciones que ya están en `main`: si falta una columna, se crea una migración nueva.
- Textos visibles que buscan las pruebas (`assertSee`): si cambias uno, actualiza la prueba en el mismo commit.

## Arrancar y probar

```bash
php artisan serve        # http://127.0.0.1:8000/horas-sociales
php artisan test
php artisan view:clear   # si una vista no se actualiza
php artisan config:clear # si un cambio en .env no se nota
```

Cuentas de prueba (contraseña `demo1234`): estudiantes `251234`, `250042`, `249876`; profesor `coordinador`.
`.env` necesita `SSE_LOGIN_PRUEBA=true` y `SSE_VISTA_PROFESOR=true` (sin la segunda no existen las pantallas de revisión).

Si falla `HorasSocialesServiceProvider.php: Failed to open stream`: `rm -rf vendor/itca/horas-sociales` y
`composer update itca/horas-sociales`. Si `composer update` cambia `composer.lock` solo por el nombre de la rama:
`git restore composer.lock`.
