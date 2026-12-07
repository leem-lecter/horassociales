# Guía de instalación · Horas sociales (SSE)

Esta guía explica cómo instalar el módulo `itca/horas-sociales` en la aplicación Laravel
del profesor. Está escrita para quien no participó en el desarrollo. Los apartados se siguen
en orden. Los comandos se escriben en la carpeta de la aplicación; si alguno solo sirve en una terminal, se indica.

Antes de empezar, conviene leer el [README del módulo](README.md) para saber qué hace y qué queda en papel.

---

## 1. Requisitos

- **PHP 8.3 o más nuevo**, con las extensiones que pide Laravel 13. El módulo no agrega extensiones propias.
- **Laravel 13.** Es la versión con la que se probó (Laravel 13.17, y la instalación con esta guía en un
  Laravel 13.45 nuevo). El `composer.json` del módulo
  también admite Laravel 12, pero **no se probó**; si se usa, hay que hacer el recorrido completo de pruebas.
- **MySQL.** Se probó con **MySQL 8.4.3** en modo estricto. Otras versiones no se probaron.
- **Un modelo de usuario con inicio de sesión ya funcionando.** El módulo no crea cuentas ni inicia sesión: usa el
  usuario que ya inició sesión en la aplicación (`App\Models\User` por defecto).
- **Carnet de cada estudiante:** la columna `sse_estudiantes.carnet` admite **20 caracteres como máximo**.
  Si un carnet tiene más, MySQL responde con **error 500** (en SQLite no pasa). Es un requisito.
- **Composer** y **Git**, para instalar el paquete.

---

## 2. Antes de empezar

**Se debe respaldar la base de datos.** El módulo agrega tablas con prefijo `sse_` y no modifica las tablas de la aplicación,
pero conviene tener copia antes de cualquier migración.

```bash
mysqldump -u root -p nombre_de_tu_base > respaldo-antes-sse.sql
```

Si se van a guardar las fotos, también se debe respaldar la carpeta de fotos (ver apartado 7).
Base y fotos se respaldan y se restauran **juntas**.

---

## 3. Copiar e instalar

**a)** Copiar la carpeta `packages/itca/horas-sociales` al proyecto, en la misma ruta:

```
tu-proyecto/packages/itca/horas-sociales/
```

**b)** En el `composer.json` del proyecto, agregar el repositorio tipo `path` (si ya existe la sección
`repositories`, agregar solo el objeto):

```json
"repositories": [
    {
        "type": "path",
        "url": "packages/itca/horas-sociales"
    }
],
```

**c)** Instalar el paquete:

```bash
composer require "itca/horas-sociales:@dev"
```

Laravel detecta el módulo solo (está declarado en `extra.laravel.providers`). No hace falta registrarlo a mano.

**Nota:** el módulo carga sus migraciones directamente desde el paquete; **no hay que publicarlas**.

---

## 4. Configurar

**a)** Publicar el archivo de configuración:

```bash
php artisan vendor:publish --tag=horas-sociales-config
```

Esto crea `config/horas-sociales.php`. Desde ahí se cambian los valores que dependen de la aplicación del profesor.

**b)** Variables de `.env` que el módulo lee:

| Variable | Valor por defecto | Para qué sirve |
| --- | --- | --- |
| `SSE_PREFIJO` | `horas-sociales` | Dirección del módulo: `https://sitio/horas-sociales` |
| `SSE_LAYOUT` | vacío (plantilla propia) | Plantilla de la aplicación del profesor, por ejemplo `layouts.app` |
| `SSE_SECCION` | `content` | Nombre de la sección donde la plantilla imprime el contenido (`@yield`) |
| `SSE_MODELO_USUARIO` | `App\Models\User` | Modelo de usuarios de la aplicación del profesor |
| `SSE_CAMPO_CARNET` | `carnet` | Columna del usuario que guarda el carnet |
| `SSE_CAMPO_ROL` | `rol` | Columna del usuario que guarda el rol |
| `SSE_VISTA_PROFESOR` | `false` | Vista de revisión del módulo (ver punto c) |
| `SSE_ZONA_HORARIA` | `America/El_Salvador` | Zona para calcular "hoy" |
| `SSE_DISCO_EVIDENCIAS` | `local` | Disco donde se guardan las fotos (privado) |
| `SSE_LOGIN_PRUEBA` | `false` | **Debe quedar en `false` o sin definir.** Ver apartado 8 |

