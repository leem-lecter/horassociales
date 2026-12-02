# Pre-coding: módulo de horas sociales ITCA

> **Copia de trabajo para Claude Code** (exportada el 28 nov 2026 del documento de claude.ai
> https://claude.ai/artifact/7b3B7f4BKwuwZg9887mLoP). Desde M7, los cambios de plan y las marcas de
> "terminado" se anotan **aquí**. Un diagrama del documento original no se pudo exportar.

Nov 19, 2026 · @Eldrago

## Objetivo y alcance

Construir desde cero, en Laravel 13 con MySQL, un módulo donde el estudiante registra su Servicio Social Estudiantil (SSE) y el profesor lo aprueba. El módulo se acopla después a la aplicación Laravel que ya tiene el profesor.

**Base del diseño:** el prototipo `prototipo-horas-sociales.html` de la carpeta del proyecto. Marca cómo se ve y cómo se comporta cada pantalla. Esa copia es la primera versión del prototipo, así que se aplican dos ajustes al construir:

- Se quita la sección **Carta de solicitud (FBSSE-004)**, que el prototipo todavía trae.
- Se agrega la regla de **días no hábiles**, que el prototipo no tiene.

**Decisiones que se mantienen del trabajo anterior:**

| Tema | Decisión |
| --- | --- |
| Forma | Paquete de Laravel acoplable a la aplicación del profesor |
| Tecnología | Laravel 13, PHP 8.3 o más, MySQL |
| Acceso | Carnet y contraseña. Las cuentas las crea la aplicación del profesor, no este módulo |
| Meta de horas | 300 para técnicos (2 años), 500 para ingenierías y carreras de 5 años |
| Medio ambiente | Al menos el 20 % de la meta |
| Días no hábiles | Asuetos nacionales y vacaciones completas de Semana Santa, agosto y fin de año |
| Aprobación | El profesor aprueba el proyecto antes de que empiecen las horas, y después cada registro |
| Firmas y sellos | Fuera del módulo: siguen a mano en las hojas de papel |
| Dispositivos | Pensado para computadora, usable en celular |

**Fuera de alcance:** la pantalla para crear cuentas, la carta de solicitud, imprimir los formularios y reemplazar las hojas en papel.

**Responsable:** una sola persona, con entrega esta semana.

## Arquitectura

El módulo es un paquete de Composer que vive en su propia carpeta. Un proyecto Laravel de pruebas hace el papel de la aplicación del profesor mientras se construye. Al final, solo esa carpeta se copia a su proyecto.

```
Proyecto horas sociales/
├── prototipo-horas-sociales.html     Referencia visual
└── sse-app/                          Proyecto Laravel de pruebas
    └── packages/itca/horas-sociales/ EL MÓDULO
        ├── config/horas-sociales.php  Ajustes de integración y reglas
        ├── routes/web.php             Rutas bajo /horas-sociales, nombres sse.*
        ├── database/migrations/       Tablas con prefijo sse_
        ├── database/seeders/          Días no hábiles y datos de prueba
        ├── resources/views/           Pantallas en Blade con el CSS del prototipo
        └── src/
            ├── HorasSocialesServiceProvider.php
            ├── Models/
            ├── Http/Controllers/
            ├── Http/Requests/         Validaciones de cada formulario
            ├── Rules/                 Reglas propias (día no hábil, límite diario)
            ├── Support/               Calendario y cálculo de horas
            └── Console/               Comando sse:periodos
```

**Cómo se acopla sin tocar el código del profesor:**

- **Tablas propias** con prefijo `sse_`, para no chocar con las suyas.
- **Usa su inicio de sesión.** El módulo lee al usuario conectado y lo enlaza con su perfil de estudiante por el carnet.
- **Un archivo de configuración** define la columna del carnet, cómo se reconoce al profesor, la plantilla visual y la sección donde se imprime el contenido.
- **Permiso `sse-revisar`** para la vista del profesor. Si su aplicación ya maneja roles, define ese permiso a su manera y el módulo lo respeta.
- **Vistas en Blade con CSS propio**, sin Vue, Livewire ni Vite, porque no sabemos qué usa el profesor.
- **Ingreso de prueba** activado con `SSE_LOGIN_PRUEBA=true` solo en el proyecto de pruebas. Se apaga en la aplicación del profesor.

**Pendiente de confirmar con el profesor:** su versión de Laravel, la columna donde guarda el carnet y cómo distingue a un profesor de un estudiante.

## Modelo de datos

Siete tablas. Un estudiante puede tener varios proyectos, uno por institución (regla 19), y cada proyecto acumula sus registros diarios y una hoja de finalización.

| Tabla | Formulario | Columnas clave | Relación |
| --- | --- | --- | --- |
| `sse_estudiantes` | FBSSE-001 §1 y 003 | carnet (único), nombre, correo, teléfono, escuela, sede, carrera, tipo\_carrera, año académico, año de estudios, jornada, modalidad, contacto de emergencia, coordinador, user\_id | Se enlaza con el usuario por el carnet |
| `sse_proyectos` | FBSSE-001 §2, 4 y 5 | institución, teléfono, actividades, supervisor (nombre, correo, teléfono), tiempo estimado, fecha\_inicio, lugar, declaración aceptada, estado, comentario, fechas de envío y resolución | Pertenece a un estudiante |
| `sse_proyecto_objetivos` | FBSSE-001 §3 | orden, actividad, objetivo, duración | Pertenece a un proyecto |
| `sse_proyecto_horarios` | FBSSE-001 §4 | día (1 a 7), turno (am o pm), horas | Pertenece a un proyecto; único por día y turno |
| `sse_registros` | FBSSE-002 | fecha, actividad, horas (1 a 8), tipo, evidencia, estado, comentario | Pertenece a un proyecto y a un estudiante |
| `sse_finalizaciones` | FBSSE-003 | dirección, teléfonos y correo de la institución, fecha de finalización, observaciones, estado, comentario | Una por proyecto |
| `sse_periodos_no_habiles` | Regla nueva | nombre, tipo, fecha\_inicio, fecha\_fin, origen (automático o manual) | Independiente |

**Valores fijos:**

- **Estados de proyecto y finalización:** `borrador`, `enviado`, `aprobado`, `rechazado`.
- **Estados de registro:** `pendiente`, `aprobado`, `rechazado`. Un registro rechazado no cuenta para el total ni para el límite diario.
- **Tipos de registro:** `general` y `ambiental`. Equivalen a las dos hojas de control del papel.
- **Tipo de carrera:** `tecnico` (300 horas) o `ingenieria` (500 horas).

`sse_registros` guarda el estudiante además del proyecto a propósito: el límite de 8 horas por día se suma entre todos sus proyectos.

## Reglas de negocio

Cada regla se revisa en el servidor, aunque la pantalla también avise antes. La columna de origen remite a la hoja de 25 puntos del SSE.

| # | Regla | Origen | Dónde se aplica |
| --- | --- | --- | --- |
| R1 | Sin proyecto aprobado no se registran horas | Regla 3 | Registro diario |
| R2 | Máximo 8 horas por día, sumando todos los registros no rechazados del estudiante en esa fecha | Regla 16 | Registro diario |
| R3 | Solo horas enteras, de 1 a 8 | Regla 17 | Registro diario |
| R4 | La fecha no puede ser futura ni anterior al inicio del proyecto | Regla 20 | Registro diario |
| R5 | No se registran horas en días no hábiles. Tampoco puede iniciar ahí un proyecto | Decisión del profesor | Registro diario y proyecto |
| R6 | Al menos el 20 % de la meta en medio ambiente; aviso en el panel mientras falte | Regla 21 | Panel |
| R7 | Los registros de medio ambiente piden fotos de evidencia | Regla 21 | Registro diario |
| R8 | La fecha de finalización coincide con el último día registrado del proyecto | Regla 20 | Finalización |
| R9 | Aviso de la fecha límite: 6 meses después de finalizar | Regla 18 | Finalización |
| R10 | Un proyecto enviado o aprobado no se edita; si se edita, vuelve a revisión | Regla 3 | Proyecto |
| R11 | Un registro aprobado no se edita ni se borra | Control del profesor | Registro diario |
| R12 | Solo el profesor aprueba o rechaza, y puede dejar un comentario | Regla 4 | Vista del profesor |

**Días no hábiles (R5):**

- **Asuetos de un día:** 1 de enero, 1 de mayo, 10 de mayo, 17 de junio, 6 de agosto, 15 de septiembre, 2 de noviembre y 25 de diciembre.
- **Semana Santa:** de Lunes Santo a Domingo de Resurrección, calculado cada año.
- **Agosto:** del 1 al 6.
- **Fin de año:** del 24 de diciembre al 1 de enero.
- **Periodos manuales:** el profesor puede agregar otros, como la fiesta patronal de una sede.

Si una fecha cae en dos periodos, el mensaje nombra el más corto: "Viernes Santo" en lugar de "Vacaciones de Semana Santa".

**Las reglas que siguen en papel** (tinta azul, sin tachones, firmas y sellos originales) no se validan aquí. La pantalla de Reglas las recuerda.

## Pantallas y flujo

El estudiante tiene cinco pantallas y el profesor una. Todas viven bajo `/horas-sociales` y siguen el diseño del prototipo.

&#91;embedded content: recorrido del estudiante y del profesor · 3 aprobaciones\]

Sin proyecto aprobado no hay registro de horas, y solo las horas aprobadas cuentan para la meta.

| Pantalla | Quién | Ruta | Nombre | Módulo |
| --- | --- | --- | --- | --- |
| Ingreso de prueba | Ambos | `/horas-sociales/ingresar` | `sse.ingreso` | M0 |
| Mi avance | Estudiante | `/horas-sociales` | `sse.panel` | M2 |
| Proyecto de trabajo | Estudiante | `/horas-sociales/proyecto` | `sse.proyecto` | M3 |
| Registro diario | Estudiante | `/horas-sociales/registro` | `sse.registro` | M4 |
| Finalización | Estudiante | `/horas-sociales/finalizacion` | `sse.finalizacion` | M5 |
| Reglas | Ambos | `/horas-sociales/reglas` | `sse.reglas` | M5 |
| Revisión | Profesor | `/horas-sociales/revision` | `sse.revision` | M6 |

El menú lateral muestra una opción como "pendiente" hasta que existe su ruta, así el módulo se ve completo desde M2.

### Ajustes a Proyecto de trabajo (M3)

Tres cambios pedidos tras probar M3, aplicados el 24 de noviembre de 2026:

- **Solo números** en los cuatro teléfonos (8 cifras), el año académico (4 cifras) y la duración de cada objetivo, que pasa a ser "Duración (horas)". Cualquier letra o símbolo se borra al teclear y el servidor también lo revisa. "Tiempo estimado de las actividades" sigue como texto libre.
- **Horario con formato fijo** `08:00 a 12:00`: el estudiante solo teclea números y el campo pone ":" y " a ". Cada fila usa reloj de 12 horas (horas 00 a 12), porque la tabla ya separa AM y PM.
- **Aviso inmediato en la fecha de inicio**: al elegir la fecha se muestra si es día hábil o el asueto en que cae, con el mismo mensaje que da el servidor al enviar.

## Pre-coding de M4 · Registro diario (FBSSE-002)

M4 agrega una pantalla, una tabla nueva (fotos de evidencia) y cuatro rutas. El estudiante anota cada día de servicio social, ve sus registros por pestaña y borra los que no estén aprobados. Las cuatro decisiones de diseño ya están tomadas (al final de esta sección).

### Pantalla

Sigue el prototipo: formulario "Nuevo registro" a la izquierda y la tabla de registros a la derecha. En celular, el formulario queda arriba y la tabla abajo.

- **Sin proyecto aprobado (R1):** aviso amarillo arriba con enlace a Proyecto de trabajo, y todo el formulario bloqueado.
- **Formulario:** fecha (hoy por defecto), tipo (servicio social general o medio ambiente), actividad desarrollada, total de horas del día y fotos de evidencia. El campo de fotos solo aparece con medio ambiente. Botón "Enviar a revisión".
- **Avisos al momento**, antes de enviar: día no hábil (R5, mismo aviso que M3), fecha futura o anterior al inicio del proyecto (R4), y cuántas horas le quedan a ese día (R2: "Ese día ya tienes 6 h; puedes agregar hasta 2"). El servidor repite todas las revisiones.
- **"Ver días no hábiles":** enlace bajo el campo de fecha que despliega la lista del año (asuetos y vacaciones). La pantalla de Reglas de M5 tendrá el calendario completo.
- **Tabla:** pestañas "Control general" y "Medio ambiente (20 %)". Columnas: Hoja · fila, fecha, actividad (con el comentario del profesor si no la aprobó), horas, fotos, estado y "Eliminar". Pie con el total de horas sin las no aprobadas. En medio ambiente, una línea arriba: "Llevas X horas aprobadas de las Y que pide tu carrera".
- **Eliminar:** solo aparece en registros pendientes o no aprobados, y pide confirmación. Borra también sus fotos.
- **Hoja · fila:** se calcula, no se guarda. En cada pestaña se ordenan por fecha los registros que no fueron rechazados; el número n da la hoja `⌈n / 20⌉` y la fila `((n − 1) mod 20) + 1`. Un rechazado muestra "—".

### Reglas y mensajes

El servidor revisa en este orden y muestra el mensaje junto al campo. Los ejemplos usan fechas de muestra.

| Regla | Qué rechaza | Mensaje | Aviso al momento |
| --- | --- | --- | --- |
| R1 | Guardar sin proyecto aprobado | Aún no puedes registrar horas: primero el coordinador debe aprobar tu proyecto de trabajo. | Sí (formulario bloqueado) |
| R3 | Horas vacías, con decimales, 0 o más de 8 | Escribe horas enteras, de 1 a 8. | Sí (solo acepta números) |
| R4 | Fecha futura | La fecha no puede ser futura. | Sí |
| R4 | Fecha antes del inicio del proyecto | Es anterior al inicio de tu proyecto (3 de agosto de 2026). | Sí |
| R5 | Asueto o vacaciones | El 2 de noviembre de 2026 es día no hábil (Día de los Difuntos). Elige otra fecha. | Sí |
| R2 | Pasar de 8 h ese día, entre todos los proyectos y sin contar los rechazados | El 12 de noviembre de 2026 ya tiene 6 h registradas. Puedes agregar hasta 2 h (máximo 8 por día). | Sí |
| R7 | Medio ambiente sin fotos | Sube al menos una foto de evidencia: es obligatoria para las horas de medio ambiente. | Sí |
| R7 | Foto de otro tipo o muy pesada | Cada foto debe ser JPG, PNG o WEBP de hasta 2 MB. | No |
| — | Actividad vacía o de menos de 5 letras; más de 500 | Describe la actividad que hiciste (al menos 5 letras). | No |
| R11 | Borrar un registro aprobado | Este registro ya fue aprobado y no se puede borrar. | Sí (no hay botón) |

Un estudiante solo ve, borra y abre las fotos de sus propios registros; los de otro dan "no encontrado" (404). Para R2, la suma se hace dentro de una transacción que bloquea al estudiante, así un doble clic no deja 16 h en un día. El botón también se desactiva al enviar.

### Datos, fotos y zona horaria

- **Tabla nueva `sse_registro_evidencias`** (migración nueva, sin tocar las de `main`): `registro_id` (se borra con su registro), `ruta`, `nombre_original`, `bytes` y fechas. Hace falta porque R7 pide varias fotos y `sse_registros.evidencia_ruta` solo guarda una; esa columna queda sin usar.
- **Dónde se guardan:** `sse-evidencias/{estudiante}/{registro}/` en el disco de `config('horas-sociales.disco_evidencias')`. Recomendado: disco privado (`local`) y una ruta que solo deja ver la foto al dueño y al profesor. Hoy el config dice `public`, que deja la foto abierta a quien tenga el enlace y obliga a correr `storage:link` (decisión 1).
- **Tamaño:** PHP rechaza por defecto archivos de más de 2 MB y envíos de más de 8 MB, y una foto de celular pesa de 3 a 5 MB. Recomendado: la pantalla reduce cada foto a 1600 px en JPEG antes de enviarla (sin librerías). Máximo 5 fotos de 2 MB cada una (decisión 2). Si aun así el envío es muy grande, sale un mensaje claro en vez de la página de error.
- **Zona horaria:** la app está en UTC. Desde las 6:00 p. m. de El Salvador, en UTC ya es el día siguiente, y R4 dejaría pasar la fecha de mañana. Se agrega `zona_horaria` al config del módulo (`America/El_Salvador`) y "hoy" se calcula con ella, sin cambiar la app del profesor.
- **Sin cambios** en `sse_registros`: ya tiene proyecto, estudiante, fecha, actividad, horas, tipo, estado y comentario. El registro se une al proyecto actual del estudiante, igual que M3.

### Rutas y archivos nuevos

Las rutas van en `routes/registro.php`. El nombre `sse.registro` activa solo la opción del menú.

| Método | Dirección | Nombre | Qué hace |
| --- | --- | --- | --- |
| GET | `registro?pestana=general` | `sse.registro` | Muestra formulario y tabla (pestaña `general` o `ambiental`) |
| POST | `registro` | `sse.registro.guardar` | Valida R1 a R5 y R7, guarda como `pendiente` y vuelve a la pestaña del registro |
| DELETE | `registro/{registro}` | `sse.registro.borrar` | Borra un registro propio no aprobado y sus fotos (R11) |
| GET | `registro/{registro}/fotos/{evidencia}` | `sse.registro.foto` | Abre una foto, solo al dueño o al profesor |

Archivos dentro de `packages/itca/horas-sociales/`:

- `database/migrations/2026_11_25_000006_create_sse_registro_evidencias_table.php`
- `src/Models/Evidencia.php` y la relación `evidencias()` en `Registro`
- `src/Http/Controllers/RegistroController.php` (index, guardar, borrar, foto)
- `src/Http/Requests/RegistroRequest.php` (R3, R4, R5, R7 y actividad; R1 y R2 se revisan en el controlador)
- `resources/views/registro.blade.php`
- `resources/views/partials/aviso-fecha.blade.php`: el aviso al momento de M3 pasa a una pieza común, junto con "Ver días no hábiles". Proyecto de trabajo la usa también, sin cambiar cómo se ve.
- `config/horas-sociales.php`: `zona_horaria`, `max_fotos` (5), `max_kb_foto` (2048) y el disco elegido
- `tests/Feature/RegistroDiarioTest.php`

### Pruebas automáticas y cuándo está terminado

Las pruebas viven en el paquete, así viajan con él. En `sse-host/phpunit.xml` se agrega esa carpeta y `SSE_LOGIN_PRUEBA=true`. Se corren con `php artisan test` en SQLite en memoria; las fotos usan un disco falso (`Storage::fake`).

- [ ] R1: sin proyecto aprobado se rechaza; con proyecto aprobado se acepta
- [ ] R2: 6 h + 3 h el mismo día se rechaza; 6 h + 2 h se acepta; un rechazado de 8 h no cuenta; se suman dos proyectos
- [ ] R3: 0, 9 y 4.5 se rechazan; 1 y 8 se aceptan
- [ ] R4: mañana y el día antes del inicio se rechazan; hoy y el día de inicio se aceptan
- [ ] R4 a las 7:00 p. m. de El Salvador: "mañana" sigue siendo futura
- [ ] R5: un asueto y un día de vacaciones se rechazan con su nombre
- [ ] R7: medio ambiente sin fotos se rechaza; con una foto se acepta y la foto queda guardada; un PDF se rechaza
- [ ] R11: borrar un aprobado se rechaza; borrar un pendiente o un rechazado lo quita a él y a sus fotos
- [ ] Un estudiante no puede borrar ni ver fotos de otro (404)
- [ ] Hoja · fila: el registro 21 de la pestaña queda en "H2 · 1"; un rechazado no ocupa fila

**Terminado cuando:** las pruebas pasan, y en el navegador cada regla rechaza su caso con el mensaje de la tabla y acepta el válido. Se prueba con 251234 (aprobado), 250042 (sin aprobar) y 249876 (muchos registros, para ver la hoja 2).

### Decisiones tomadas

Confirmadas por el usuario el 25 de noviembre de 2026, todas con la opción recomendada:

| Tema | Decisión |
| --- | --- |
| Dónde se guardan las fotos | Privadas: disco `local` y ruta protegida, solo para el dueño y el profesor. El config pasa de `public` a `local` |
| Fotos pesadas del celular | La pantalla reduce cada foto a 1600 px en JPEG antes de enviarla. Máximo 5 fotos de 2 MB |
| Corregir un registro pendiente | Se borra y se vuelve a crear. No hay botón Editar |
| Orden de "Hoja · fila" | Por fecha, como la hoja en papel. Un día viejo registrado tarde corre las filas siguientes |

## Pre-coding de M5: Finalización (FBSSE-003) y Reglas

M5 agrega la hoja de finalización del estudiante y la pantalla de Reglas, que sirve al estudiante y al profesor. Sigue el prototipo (`vistaFinalizacion` y `vistaReglas`) con los ajustes de abajo. No hay tablas nuevas: `sse_finalizaciones` ya existe desde M1.

### Pantalla de Finalización

- **Datos del estudiante:** nombre, escuela, carrera y carnet salen del perfil y quedan bloqueados. Sede, jornada, modalidad, año de estudios, teléfono y correo se editan y se guardan en `sse_estudiantes`, con las mismas validaciones de "Proyecto de trabajo".
- **Datos de la institución:** nombre y fecha de inicio vienen del proyecto, bloqueados. Dirección, teléfonos y correo institucional se guardan en `sse_finalizaciones`; teléfonos y correo arrancan con lo del proyecto.
- **Fecha de finalización:** llega rellena con el último día registrado y se valida en el servidor (R8).
- **Observaciones:** texto libre.
- **Botones:** Guardar borrador (solo revisa formatos) y Enviar hoja de finalización (pide todo). Una vez enviada, la hoja queda bloqueada como el proyecto (R10). La firma y el sello siguen en papel.
- **Aviso de horas en revisión:** si hay horas pendientes se avisa que conviene esperar al profesor, pero no se impide enviar.
- **Fecha límite (R9):** mientras el estudiante elige la fecha se muestra "Tienes hasta el \[fecha\] para entregar la documentación", y se sigue mostrando después de enviar.

### Reglas de M5

| Regla | Cómo se aplica |
| --- | --- |
| R8 | La fecha de finalización debe ser igual a la fecha del último registro no rechazado del proyecto. Sin registros no se puede enviar. Se revisa en el servidor al enviar |
| R9 | Fecha límite = fecha de finalización + 6 meses (`plazo_entrega_meses`). Se calcula con `addMonthsNoOverflow` para que el 31 de agosto no salte a marzo |
| R1 aplicada | Solo se puede finalizar un proyecto aprobado |
| R13 (nueva) | Con la finalización enviada o aprobada no se agregan ni se borran registros. Si el profesor la rechaza, vuelve a ser editable y el registro se reabre |

### Pantalla de Reglas

- Mismo contenido que el prototipo: lo que el formulario revisa, y lo que sigue siendo en papel.
- Los días no hábiles salen de `sse_periodos_no_habiles` (asuetos, Semana Santa, agosto y fin de año, más los periodos manuales), por año, con el año actual abierto. Si un año no tiene periodos cargados se avisa que hay que correr `php artisan sse:periodos`.
- La ven el estudiante y el profesor; el menú ya la enlaza cuando existe la ruta `sse.reglas`.
- Se corrige el texto del prototipo que habla de "días festivos": ahora son días no hábiles.

### Rutas y archivos

Las rutas van en `routes/proyecto.php`: `sse.finalizacion` (GET), `sse.finalizacion.guardar` (POST con `accion=borrador|enviar`) y `sse.reglas` (GET).

- `src/Http/Controllers/FinalizacionController.php` y `ReglasController.php`
- `src/Http/Requests/FinalizacionRequest.php`
- `resources/views/finalizacion.blade.php` y `reglas.blade.php`
- Cambios en M4: `RegistroRequest` y `RegistroController::borrar` aplican R13, y la pantalla de registro muestra el aviso
- Cambio en `Finalizacion::fechaLimiteEntrega()`: pasa a `addMonthsNoOverflow`
- `tests/Feature/FinalizacionTest.php`

### Decisiones de M5

| Tema | Decisión | Estado |
| --- | --- | --- |
| Registro tras enviar la finalización | Se bloquea (R13) para que la fecha de fin no cambie | Confirmada |
| Reabrir una finalización enviada | El estudiante no puede; solo el profesor al rechazarla (M6) | Confirmada |
| Fecha de finalización | Rellena con el último registro, editable, y rechazada si no coincide | Confirmada |
| Horas en revisión al enviar | Solo aviso, no bloquea | Confirmada |
| Varios proyectos | Se finaliza el proyecto actual (el más reciente), igual que en M3 y M4 | Confirmada |

**Terminado cuando:** las pruebas automáticas pasan, no se puede enviar con una fecha distinta al último registro, la fecha límite se calcula bien (incluido el fin de mes), con la hoja enviada no se puede registrar ni borrar, y se probó el recorrido completo en el navegador.

## Pre-coding de M6 · Vista del profesor

M6 agrega dos pantallas solo para el profesor: la bandeja de **Revisión** y la **ficha de un estudiante**. Ahí aprueba o no aprueba proyectos, horas y hojas de finalización, con comentario (R12). No hay tablas nuevas: `comentario_coordinador`, `resuelto_at` y `resuelto_por` ya existen en `sse_proyectos`, `sse_registros` y `sse_finalizaciones` desde M1.

### Pantalla de Revisión (`sse.revision`)

Sigue `vistaRevision` del prototipo, con una sección más para las hojas de finalización. Cada sección lleva en su título cuántos elementos esperan.

- **Proyectos por aprobar** (estado `enviado`): estudiante, carnet, institución, supervisor y fecha de inicio. Enlace "Ver proyecto completo" a la ficha, campo de comentario y botones Aprobar / No aprobar.
- **Horas por revisar** (estado `pendiente`), de la más vieja a la más nueva: estudiante, fecha, actividad, tipo, horas, fotos (abren con `sse.registro.foto`), comentario y botones. Casillas para aprobar varias de una vez.
- **Hojas de finalización por revisar** (estado `enviado`): estudiante, institución, fecha de finalización, fecha límite (R9), horas aprobadas contra la meta y horas aún en revisión. Botones Aprobar / Devolver.
- **Estudiantes**: tabla de avance como el prototipo (meta, aprobadas, en revisión, faltan, medio ambiente y barra), con búsqueda por nombre o carnet y 30 por página. El nombre abre la ficha.
- Cada sección vacía dice "No hay … esperando".

### Ficha del estudiante (`sse.revision.estudiante`)

El prototipo no la tiene, pero hace falta para aprobar un proyecto sin ver solo una línea. Muestra en una página, sin campos editables:

- Datos del estudiante y su resumen de horas (las mismas cifras de "Mi avance").
- El proyecto completo: institución, supervisor, actividades, objetivos con su duración, horario y fecha de inicio, con sus botones si está `enviado`.
- Todos sus registros con pestañas General y Medio ambiente, fotos, estado y comentario.
- La hoja de finalización, si existe, con sus botones si está `enviada`.

### Reglas de M6

| Regla | Cómo se aplica |
| --- | --- |
| R12 | Solo quien pasa `Gate sse-revisar` entra a las rutas de revisión. Un estudiante recibe 403 |
| Solo lo que espera | Se resuelve un proyecto `enviado`, un registro `pendiente` o una finalización `enviada`. Si ya se resolvió (doble clic, dos pestañas), vuelve con "Esto ya fue revisado" y no cambia nada |
| Comentario | Hasta 500 letras. Obligatorio al no aprobar o devolver (decisión 1) |
| Quién y cuándo | Se guardan `resuelto_at` y `resuelto_por` (el id del profesor) |
| Aprobar finalización | Solo con todas las horas del proyecto revisadas (decisión 2) y si la fecha de la hoja sigue siendo el último día con horas (R8): no aprobar ese último día la descuadra, y entonces hay que devolverla. Si no llega a la meta, se avisa pero no se impide |
| Devolver finalización | Pasa a `rechazado` con comentario. Eso reabre el registro diario (R13, ya hecho en M5) |
| No aprobar proyecto | Pasa a `rechazado`; el estudiante lo corrige y lo vuelve a enviar (M3) |

**El profesor en pantallas de estudiante:** hoy Mi avance, Proyecto, Registro y Finalización le muestran un aviso de "sin perfil". En M6 esas cuatro pantallas lo mandan a Revisión, y el ingreso de prueba lo deja ahí al entrar. Al volver a aprobar un registro que estaba no aprobado se revisa otra vez el límite de 8 h por día (R2), porque el estudiante pudo registrar otras horas ese día.

### Rutas y archivos de M6

Las rutas van en un archivo nuevo, `routes/revision.php`, dentro del grupo `/horas-sociales` y con el permiso `can:sse-revisar`. `routes/web.php` solo suma una línea `require` (su aviso de "no se edita" era del reparto en equipo).

| Método | Dirección | Nombre | Qué hace |
| --- | --- | --- | --- |
| GET | `revision?buscar=` | `sse.revision` | Bandeja de revisión y tabla de estudiantes |
| GET | `revision/estudiantes/{estudiante}` | `sse.revision.estudiante` | Ficha completa de un estudiante |
| POST | `revision/proyectos/{proyecto}` | `sse.revision.proyecto` | Aprobar o no aprobar un proyecto |
| POST | `revision/registros/{registro}` | `sse.revision.registro` | Aprobar o no aprobar un registro |
| POST | `revision/registros` | `sse.revision.registros` | Aprobar varios registros marcados |
| POST | `revision/finalizaciones/{finalizacion}` | `sse.revision.finalizacion` | Aprobar o devolver una hoja de finalización |

Cada POST lleva `decision=aprobar|rechazar` y `comentario`, y vuelve a la pantalla de donde salió (bandeja o ficha) con un aviso.

Archivos dentro de `packages/itca/horas-sociales/`:

- `routes/revision.php`
- `src/Http/Controllers/RevisionController.php` (bandeja, ficha y las cuatro resoluciones)
- `src/Http/Requests/ResolucionRequest.php` (decisión y comentario)
- `src/Http/Middleware/SoloEstudiante.php`: manda al profesor a Revisión desde las pantallas de estudiante
- `resources/views/revision.blade.php` y `revision-estudiante.blade.php`
- Cambios menores: `PanelController` (profesor a Revisión), `sin-perfil.blade.php` (quita el texto "paso 7")
- `tests/Feature/RevisionTest.php`

### Pruebas automáticas

- [ ] Un estudiante recibe 403 en cada ruta de revisión; el profesor entra
- [ ] El profesor que abre Mi avance, Proyecto, Registro o Finalización llega a Revisión y no se le crea perfil de estudiante
- [ ] Aprobar un proyecto enviado permite registrar horas (R1); no aprobarlo sin comentario se rechaza
- [ ] Aprobar un registro sube las horas aprobadas del panel; no aprobarlo lo saca del total y deja el comentario
- [ ] Aprobar varios registros a la vez; los que ya no estaban pendientes no cambian
- [ ] Resolver algo que ya fue resuelto no cambia nada
- [ ] Aprobar una finalización con horas pendientes se rechaza; sin pendientes se aprueba
- [ ] Devolver una finalización con comentario reabre el registro diario (R13)
- [ ] Se guardan `resuelto_at` y `resuelto_por`

**Terminado cuando:** las pruebas pasan, y en el navegador lo que aprueba el profesor cambia el panel del estudiante y un estudiante no puede entrar a la revisión. Se prueba con `coordinador` contra 250042 (proyecto enviado), 251234 (horas pendientes) y 249876 (envía su hoja de finalización desde el navegador y el profesor la revisa).

### Decisiones de M6

| Tema | Decisión (26 nov) | Estado |
| --- | --- | --- |
| 1. Comentario al no aprobar | Obligatorio, para que el estudiante sepa qué corregir | Confirmada |
| 2. Aprobar la finalización con horas en revisión | Se bloquea hasta revisar todas las horas del proyecto | Confirmada |
| 3. Cambiar una decisión ya tomada | En registros sí, mientras el registro diario no esté cerrado (R13). Proyectos y finalizaciones no | Confirmada |
| 4. Aprobar horas en lote | Sí, con casillas; no aprobar va una por una, con su comentario | Confirmada |

**Alcance de la vista del profesor (26 nov):** es solo para nuestras pruebas. El profesor ya aprueba y lleva el registro de horas en su propia aplicación, así que lo que se entrega y se fusiona con su proyecto son las pantallas del estudiante. Para M7 queda pendiente decidir cómo se apaga esta vista al instalar el módulo y cómo llegan los datos del estudiante a la aplicación del profesor.

## Pre-coding del ajuste visual (extra, entre M6 y M7)

Antes de M7 se cambia el diseño visual de todo el módulo. Los cambios concretos los define el usuario en otro chat; esta sección fija el alcance, las reglas para no romper nada y cuándo se da por terminado. Es solo apariencia: no cambian reglas, rutas, nombres de campos ni lógica.

### Alcance

| Se puede cambiar | No se toca |
| --- | --- |
| Colores, tipografías, espacios, bordes, sombras y modo oscuro | Reglas R1 a R13 y su lógica en controladores, requests y modelos |
| El CSS de `partials/estilos.blade.php` y los estilos en línea de las vistas | Migraciones y tablas |
| La estructura HTML de presentación: marco, menú lateral, tarjetas, tablas, botones | Nombres de rutas (`sse.*`) y nombres de campos (`name=`) de los formularios |
| La disposición en celular y en computadora | Los `id` y `data-*` que usan los scripts, salvo que se cambien juntos |
| Textos de apoyo, solo si el diseño lo pide | Los mensajes de validación que las pruebas esperan, salvo que se actualice la prueba en el mismo cambio |

Aplica a todas las pantallas: ingreso, Mi avance, Proyecto de trabajo, Registro diario, Finalización, Reglas, "sin perfil" y, con menos prioridad, las dos del profesor (solo para pruebas).

### Cómo está hecho hoy

- **Un solo CSS** de 170 líneas en `partials/estilos.blade.php`, que cada pantalla incluye al final. Los colores y las tipografías son variables en `:root`, con modo oscuro definido por `prefers-color-scheme` y por `data-theme`.
- **Idea actual:** "cuaderno de control", con papel frío, tinta azul como único acento y cada pantalla rotulada con el código de su formulario. Tipografías Archivo, IBM Plex Sans e IBM Plex Mono, desde Google Fonts.
- **Estructura:** `partials/marco.blade.php` (menú lateral + contenido) y secciones `.hoja` dentro de `.pila`. Hay un solo punto de corte para celular, `860px`.
- **78 estilos en línea** repartidos en las vistas (los más cargados: ficha del profesor 26, proyecto 14, revisión 12).
- **Cinco scripts** dependen de clases, ids o `data-*`: aviso de fecha, registro, proyecto, finalización y los formularios de decisión.
- **Unas 45 aserciones de pruebas** miran textos visibles de las pantallas.
- **Riesgo para la fusión:** el CSS define reglas globales (`html, body`, `h1`, `a`, `input`, `table`, `p`). Con la plantilla del profesor afectarían toda su página.

### Reglas para no romper nada

1. Rama `ajuste-visual`, creada desde `main` después de unir M6.
2. `php artisan test` al terminar cada grupo de pantallas: deben seguir pasando las 87 pruebas.
3. Sin dependencias nuevas: nada de Vite, Tailwind, Vue ni Livewire. El módulo sigue siendo Blade con CSS propio, para que se acople a lo que use el profesor.
4. Cada pantalla se revisa en computadora, en celular (unos 380 px de ancho), con buen contraste y foco visible.
5. Si un cambio de diseño obliga a cambiar un texto que una prueba busca, se actualiza la prueba en el mismo commit.
6. Los cambios se hacen por pasos (estilos base, marco, pantallas del estudiante, pantallas del profesor) y cada paso se prueba en el navegador antes del siguiente.
7. Claude escribe el código y el usuario prueba en el navegador y pega capturas o errores completos.

### Decisiones (confirmadas el 26 nov)

| Tema | Decisión | Estado |
| --- | --- | --- |
| Estilo visual | Como el portal estudiantil de ITCA: blanco, rojo, grises y negro; bordes rectos y sencillos; nada de pastel | Confirmado |
| Menú | Se queda el menú lateral, con los colores nuevos | Confirmado |
| Modo oscuro | Se quita: solo modo claro, como el portal | Confirmado |
| Color de enlaces | Rojo del portal | Confirmado |
| Aislar el CSS en un contenedor propio del módulo | Sí, bajo `.sse`, para que no afecte la página del profesor al fusionar | Confirmado |
| Estilos en línea | Pasar los 78 a clases del CSS, así el diseño vive en un solo lugar | Confirmado |
| Dónde vive el CSS | Seguir en un parcial de Blade (sin compilar nada) | Confirmado |

**Diseño acordado** (colores tomados de capturas del portal)

| Pieza | Cómo queda |
| --- | --- |
| Colores | Fondo blanco; rojo `#a80012` como único acento (botón principal, enlaces, menú activo); grises `#dddddd` (bordes), `#f5f5f5` (encabezados), `#e7e7e7`; texto negro o gris muy oscuro |
| Letra | Arial/Helvetica del sistema; se quitan las fuentes de Google |
| Menú lateral | Fondo blanco con borde gris; opción activa marcada en rojo, sin esquinas redondeadas |
| Tarjetas (`.hoja`) | Borde de 1 px, esquinas rectas (0–2 px), encabezado gris con línea abajo |
| Tablas | Bordes en todas las celdas, encabezado gris con negrita pequeña; columna destacada en crema `#fcf8e3` |
| Estados | Etiquetas rectangulares de color sólido con texto blanco (verde, ámbar, rojo) |
| Botones | Principal rojo sólido; secundario blanco con borde gris |
| Avisos (`.nota`) | Borde izquierdo de color sólido, fondo blanco o gris claro, sin pastel |

**Orden de trabajo** (`php artisan test` y revisión en el navegador al terminar cada paso)

1. Base: `estilos.blade.php` (colores, letra, tarjetas, tablas, botones, etiquetas, sin modo oscuro, todo bajo `.sse`) y `layouts/modulo.blade.php` (sin Google Fonts).
2. Marco: `marco.blade.php` (menú lateral con el estilo nuevo y el contenedor `.sse`).
3. Pantallas del estudiante: ingreso, sin perfil, Mi avance, Proyecto, Registro, Finalización, Reglas y los parciales `campo`, `aviso-fecha`, `dias-no-habiles`; sus estilos en línea pasan a clases.
4. Pantallas del profesor: `revision`, `revision-estudiante`, `resolver`; sus estilos en línea pasan a clases.

**Terminado cuando:** las 87 pruebas pasan, cada pantalla se ve bien en computadora y celular, el usuario aprobó cada una en el navegador, y no cambió ninguna ruta, campo ni regla. Después se actualiza el archivo de contexto, se une a `main` y se pasa a M7.

**Resultado (28 nov):** terminado. Las 87 pruebas pasan y el usuario aprobó las pantallas en computadora y celular. Quedan solo 7 estilos en línea, todos de anchos que salen de los datos. Commits `10b2d7a`, `99b352f`, `6e3b62e` y `8dc6b4a` en la rama `ajuste-visual`; falta unirla a `main`. El paso 2 (marco) quedó hecho junto con el paso 1.

### Plan de archivos y orden (26 nov, rama `ajuste-visual`)

El orden va de lo que todo comparte a lo más específico, para que cada paso se pruebe antes del siguiente. Los cambios visuales concretos que pide el usuario aún no están definidos: este plan fija el orden y se ajusta cuando los dé.

1. **Base de estilos.** `partials/estilos.blade.php` (170 líneas): meter las reglas globales (`html, body`, `h1-h3`, `a`, `p`, `input/select/textarea`, `table`, `th/td`) bajo un contenedor propio `.sse`, ordenar las variables de `:root` y centralizar el modo oscuro. Después `layouts/modulo.blade.php` (16 líneas): pone la clase en el cuerpo con la plantilla propia. Luego `php artisan test`.
2. **Marco.** `partials/marco.blade.php` (50 líneas): menú lateral, contenedor `.sse` y punto de corte de celular. Luego `php artisan test`.
3. **Pantallas cortas del estudiante.** `ingreso`, `sin-perfil`, `panel` (Mi avance, el modelo de las demás). 10 estilos en línea pasan a clases. Luego `php artisan test`.
4. **Formularios del estudiante.** `partials/campo`, `proyecto` (14 estilos en línea), `registro` (8) y `finalizacion` (2). Aquí viven los scripts: no se renombran clases, `id` ni `data-*` de `aviso-fecha`, `proyecto`, `registro` y `finalizacion` sin cambiarlos juntos. Luego `php artisan test`.
5. **Reglas.** `reglas` (5 estilos en línea) y `partials/dias-no-habiles`. Luego `php artisan test`.
6. **Pantallas del profesor** (menor prioridad). `revision` (12), `revision-estudiante` (26), `partials/resolver` (1) y `resolver-script`. Luego `php artisan test`.
7. **Cierre.** Revisión final en computadora, celular (unos 380 px) y modo oscuro; actualizar `CONTEXTO-PARA-CLAUDE.md`; unir a `main`.

No cambian: controladores, requests, modelos, rutas, migraciones, `name=` de los campos. Si un texto visible cambia y una prueba lo busca (unas 45 aserciones), la prueba se actualiza en el mismo commit. Un commit por paso.

### Decisiones para confirmar antes de programar

| # | Decisión | Recomendación | Estado |
| --- | --- | --- | --- |
| D1 | Aislar el CSS bajo un contenedor `.sse` | Sí: con la plantilla del profesor las reglas globales afectarían toda su página | Por confirmar |
| D2 | Los 78 estilos en línea | Pasarlos a clases del CSS, pantalla por pantalla, dentro de cada paso | Por confirmar |
| D3 | Dónde vive el CSS | Seguir en el parcial de Blade, sin compilar nada | Por confirmar |
| D4 | Tipografías (Archivo, IBM Plex Sans y Mono desde Google Fonts) | Decidir según los cambios visuales que pida el usuario; si se quedan, no se agrega nada | Por definir |
| D5 | Puntos de corte de celular | Mantener 860 px y agregar uno cerca de 480 px solo si el diseño lo pide | Por confirmar |
| D6 | Modo oscuro | Mantenerlo y probarlo en cada paso; quitar la definición duplicada (`prefers-color-scheme` y `data-theme`) solo si el usuario no usará `data-theme` | Por confirmar |
| D7 | Cambios visuales concretos | Los da el usuario; con ellos se ajusta el orden y se confirma el paso 1 | Pendiente |

## Pre-coding de M7 · Pruebas finales y entrega

M7 comprueba que el módulo funciona con MySQL, lo deja listo para instalarse en la aplicación del profesor y escribe la documentación. No cambia reglas, nombres de rutas, campos ni migraciones. Los únicos cambios de código son los que se confirmen en la tabla de decisiones. Rama `m7-entrega`, creada desde `main` (la rama `ajuste-visual` ya está unida y subida; comprobado el 28 nov).

### 1. Qué se prueba con MySQL

Las 87 pruebas corren hoy en SQLite, que es más permisivo que MySQL. En esta computadora hay MySQL 8.4.3 (Laragon) y MariaDB 10.4.32 (XAMPP). Se usan dos bases separadas, porque las pruebas automáticas **borran** la base que usan: `sse_pruebas` (pruebas automáticas) y `sse_host` (navegador).

| Qué | Por qué puede fallar en MySQL | Cómo se comprueba |
| --- | --- | --- |
| Migraciones | Límites de índices y nombres, llaves foráneas | `migrate`, `migrate:rollback`, `migrate` otra vez |
| Datos de prueba y `sse:periodos` | Fechas y datos repetidos | Correr cada uno dos veces: sin errores y con los mismos conteos |
| Las 87 pruebas | Tipos distintos (`SUM` devuelve texto), agrupaciones estrictas (`Resumen`, totales de la revisión) | `php artisan test` apuntando a `sse_pruebas` |
| Textos largos | SQLite ignora el tamaño de las columnas; MySQL lo rechaza con error 500 | Comparar cada `max:` de los Requests con el tamaño de su columna y probar el máximo en el navegador |
| Tildes, ñ y búsqueda | La búsqueda con `like` se comporta distinto según la colación | Guardar "La Unión" y nombres con ñ; buscar con y sin tilde |
| Doble envío (R2) | `lockForUpdate` solo bloquea de verdad en MySQL | Dos envíos al mismo tiempo no pasan de 8 h en un día |
| Fecha de hoy (R4) | La zona horaria de MySQL puede no ser la de la app | Registrar hoy y mañana |

**Recorrido en el navegador:** con 250042 el proyecto está enviado; el coordinador lo aprueba; el estudiante registra horas generales y ambientales con fotos; el coordinador aprueba, no aprueba y aprueba en lote; con 249876 se envía la hoja de finalización, se devuelve, se corrige y se aprueba. Se repite en celular (unos 380 px) lo que hace el estudiante.

Si algo falla en MySQL, se anota aquí y se avisa antes de corregirlo. Si hace falta cambiar una columna, va en una migración nueva.

### 2. Qué lleva la guía de instalación

Archivo `packages/itca/horas-sociales/INSTALACION.md`, dentro del paquete para que viaje con él. Está escrita para el profesor o alguien que no hizo el proyecto.

1. **Requisitos:** PHP 8.3+ y sus extensiones, Laravel 13 (el paquete admite 12, pero no se ha probado), MySQL, y un modelo de usuario con inicio de sesión ya funcionando.
2. **Antes de empezar:** respaldar la base de datos.
3. **Copiar e instalar:** la carpeta, el repositorio `path` en `composer.json` y `composer require`.
4. **Configurar:** publicar el config y tabla con cada opción y su variable de `.env` (carnet, rol, roles de profesor, modelo de usuario, plantilla y sección, prefijo, zona horaria, disco de fotos, vista del profesor).
5. **Qué hacer si no hay columna de carnet o de rol**, y cómo definir el permiso `sse-revisar` propio.
6. **Base de datos:** `migrate` y `sse:periodos` (una vez al año), y cómo agregar un periodo no hábil manual.
7. **Fotos:** disco privado (sin `storage:link`), límites de PHP e incluir `storage/app/private` en los respaldos.
8. **Lo que NO se hace en producción:** `SSE_LOGIN_PRUEBA` y los datos de prueba (crean cuentas con contraseña conocida).
9. **Conexión con la aplicación del profesor:** el contrato de datos del punto 5.
10. **Comprobar que quedó bien:** lista corta de pantallas y resultado esperado.
11. **Problemas comunes, actualizar y desinstalar.**

### 3. Qué lleva cada README

| Archivo | Para quién | Contenido |
| --- | --- | --- |
| `README.md` (raíz) | Quien abre el repositorio | Qué es, pantallas, reglas, cómo levantar el proyecto de pruebas (SQLite o MySQL), cuentas de prueba, cómo correr las pruebas y enlaces. Se quita todo el reparto "Persona A / Persona B" y el flujo de equipo |
| `packages/itca/horas-sociales/README.md` | Quien recibe el módulo | Qué hace, requisitos, estructura, tablas, estados, reglas R1 a R13, qué queda en papel, limitaciones conocidas y enlace a `INSTALACION.md` |

### 4. Cómo se apaga la vista de revisión (M6)

Se agrega una opción al config del módulo: `vista_profesor`, con la variable `SSE_VISTA_PROFESOR`.

| | Encendida (pruebas) | Apagada (instalado) |
| --- | --- | --- |
| Rutas `sse.revision*` | Como hoy | No se registran (404) |
| Profesor que entra al módulo | Va a Revisión | Ve un aviso sin enlace: la revisión se hace en su aplicación |
| Menú del profesor | Revisión y Reglas | Solo Reglas |
| Permiso `sse-revisar` y fotos | Como hoy | Se quedan: el profesor puede abrir las fotos y ver Reglas |
| Estudiante | Como hoy | Sin cambios |

**No basta con quitar las rutas:** `sin-perfil.blade.php` enlaza a `sse.revision` y el profesor vería un error 500. También `marco.blade.php` mostraría "Revisión de horas · pendiente". Hay que cambiar esas dos vistas. Se agregan pruebas con la opción apagada; las 87 actuales corren con ella encendida (`phpunit.xml`, `.env` y `.env.example`).

### 5. Cómo la aplicación del profesor lee y aprueba

Con la vista apagada, **su aplicación tiene que escribir las aprobaciones**. Si no, ningún proyecto pasa a `aprobado` y R1 impide registrar horas. Mientras no esté adaptada, se puede dejar la vista encendida.

La propuesta es que comparta la misma base de datos: lee las tablas `sse_` (o usa los modelos del paquete) y al resolver escribe `estado`, `comentario_coordinador`, `resuelto_at` y `resuelto_por`. La guía incluye las condiciones que hoy cuida nuestra vista y que su aplicación tendría que respetar:

| Qué resuelve | Estados que escribe | Condiciones |
| --- | --- | --- |
| Proyecto `enviado` | `aprobado`, `rechazado` | Comentario si no aprueba |
| Registro `pendiente` | `aprobado`, `rechazado` | Comentario si no aprueba. Cambiar una decisión solo si el registro diario no está cerrado (R13). Al volver a aprobar uno rechazado, revisar R2 |
| Finalización `enviado` | `aprobado`, `rechazado` | Sin horas pendientes y con la fecha igual al último día con horas (R8). Comentario si la devuelve |

### Resultados con MySQL

**Paso 1 (28 nov), MySQL 8.4.3 de Laragon en modo estricto:** `migrate`, `migrate:rollback` y `migrate` sin errores. El seeder y `sse:periodos`, corridos dos veces cada uno, dejan los mismos conteos (4 usuarios, 3 estudiantes, 3 proyectos, 6 objetivos, 9 horarios, 51 registros, 393 horas y 42 periodos). Las tildes se guardan bien. Las 87 pruebas pasan en MySQL (`php artisan test --configuration=phpunit.mysql.xml`) y en SQLite.

**Paso 2 (28 nov):** se probó con scripts temporales, fuera del proyecto. No hubo que cambiar código ni migraciones.

| Prueba | Resultado en MySQL |
| --- | --- |
| Textos con el máximo de letras (con ñ, tildes y emoji) | Proyecto, registro, comentario del profesor y finalización se guardan. Un nombre de foto de más de 255 letras se recorta sin error |
| Una letra de más (proyecto) | Muestra el mensaje junto al campo, sin error 500. En los demás formularios se comparó cada `max:` con su columna y coinciden |
| Fechas raras en un borrador | Ninguna da error 500 |
| Búsqueda del profesor | No distingue mayúsculas, tildes ni ñ: `nunez` encuentra a "José Núñez", y `peña` encuentra "Peña" y "Pena". Se deja así |
| Doble envío (R2) | 3 rondas de 8 envíos simultáneos de 5 h: en cada una se guardó 1 y R2 rechazó 7. Con el estudiante bloqueado por otra transacción, el envío espera |
| Fecha de hoy (R4) | Se calcula en PHP con la hora de El Salvador; hoy se acepta y la prueba de las 7:00 p. m. pasa en MySQL |

**Para la guía:** la columna `sse_estudiantes.carnet` admite 20 letras. Si el usuario de la aplicación del profesor tiene un carnet más largo, MySQL responde con error 500 (SQLite no lo notaba). Los carnets de prueba tienen 6 cifras; la guía lo pondrá como requisito.

El `.env` local quedó apuntando a `sse_host` (la copia anterior está en `.env.backup`). `php artisan test` sigue usando SQLite en memoria y no toca esa base.

**Paso 3 (28 nov):** se agregó `vista_profesor` (`SSE_VISTA_PROFESOR`), apagada por defecto, como describe el punto 4. `VistaProfesorApagadaTest` suma 9 pruebas (96 en total, en SQLite y MySQL): valor por defecto, rutas, aviso y menú del profesor, pantallas del estudiante y fotos de evidencia. **Para la guía:** si la aplicación usa `config:cache` o `route:cache`, hay que regenerarlas al cambiar la variable.

**Paso 4 (28 nov):** D5: `DatosDePruebaSeeder` se detiene sin `SSE_LOGIN_PRUEBA=true`, antes de escribir nada. D6: con la hoja de finalización enviada o aprobada el proyecto no se reabre.

**D9 (confirmada el 28 nov, tras la revisión de D6):** cerrar los otros caminos que permitían saltarse D6. Guardar el proyecto, la hoja y el registro diario leen y revisan los datos **después** de bloquear al estudiante (`Estudiante::bloquear()`): el proyecto no se guarda con la hoja enviada, y ni la hoja ni un registro entran si el proyecto dejó de estar aprobado. Al reabrir se bloquea además la fila del proyecto, para no borrar un rechazo del profesor. `ProteccionesEntregaTest` suma 12 casos (108 en total, en SQLite y MySQL), y en MySQL se probó con dos conexiones: guardar proyecto, hoja, registro y reabrir esperan el bloqueo y rechazan con su mensaje.

**Limitación conocida:** eliminar un registro (`RegistroController::borrar`) revisa R13 sin bloquear al estudiante. Si la hoja se envía justo en ese instante, podría borrarse el último día y la fecha de la hoja dejaría de coincidir (R8); el profesor no podría aprobarla y tendría que devolverla.

**Paso 5 (28 nov):** recorrido completo en el navegador sobre MySQL, hecho por el usuario desde datos recién generados. Se comprobó además en la base lo que quedó guardado.

| Pantalla | Probado |
| --- | --- |
| Proyecto | Aviso de día no hábil, enviar, aprobar, reabrir un aprobado y volver a aprobar |
| Registro diario | Fechas anteriores al inicio y futuras, límite de 8 h, medio ambiente sin y con foto, eliminar |
| Aprobaciones | No aprobar con comentario obligatorio, aprobar en lote, 403 para el estudiante, R2 al cambiar una decisión |
| Finalización | R8, enviar con horas en revisión, cierre del registro y del proyecto, devolver, corregir y aprobar (288 de 300 h) |
| Celular (simulado a 380 px) | Pantallas del estudiante y un registro con foto |

El usuario no reportó fallos y `storage/logs` no tiene errores de la aplicación de ese día. En el recorrido, el proyecto de prueba de 250042 trae la fecha de inicio en el futuro: hay que cambiarla antes de registrar horas (es un dato del seeder, no un fallo).

**Para la guía (fotos):** las carpetas de fotos se nombran con los números de estudiante y de registro, y al eliminar un registro se borra su carpeta completa. Si la base se reinicia, o dos bases comparten el mismo disco, un registro nuevo puede repetir esos números y su borrado eliminaría fotos de la otra. Pasó en el proyecto de pruebas (SQLite y MySQL comparten `storage/app/private`) y la foto se restauró desde una copia. La guía debe decir: una sola base por disco de fotos, y respaldar o restaurar base y fotos juntas.

**Paso 6 (28 nov):** se escribieron `packages/itca/horas-sociales/INSTALACION.md` (los 11 apartados del punto 2) y los dos README; el principal ya no trae el reparto entre dos personas. Probado en MySQL (`sse_pruebas`): el seeder y el periodo manual de la guía funcionan en Git Bash y PowerShell, y `migrate:reset --path=packages/itca/horas-sociales/database/migrations` quita solo las 8 tablas del módulo (las demás y sus usuarios quedan) y permite reinstalar. **Falta comprobar en el paso 7:** la instalación completa desde cero, que un `Gate sse-revisar` definido por la aplicación se imponga al del módulo, la plantilla ajena y la desinstalación.

**Paso 7 (2 dic):** ensayo de instalación siguiendo solo la guía, en un Laravel 13.45 nuevo fuera del repositorio, con MySQL (`sse_ensayo`), login propio y una migración propia para `carnet` y `rol` (apartado 5, opción 2). Resultados:

- Apartados 3, 4, 6 y 8 funcionaron tal cual: 11 rutas sin `sse.revision*`, 8 tablas, periodos 2026-2027 e ingreso de prueba apagado. Sin sesión, el módulo manda al `login` de la aplicación.
- De punta a punta (probado por el usuario en el navegador): proyecto enviado, aprobado como lo haría la aplicación del profesor (apartado 9.4, con bloqueo de fila), horas con foto registradas y aprobadas en lote. Las pantallas coinciden con la tabla del apartado 10.
- **Gate propio:** con el profesor en rol `docente` (fuera de `roles_profesor`), un `Gate::define('sse-revisar')` por correo en `AppServiceProvider` reemplaza al del módulo. Se corrigió el comentario del proveedor: el del módulo sí se registra, pero la aplicación arranca después y lo reemplaza.
- **Plantilla ajena:** se filtraban el borde de las tablas y el subrayado de los enlaces. Se fijaron `border:0` en `.sse table` y `text-decoration:underline` en `.sse a` (revisado en el ensayo y en el proyecto de pruebas). Botones, títulos y campos no se afectaron. El módulo no tiene botón "Salir" fuera del ingreso de prueba: lo pone la plantilla de la aplicación (anotado en el apartado 4e).
- **Desinstalar y reinstalar:** `migrate:reset --path` quitó solo las 8 tablas; usuarios y migración propia quedaron. Sin el paquete, la aplicación sigue funcionando (`/horas-sociales` da 404). Al reinstalar, las tablas vuelven vacías, pero las fotos viejas quedan en las mismas carpetas que usarían los registros nuevos: la guía ahora pide mover o borrar `sse-evidencias` antes de reinstalar (apartado 11.3).
- **No se hizo:** que un compañero siga la guía.

### Orden de trabajo

Cada paso termina con `php artisan test`; el usuario revisa en el navegador antes de cada commit.

1. Preparar MySQL, correr migraciones, datos de prueba y las 87 pruebas.
2. Revisar textos largos, búsqueda y doble envío; corregir lo que aparezca.
3. Opción para apagar la vista del profesor, con sus pruebas.
4. Otros cambios confirmados en la tabla de decisiones.
5. Recorrido completo en el navegador, en computadora y celular, sobre MySQL.
6. `INSTALACION.md` y los dos README.
7. Ensayo de instalación siguiendo la guía en un Laravel nuevo, fuera de este repositorio.
8. Actualizar `CONTEXTO-PARA-CLAUDE.md`, marcar M7 y unir a `main`.

**Terminado cuando:** las pruebas pasan en SQLite y en MySQL, el recorrido completo funciona sobre MySQL en computadora y celular, y la guía permite instalar el módulo en un Laravel limpio sin pasos que no estén escritos.

### Decisiones de M7

Confirmadas por el usuario el 28 de noviembre de 2026, todas con la opción recomendada.


| # | Decisión | Recomendación | Estado |
| --- | --- | --- | --- |
| D1 | Con qué base se prueba | MySQL 8.4.3 de Laragon, porque el profesor usa MySQL (conviene preguntarle su versión) | Confirmada |
| D2 | Cómo correr las pruebas en MySQL | Un archivo nuevo `phpunit.mysql.xml` contra `sse_pruebas`; `phpunit.xml` sigue en SQLite | Confirmada |
| D3 | Apagar la vista del profesor | La opción del punto 4, **apagada por defecto** para que al instalar no se publique sin querer | Confirmada |
| D4 | Conexión con la aplicación del profesor | Misma base de datos y contrato escrito en la guía, sin programar API ni exportación | Confirmada |
| D5 | Proteger los datos de prueba | Que `DatosDePruebaSeeder` se niegue a correr sin `SSE_LOGIN_PRUEBA=true` | Confirmada |
| D6 | Hueco conocido de M5: "Editar y volver a enviar" del proyecto funciona con la hoja de finalización enviada | Corregirlo en M7 con un control en `ProyectoController::reabrir` y su prueba (toca lógica: bloquearlo con la hoja enviada o aprobada) | Confirmada |
| D7 | Dónde va la guía | `INSTALACION.md` aparte, dentro del paquete | Confirmada |
| D8 | Cómo se prueba la guía | Ensayo en un Laravel 13 nuevo; si se puede, que además la siga un compañero | Confirmada |

## Módulos de desarrollo

Ocho módulos más un ajuste visual extra (MV, entre M6 y M7), en este orden porque cada uno usa lo del anterior. Cada módulo se hace en un chat nuevo y se marca aquí al terminar. "Terminado" significa que lo probaste en tu navegador, no solo que el código existe.

- [x] **M0 · Preparación del proyecto** Proyecto Laravel 13 de pruebas con MySQL, repositorio Git, paquete vacío conectado con Composer, configuración e ingreso de prueba. Terminado cuando: entras con un usuario de prueba y ves una página del módulo en `/horas-sociales`.
- [x] **M1 · Base de datos** Las siete migraciones, los modelos con sus relaciones, el calendario salvadoreño, el comando `sse:periodos` y los datos de prueba. Terminado cuando: `migrate` y el seeder corren dos veces sin errores y los conteos coinciden.
- [x] **M2 · Plantilla y panel "Mi avance"** Estilos del prototipo, menú lateral, panel con horas aprobadas, en revisión, faltantes y de medio ambiente, y últimos registros. Terminado cuando: las cifras de los tres estudiantes de prueba cuadran con sus datos y el panel se ve bien en celular.
- [x] **M3 · Proyecto de trabajo (FBSSE-001)** Las cinco secciones del formulario, guardar borrador, enviar, editar y volver a enviar. Aplica R5 y R10. Terminado cuando: un proyecto pasa por borrador, enviado y de vuelta a borrador sin perder datos.
- [x] **M4 · Registro diario (FBSSE-002)** Formulario con fotos de evidencia, pestañas general y medio ambiente, columna "Hoja · fila" y eliminar registros no aprobados. Aplica R1 a R5, R7 y R11, con pruebas automáticas. Terminado cuando: cada regla rechaza su caso con un mensaje claro y acepta el caso válido.
- [x] **M5 · Finalización (FBSSE-003) y pantalla de Reglas** Hoja de finalización con R8 y R9, cierre del registro (R13) y la pantalla de Reglas con los días no hábiles del año. Terminado cuando: no se puede enviar con una fecha distinta al último registro y la fecha límite se calcula bien. Hecho el 25 nov: 27 pruebas nuevas (69 en total) y probado en el navegador.
- [x] **M6 · Vista del profesor** Aprobar o rechazar proyectos, horas y finalizaciones con comentario, y tabla de avance por estudiante. Aplica R12. Terminado cuando: lo que aprueba el profesor cambia el panel del estudiante, y un estudiante no puede entrar a esa vista. Hecho el 26 nov: probado en el navegador. Es una pantalla para pruebas: el profesor aprueba y lleva el registro desde su propia aplicación.
- [x] **MV · Ajuste visual (extra, antes de M7)** Cambio del diseño visual de todo el módulo, sin tocar reglas, rutas ni campos. Se hace en otro chat, en la rama `ajuste-visual`. Terminado cuando: las 87 pruebas pasan y el usuario aprobó cada pantalla en computadora y celular (sin modo oscuro, como el portal).
- [x] **M7 · Pruebas finales y entrega** Recorrido completo en MySQL, revisión en celular, guía de instalación para el profesor y README. Terminado cuando: alguien que no hizo el proyecto lo instala con la guía. Hecho el 2 dic: 108 pruebas en SQLite y MySQL, recorrido en el navegador sobre MySQL (computadora y celular), guía ensayada en un Laravel 13.45 nuevo, y revisión final con sus arreglos. **Falta**, si se puede (D8), que un compañero siga la guía; el ensayo lo hicimos nosotros.

**Reparto en la semana**, si la entrega es el sábado o el domingo:

| Día | Módulos |
| --- | --- |
| Jueves 19 | Pre-coding (este documento) |
| Viernes 20 | M0 y M1 |
| Sábado 21 | M2 y M3 |
| Domingo 22 | M4 |
| Lunes 23 | M5 y M6 |
| Martes 24 | M7 |

M4 es el más pesado porque concentra casi todas las reglas; por eso va solo. Si la entrega es antes del martes, M7 se junta con M6 y la guía del profesor se reduce a lo esencial.

**Pregunta abierta:** ¿qué día exacto es la entrega?

## Cómo trabajar cada módulo

Cada chat empieza leyendo este documento, así no hay que repetir el contexto. Al terminar, el módulo se marca arriba y se sube a Git.

**Mensaje para abrir cada chat nuevo** (cambia el número y el nombre del módulo):

```
Vamos a hacer el M3 · Proyecto de trabajo del proyecto de horas sociales.
Lee primero el pre-coding: https://claude.ai/artifact/7b3B7f4BKwuwZg9887mLoP
El proyecto está en C:\Users\USER\Documents\Proyecto horas sociales
```

Abre ese chat en la aplicación de escritorio y conecta la carpeta del proyecto, para que pueda leer y escribir los archivos.

**Quién hace qué:**

- **Claude** escribe el código en la carpeta del proyecto y revisa la sintaxis. No puede ejecutar Composer ni Laravel desde su espacio de trabajo.
- **Tú** ejecutas los comandos (`composer`, `php artisan`), pruebas en el navegador y pegas cualquier error completo.

**Ciclo de cada módulo:**

1. Crear una rama con el nombre del módulo: `git checkout -b m3-proyecto`.
2. Construir el módulo y probarlo contra su criterio de "terminado".
3. Guardar y subir: `git add .`, `git commit -m "M3: proyecto de trabajo"`, `git push`.
4. Unir a `main` y marcar el módulo aquí.

**Reglas para no romper lo hecho:**

- Una migración que ya está en `main` no se edita. Si falta una columna, se crea una migración nueva.
- Cualquier cambio de diseño o de regla se anota primero en este documento y después se programa.
- Usar comandos de Git Bash o PowerShell 7. Windows PowerShell 5 guarda con otra codificación al usar `>>` y daña archivos como `.env`.
