# itca/horas-sociales

Módulo de Laravel para el Servicio Social Estudiantil (SSE) de ITCA-FEPADE. Permite que el estudiante
registre su servicio social en la web y que el profesor lo revise. Lleva a la web tres formularios en papel:

| Formulario | Qué es | Pantalla del módulo |
| --- | --- | --- |
| FBSSE-001 | Proyecto de trabajo: datos del estudiante, institución, objetivos y horario | Proyecto de trabajo |
| FBSSE-002 | Control diario de horas, general y de medio ambiente | Registro diario |
| FBSSE-003 | Hoja de finalización | Finalización |

Además hay una pantalla **Mi avance** (horas aprobadas, en revisión, faltantes y de medio ambiente) y una pantalla
**Reglas** con el calendario de días no hábiles.

Para instalarlo en una aplicación Laravel, leer **[INSTALACION.md](INSTALACION.md)**.

## Requisitos

- PHP 8.3 o más nuevo.
- **Laravel 13** (probado con Laravel 13.17 y con una instalación nueva de Laravel 13.45). `composer.json` admite Laravel 12, pero **no se probó**.
- **MySQL** (probado con MySQL 8.4.3 en modo estricto).
- Un modelo de usuario con inicio de sesión ya funcionando en la aplicación del profesor.

## Qué hace y qué no hace

**Hace:**

- Guarda el proyecto de trabajo, los registros diarios con fotos de evidencia y la hoja de finalización.
- Aplica las reglas del SSE en el servidor (R1 a R13, abajo).
- Calcula el avance del estudiante: horas aprobadas, en revisión, faltantes y de medio ambiente.
- Calcula los días no hábiles de El Salvador (asuetos y vacaciones) y los guarda en la base.

**No hace:**

- No crea cuentas ni inicia sesión. Usa el usuario que ya inició sesión en la aplicación.
- No reemplaza las hojas en papel (ver "Qué queda en papel").
- Al instalarse no muestra pantalla para aprobar (viene apagada): el profesor aprueba desde la aplicación del profesor, que escribe
  en las mismas tablas (ver INSTALACION.md, apartado 9).

## Estructura de carpetas

```
config/horas-sociales.php        Todo lo que cambia entre aplicaciones (metas, límites, plantilla, carnet, roles)
routes/
  web.php                        Grupo /horas-sociales con nombres sse.*. Incluye los demás archivos
  registro.php                   Registro diario (FBSSE-002)
  proyecto.php                   Proyecto de trabajo, finalización y reglas (FBSSE-001 y 003)
  revision.php                   Vista del profesor del módulo (solo con SSE_VISTA_PROFESOR=true)
database/
  migrations/                    8 tablas con prefijo sse_ (6 archivos)
  migrations-prueba/             Agrega carnet y rol a users. Solo con SSE_LOGIN_PRUEBA=true
  seeders/                       DatosDePruebaSeeder (solo para pruebas) y PeriodosNoHabilesSeeder
resources/views/
  layouts/modulo.blade.php       Plantilla propia (si no se usa SSE_LAYOUT)
  partials/estilos.blade.php     Todo el CSS, aislado bajo la clase .sse
  partials/marco.blade.php       Menú lateral
  partials/campo.blade.php       Campo de formulario con etiqueta y error
  panel.blade.php                Mi avance
  proyecto.blade.php             Proyecto de trabajo
  registro.blade.php             Registro diario
  finalizacion.blade.php         Hoja de finalización
  reglas.blade.php               Reglas y días no hábiles
  revision.blade.php             Vista del profesor (solo pruebas)
  revision-estudiante.blade.php  Ficha de un estudiante (solo pruebas)
  ingreso.blade.php, sin-perfil.blade.php
src/
  HorasSocialesServiceProvider.php  Punto de entrada del paquete
  Models/                        Estudiante, Proyecto, ProyectoObjetivo, ProyectoHorario, Registro, Evidencia, Finalizacion, PeriodoNoHabil
  Http/Controllers/              Controladores de cada pantalla y de la revisión
  Http/Requests/                 Validación de formularios y de las decisiones del profesor
  Http/Middleware/SoloEstudiante.php  Manda al profesor a Revisión desde las pantallas del estudiante (solo si la vista está encendida)
  Rules/DiaHabil.php             Regla R5 para fechas
  Support/                       CalendarioSalvadoreno, Resumen, Fechas, HojaFila, VistaProfesor
  Console/                       Comando sse:periodos
tests/Feature/                   Pruebas automáticas del módulo (dependen del proyecto de pruebas)
```

## Tablas

| Tabla | Formulario | Contenido |
| --- | --- | --- |
| `sse_estudiantes` | FBSSE-001 y 003 | Datos del estudiante. Se enlaza con el usuario por el carnet (máximo 20 caracteres) |
| `sse_proyectos` | FBSSE-001 | Institución, supervisor, fecha de inicio, estado y resolución |
| `sse_proyecto_objetivos` | FBSSE-001 §3 | Actividades con objetivo y duración |
| `sse_proyecto_horarios` | FBSSE-001 §4 | Horario AM y PM de lunes a domingo |
| `sse_registros` | FBSSE-002 | Un día de servicio: fecha, actividad, horas, tipo y estado |
| `sse_registro_evidencias` | FBSSE-002 | Fotos de evidencia de un registro (guarda la ruta, no la foto) |
| `sse_finalizaciones` | FBSSE-003 | Hoja de finalización, una por proyecto |
| `sse_periodos_no_habiles` | Regla nueva | Asuetos y vacaciones en que no se hacen horas |