Opciones que **solo** se cambian en `config/horas-sociales.php` (no tienen variable de `.env`):

- `roles_profesor`: lista de roles que cuentan como profesor. Por defecto `['profesor', 'coordinador', 'admin']`.
- `metas`, `porcentaje_ambiental`, `max_horas_por_dia`, `plazo_entrega_meses`, `max_fotos`, `max_kb_foto`.

**c)** Decidir qué pasa con la vista de revisión del módulo. Viene **apagada** (`SSE_VISTA_PROFESOR=false`).

- **Apagada:** es lo que corresponde cuando el profesor aprueba desde **su propia aplicación**. Las rutas
  `sse.revision*` no se registran. **La aplicación del profesor debe guardar las aprobaciones** en las tablas `sse_`
  (ver apartado 9). Si no lo hace, ningún proyecto pasa a `aprobado` y el estudiante **no puede registrar horas** (regla R1).
- **Encendida** (`SSE_VISTA_PROFESOR=true`): el módulo agrega su pantalla "Revisión de horas". Se hizo para pruebas,
  pero sirve mientras la aplicación del profesor todavía no guarde las aprobaciones. Entra quien pase el permiso `sse-revisar`.

**d)** Después de cambiar `.env` o el config, limpiar la caché para que el cambio se note:

```bash
php artisan config:clear
php artisan route:clear
```

Si en el servidor se ocupa `config:cache` o `route:cache`, volver a ejecutarlos después.

**e) Plantilla de la aplicación del profesor (solo si se usa `SSE_LAYOUT`):**

- La plantilla debe imprimir la sección que indica `SSE_SECCION` con `@yield('nombre')`.
- Las pantallas del módulo usan además los títulos `@section('titulo')` y `@section('sse-contenido')`.
  El módulo las define; la plantilla no tiene que hacer nada con ellas (si no imprime `titulo`, simplemente no se muestra).
- El CSS del módulo está aislado bajo la clase `.sse`, pero **el CSS global de la plantilla sí puede afectar al módulo**.
  El módulo ya fija el borde de las tablas, el subrayado de los enlaces y el aspecto de sus botones, títulos y campos;
  otros estilos generales de la plantilla pueden notarse igual. Revisar las pantallas después de instalar.
- **Cerrar sesión:** el módulo no tiene botón "Salir" (el que se ve en el proyecto de pruebas viene del ingreso de prueba).
  El cierre de sesión lo pone la plantilla de la aplicación del profesor. Sin `SSE_LAYOUT`, la plantilla propia del
  módulo no ofrece cómo salir, así que se recomienda usar la plantilla de la aplicación.

**f)** Inicio de sesión. El módulo usa el middleware `['web', 'auth']` de la configuración. Las pantallas
piden inicio de sesión a través de la aplicación del profesor. Si la aplicación no tiene una ruta llamada `login`,
Laravel responde con error cuando un visitante sin sesión entra al módulo. Esto es comportamiento estándar de Laravel.
En el ensayo de instalación, un visitante sin sesión fue enviado al `login` de la aplicación y, al entrar, regresó al módulo.

---

## 5. Si no hay columna de carnet o de rol

El módulo lee el carnet y el rol así (en `Estudiante::delUsuario` y en el permiso `sse-revisar`):

```php
$usuario->{config('horas-sociales.campo_carnet')}
$usuario->{config('horas-sociales.campo_rol')}
```

Si la tabla de usuarios **no tiene** esas columnas, hay tres opciones:

1. **Apuntar a otra columna.** Si el carnet ya se guarda en otra columna (por ejemplo `usuario` o `matricula`),
   cambiar `SSE_CAMPO_CARNET` a ese nombre. Revisar que el valor sea el carnet tal cual (sin espacios ni guiones) y que
   no pase de 20 caracteres.
2. **Agregar la columna con una migración propia** de la aplicación del profesor (no del módulo). No se editan migraciones ya aplicadas.
   Ejemplo de comando (Git Bash):

   ```bash
   php artisan make:migration add_carnet_to_users_table
   ```

   Dentro, agregar la columna `carnet` (`string`, 20, nullable) y `rol` (`string`, nullable).
3. **Un accessor en el modelo `User`.** Si el carnet está en otra tabla, se define en el modelo un atributo
   `carnet` que devuelva el valor. El módulo lo lee igual que una columna.

**Permiso `sse-revisar`:** si ya existe un sistema de permisos, se define el propio en el método `boot()` de
`App\Providers\AppServiceProvider`, con `Gate::define('sse-revisar', ...)`, y debe devolver `true` solo para el profesor.
Después se debe comprobar: un estudiante debe ver sus pantallas y el profesor no.

**Roles:** `roles_profesor` no tiene variable de entorno. Si la aplicación del profesor usa otros nombres de rol, se cambian en
`config/horas-sociales.php` y se vuelve a generar la caché de configuración si se usa.

---

## 6. Base de datos

**a)** Crear las tablas:

```bash
php artisan migrate
```

Se crean 8 tablas con prefijo `sse_`: `sse_estudiantes`, `sse_proyectos`, `sse_proyecto_objetivos`,
`sse_proyecto_horarios`, `sse_registros`, `sse_evidencias`, `sse_finalizaciones` y `sse_periodos_no_habiles`.

**b)** Cargar los días no hábiles del año actual y el siguiente:

```bash
php artisan sse:periodos
```

Se debe hacer **una vez al año** para generar el siguiente. **Si a un año le faltan periodos, el módulo trata sus asuetos como
días hábiles.** Para un año concreto (por ejemplo, el anterior si hay proyectos que empezaron entonces):

```bash
php artisan sse:periodos 2027
```

El comando se puede repetir sin duplicar: actualiza los periodos automáticos y no toca los manuales.
Los automáticos son: asuetos de fecha fija, Jueves, Viernes y Sábado Santo, y las vacaciones de Semana Santa,
agosto y fin de año.

**c) Agregar un periodo no hábil manual.** No hay pantalla para esto. Se agrega directamente en la tabla
`sse_periodos_no_habiles` con `origen = manual`.
Ejemplo (el nombre y las fechas se cambian por los reales). Funciona en Git Bash y en PowerShell:

```bash
php artisan tinker --execute="Itca\HorasSociales\Models\PeriodoNoHabil::create(['nombre' => 'Fiesta patronal', 'fecha_inicio' => '2026-08-03', 'fecha_fin' => '2026-08-03', 'origen' => 'manual']);"
```

El par `nombre` + `fecha_inicio` debe ser único. Si ya existe, el comando falla.

---

## 7. Fotos de evidencia

Las fotos de medio ambiente son **privadas**:

- Se guardan en el disco `local` de Laravel, en `storage/app/private/sse-evidencias/{id_estudiante}/{id_registro}/`.
- **No se usa `php artisan storage:link`.** Las fotos no están en la carpeta pública.
- Solo las ven el estudiante dueño del registro y el profesor, a través de la ruta `sse.registro.foto`.
- La pantalla reduce cada foto a 1600 px antes de enviarla. El límite es de 5 fotos de 2 MB por registro.

**Límites de PHP.** En `php.ini`, `upload_max_filesize` debe ser de 2 MB o más, y `post_max_size`, de 8 MB o más (son los
valores por defecto de PHP). Como la pantalla reduce las fotos antes de enviarlas, normalmente pesan mucho menos que el máximo.
Si un envío supera `post_max_size`, el módulo vuelve a la pantalla de registro con un aviso en vez de una página de error.

**Respaldos.** Se debe respaldar la base de datos **y** la carpeta `storage/app/private/sse-evidencias` **juntas**,
en el mismo momento. Una base sin sus fotos, o al revés, deja registros con fotos que no existen.

**Regla importante: una sola base por disco de fotos.** Las carpetas usan los números de estudiante y de registro.
Si la base se reinicia sin borrar las fotos, o si **dos bases comparten el mismo disco**, un registro nuevo puede
repetir esos números. Al eliminar ese registro, el módulo borra la carpeta completa y puede **borrar fotos ajenas**.
Esto ya pasó en el proyecto de pruebas.