La columna `sse_registros.evidencia_ruta` ya no se usa: las fotos están en `sse_registro_evidencias`.
Las migraciones ya aplicadas no se editan; si falta algo, se crea una migración nueva.

## Estados

Los valores están en las constantes de cada modelo. Se deben escribir tal cual, en minúsculas.

| Tabla | Valores | Espera revisión | Aprobado | Devuelto |
| --- | --- | --- | --- | --- |
| `sse_proyectos` | `borrador`, `enviado`, `aprobado`, `rechazado` | `enviado` | `aprobado` | `rechazado` |
| `sse_registros` | `pendiente`, `aprobado`, `rechazado` | `pendiente` | `aprobado` | `rechazado` |
| `sse_finalizaciones` | `borrador`, `enviado`, `aprobado`, `rechazado` | `enviado` | `aprobado` | `rechazado` |

Tipos de registro: `general` y `ambiental`. Tipos de carrera: `tecnico` (300 horas) e `ingenieria` (500 horas).
Un registro `rechazado` no cuenta para el total de horas ni para el máximo diario.

## Reglas de negocio

Cada regla se revisa en el servidor, aunque la pantalla también avise antes.

| # | Regla | Dónde se aplica |
| --- | --- | --- |
| R1 | Sin proyecto aprobado no se registran horas | Registro diario |
| R2 | Máximo 8 horas por día, sumando todos los registros no rechazados del estudiante en esa fecha | Registro diario (dentro de una transacción) |
| R3 | Solo horas enteras, de 1 a 8 | Registro diario |
| R4 | La fecha no puede ser futura ni anterior al inicio del proyecto. "Hoy" se calcula en la zona horaria de El Salvador | Registro diario |
| R5 | No se registran horas en días no hábiles, y el proyecto no puede iniciar en uno | Registro diario y proyecto |
| R6 | Al menos el 20 % de la meta en medio ambiente; aviso en el panel mientras falte | Mi avance |
| R7 | Los registros de medio ambiente piden al menos una foto | Registro diario |
| R8 | La fecha de finalización coincide con el último día con horas (sin contar rechazados) | Finalización y revisión del profesor |
| R9 | Fecha límite de entrega: 6 meses después de la fecha de finalización | Finalización |
| R10 | Un proyecto enviado o aprobado no se edita. "Editar y volver a enviar" lo regresa a borrador sin perder datos (si estaba aprobado, deja de permitir registrar horas) | Proyecto de trabajo |
| R11 | Un registro aprobado no se edita ni se borra | Registro diario |
| R12 | Solo el profesor aprueba o no aprueba. Al no aprobar, el comentario es obligatorio | Vista del módulo o aplicación del profesor |
| R13 | Con la hoja de finalización enviada o aprobada no se agregan ni se borran registros. Si el profesor la devuelve, el registro se abre otra vez | Registro diario y finalización |

**Días no hábiles (R5)**, generados por `php artisan sse:periodos`:

- **Asuetos de un día:** 1 de enero, 1 de mayo, 10 de mayo, 17 de junio, 6 de agosto, 15 de septiembre,
  2 de noviembre y 25 de diciembre.
- **Jueves, Viernes y Sábado Santo.**
- **Vacaciones de Semana Santa:** de Lunes Santo a Domingo de Resurrección, calculadas cada año.
- **Vacaciones de agosto:** del 1 al 6.
- **Vacaciones de fin de año:** del 24 de diciembre al 1 de enero.
- **Periodos manuales:** se agregan en la tabla con `origen = manual` (ver INSTALACION.md, apartado 6).

Si una fecha cae en dos periodos, el mensaje nombra el más corto (por ejemplo, "Viernes Santo" y no
"Vacaciones de Semana Santa").

## Qué queda en papel

Estas partes **no** las valida el módulo. Siguen en papel, con tinta azul, sin tachones y con firmas y sellos originales.
La pantalla de Reglas las recuerda al estudiante.

- Firmas y sellos de todos los formularios.
- La carta de solicitud (FBSSE-004).

## Limitaciones conocidas

- **Eliminar un registro** revisa R13 sin bloquear al estudiante. Si la hoja de finalización se envía justo en ese
  instante, la fecha puede dejar de coincidir (R8). El profesor tendría que devolverla.
- **Proyecto más reciente:** las pantallas trabajan con el proyecto más reciente del estudiante. Si hay varios
  proyectos, las pantallas no muestran una lista para elegir.
- **Periodos manuales:** no hay pantalla para agregarlos. Se hacen directamente en la tabla.
- **Vista del profesor:** la pantalla de revisión del módulo se hizo para pruebas. En producción, el profesor aprueba
  desde su propia aplicación.
- **Laravel 12:** no probado.
- **Fotos:** están ligadas a la base de datos que las creó. Ver INSTALACION.md, apartado 7.
- **Búsqueda del profesor:** en MySQL no distingue mayúsculas, tildes ni la ñ (`nunez` encuentra "Núñez").

## Pruebas

Las pruebas de este paquete están en `tests/` y se ejecutan desde el proyecto de pruebas con `php artisan test`.
No forman parte de la instalación en la aplicación del profesor.