---

## 8. Lo que NO se hace en producción

Estas dos cosas son **solo para el proyecto de pruebas**:

- **`SSE_LOGIN_PRUEBA=true`**. Activa una pantalla de ingreso con carnet y contraseña, agrega las columnas
  `carnet` y `rol` a la tabla `users` y cambia la redirección de inicio de sesión. **Debe quedar en `false` o sin definir.**
- **Los datos de prueba** (`DatosDePruebaSeeder`). Crean cuentas con la contraseña `demo1234`. El seeder se niega
  a correr si `SSE_LOGIN_PRUEBA` no es `true`, pero **nunca se debe ejecutar en la base real**.

Para comprobar que la variable está apagada:

```bash
php artisan tinker --execute="echo config('horas-sociales.login_de_prueba') ? 'ENCENDIDO' : 'apagado';"
```

---

## 9. Conexión con la aplicación del profesor

El módulo y la aplicación del profesor comparten **la misma base de datos**. El módulo escribe al estudiante y su proyecto.
Cuando el profesor aprueba o no, **la aplicación del profesor** escribe el resultado en las tablas `sse_`.

### 9.1 Qué lee la aplicación del profesor

- `sse_estudiantes`: datos del estudiante. Se enlaza con el usuario por `carnet`.
- `sse_proyectos`: el proyecto. Se usa el **más reciente** de cada estudiante (`latest('id')`).
- `sse_registros`: cada día de horas. Campos: `proyecto_id`, `fecha`, `horas`, `tipo` (`general` o `ambiental`), `estado`, `actividad`.
  El estudiante se obtiene por el proyecto (`sse_proyectos.estudiante_id`).
- `sse_evidencias`: fotos. Campo `ruta` (dentro del disco de fotos) y `nombre_original`.
  Para mostrarlas, se usa `route('sse.registro.foto', [$registro, $evidencia])`. La ruta comprueba quién pide la foto.
- `sse_finalizaciones`: hoja de finalización, con `fecha_finalizacion` y `estado`.

### 9.2 Valores de estado (exactos)

Las tres tablas usan los mismos valores. Se deben usar tal cual, en minúsculas y en masculino, aunque la pantalla
diga "hoja enviada". Lo más seguro es usar las constantes de los modelos (`Proyecto::ENVIADO`, `Registro::PENDIENTE`,
`Finalizacion::APROBADO`, etc.).

| Tabla | Espera revisión | Aprobado | Devuelto / no aprobado |
| --- | --- | --- | --- |
| `sse_proyectos` | `enviado` | `aprobado` | `rechazado` |
| `sse_registros` | `enviado` | `aprobado` | `rechazado` |
| `sse_finalizaciones` | `enviado` | `aprobado` | `rechazado` |

Otros estados que existen: `sse_proyectos` y `sse_finalizaciones` empiezan en `borrador`. `sse_registros` empieza en `enviado`.

### 9.3 Qué escribe la aplicación del profesor al resolver

Cada decisión escribe estas columnas:

- `estado`: el valor nuevo de la tabla (ver 9.2).
- `comentario_coordinador`: texto, o `null` si aprueba sin comentario.
- `resuelto_at`: fecha y hora de la decisión.
- `resuelto_por`: id del usuario que decide.

El comentario es **obligatorio** al no aprobar o devolver (máximo 500 letras en la vista del módulo).

### 9.4 Condiciones que debe respetar

**Proyecto (`sse_proyectos`)**

- Solo se resuelve si el proyecto está `enviado`. Si ya cambió, no se escribe nada.
- Aprobar: `estado = aprobado`. No aprobar: `estado = rechazado` con comentario.
- **Obligatorio:** dentro de una transacción, bloquear la fila del proyecto (`lockForUpdate`) y revisar su estado
  después del bloqueo; o escribir con la condición en el mismo `update` (`... where estado = 'enviado'`).
  El estudiante puede regresar el proyecto a borrador en ese mismo instante ("Editar y volver a enviar"); sin esto,
  quedaría aprobado un proyecto que el estudiante está editando.

**Registro diario (`sse_registros`)**

- **En toda decisión sobre un registro** (salvo la aprobación en lote, más abajo), dentro de una transacción,
  se bloquea primero la fila del estudiante en `sse_estudiantes` (`lockForUpdate`) y después la del registro, y se revisa el estado después del bloqueo. Así lo hace
  el módulo: el estudiante bloquea la misma fila al registrar horas y al enviar la hoja de finalización. Sin este
  bloqueo, rechazar horas del último día justo cuando el estudiante envía la hoja deja una fecha que ya no cumple R8.
- Solo se resuelve si el registro está `enviado`, **o** si ya fue resuelto y se cambia la decisión.
- **Cambiar una decisión** (por ejemplo, de `aprobado` a `rechazado`) solo se permite si la hoja de finalización del
  proyecto **no** está `enviado` ni `aprobado` (regla R13).
- **Volver a aprobar un registro rechazado** exige revisar el máximo de **8 horas por día** (regla R2): suma las horas
  de los otros registros del estudiante en esa fecha que **no** estén `rechazado`, en todos sus proyectos (se unen por `proyecto_id` con `sse_proyectos.estudiante_id`) y, si con este
  registro se pasa de 8, no se aprueba. La suma se hace con el bloqueo del estudiante ya puesto (punto anterior).
- Aprobar en lote registros `enviado` no necesita revisar R2, porque ya contaban. Solo se cambian las filas
  que sigan en `enviado` (la condición va en el mismo `update`).

**Hoja de finalización (`sse_finalizaciones`)**

- Solo se resuelve si está `enviado`.
- Aprobar **solo** si se cumplen las dos cosas:
  1. El proyecto no tiene registros `enviado`: primero se revisan todas las horas.
  2. `fecha_finalizacion` es igual al último día con horas del proyecto: `MAX(fecha)` de `sse_registros` del proyecto
     con `estado <> 'rechazado'`, comparado solo con la fecha (`AAAA-MM-DD`). Esto es la regla R8.
- No aprobar (devolver): `estado = rechazado` con comentario. Al devolverla, el registro diario del proyecto se abre otra vez.

### 9.5 Mientras la aplicación del profesor no esté adaptada

Se puede encender la vista del módulo (`SSE_VISTA_PROFESOR=true`, apartado 4) y apagarla cuando la aplicación del profesor
ya guarde las aprobaciones. Las dos escriben las mismas columnas.

---

## 10. Comprobar que quedó bien

Con la vista del profesor apagada y un usuario estudiante con proyecto aprobado, revisar:

| Pantalla | Qué debe pasar |
| --- | --- |
| `/horas-sociales` (Mi avance) | Muestra horas aprobadas, en revisión, faltantes y de medio ambiente |
| Proyecto de trabajo | Muestra el formulario; con proyecto `enviado` o `aprobado` no se puede editar |
| Registro diario | Si el proyecto no está `aprobado`, aparece el aviso de R1 y no se registran horas |
| Finalización | Muestra la fecha límite de entrega (6 meses después de la fecha de finalización) |
| Reglas | Visible para el estudiante y para el profesor |

Con un usuario **profesor**:

- El menú solo muestra **Reglas** (no existe "Revisión de horas").
- Entrar a Mi avance o Proyecto muestra un aviso: la revisión se hace en la aplicación del profesor.
- Entrar a `/horas-sociales/revision` responde **404** (la ruta no existe con la vista apagada).

Se recomienda probar también de punta a punta: un estudiante envía su proyecto, la aplicación del profesor lo aprueba, el estudiante registra
horas y se ven en la base de datos con `estado = enviado`, la aplicación del profesor las aprueba y la columna cambia a `aprobado`.

---

## 11. Problemas comunes, actualizar y desinstalar

### 11.1 Problemas comunes

| Síntoma | Causa probable | Qué hacer |
| --- | --- | --- |
| Error 500 cuando un estudiante entra por primera vez al módulo | Su carnet tiene más de 20 caracteres | Corregir el carnet en la tabla de usuarios |
| `Route [login] not defined` | La aplicación no tiene ruta `login` | Crear la ruta de inicio de sesión de la aplicación del profesor |
| Un cambio en `.env` o en la configuración no se nota | Caché de configuración | `php artisan config:clear` (y regenerar la caché si se usa) |
| Un cambio de ruta no se nota | Caché de rutas | `php artisan route:clear` y `route:cache` otra vez |
| Un profesor no puede aprobar nada | Vista apagada y la aplicación del profesor no guarda las aprobaciones | Ver apartado 9 |
| Estudiante sin perfil o "Tu cuenta no tiene carnet" | El usuario no tiene el carnet en `SSE_CAMPO_CARNET` | Ver apartado 5 |
| Un profesor entra como estudiante | Su rol no está en `roles_profesor` | Revisar `campo_rol` y `roles_profesor` |
| Fotos que no se ven | Cambió el disco, o se restauró la base sin sus fotos | Revisar `SSE_DISCO_EVIDENCIAS` y restaurar la carpeta `sse-evidencias` del mismo respaldo que la base |
| Un asueto se acepta como día hábil | Faltan los periodos de ese año | `php artisan sse:periodos` seguido del año |

### 11.2 Actualizar el módulo

1. Respaldar la base de datos y la carpeta de fotos (apartado 2 y 7).
2. Reemplazar la carpeta `packages/itca/horas-sociales` por la versión nueva.
3. Ejecutar:

   ```bash
   composer update itca/horas-sociales
   php artisan migrate
   php artisan config:clear
   ```

Si `composer update` falla con `Failed to open stream` en `HorasSocialesServiceProvider.php`, el enlace de Composer
se rompió al copiar la carpeta. Se debe borrar y volver a instalar:

```bash
rm -rf vendor/itca/horas-sociales
composer update itca/horas-sociales
```

### 11.3 Desinstalar

**Advertencia:** desinstalar **borra todos los datos del módulo** (estudiantes, proyectos, horas, aprobaciones).
Respaldar antes la base y las fotos.

**a)** Con el módulo **todavía instalado**, quitar sus tablas. El `--path` es obligatorio:

```bash
php artisan migrate:reset --path=packages/itca/horas-sociales/database/migrations
```

> **Peligro:** sin `--path`, `migrate:reset` revierte las migraciones **de toda la aplicación** y se pierden sus datos.
> Tampoco se debe usar `migrate:rollback` sin opciones: revierte el último lote, que puede incluir migraciones propias.

Con `--path` solo se revierten las migraciones del módulo. Es normal que las de la aplicación salgan como `Migration not found`:
significa que no se tocan. Así Laravel olvida las migraciones del módulo y una reinstalación vuelve a crear las
tablas. Si las tablas se borran a mano, no se volverán a crear.

**b)** Quitar el paquete:

```bash
composer remove itca/horas-sociales
```

**c)** Borrar lo que quede: el repositorio `path` en el `composer.json`, `config/horas-sociales.php`, las variables
`SSE_` del `.env`, la carpeta `packages/itca/horas-sociales` y, solo si ya no se necesitan, las fotos en
`storage/app/private/sse-evidencias`. Si se agregaron columnas a `users` (apartado 5), se decide si se conservan.

**Reinstalar después de desinstalar:** antes de volver a instalar, **mover o borrar** la carpeta
`storage/app/private/sse-evidencias`. Las tablas nuevas empiezan otra vez en el estudiante 1 y el registro 1, y usarían
las mismas carpetas que las fotos viejas: al eliminar un registro nuevo se borrarían fotos antiguas (ver apartado 7).

---

## Límites conocidos

- Eliminar un registro revisa R13 sin bloquear al estudiante. Si la hoja se envía en ese mismo instante, la fecha
  puede dejar de coincidir (R8). El profesor tendría que devolverla.
- Las pantallas del estudiante trabajan con su proyecto más reciente.
- La vista del profesor del módulo se hizo para pruebas. Para producción, se usa la aplicación del profesor.
- Las pruebas automáticas de `packages/itca/horas-sociales/tests/` dependen del proyecto de pruebas.
  **No son parte de la instalación**.
