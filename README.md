# Horas sociales ITCA-FEPADE

Repositorio: https://github.com/leem-lecter/horassociales

Este proyecto es un **Laravel 13 de pruebas**. Aloja el módulo de Composer
`packages/itca/horas-sociales`, que es el Servicio Social Estudiantil (SSE) de ITCA-FEPADE.
El estudiante registra su servicio social en la web y el profesor lo aprueba.

**Lo que se entrega** es solo la carpeta `packages/itca/horas-sociales`. El resto del proyecto es Laravel
sin cambios y sirve para probar el módulo. El módulo se instala después en la aplicación Laravel + MySQL del profesor.

- Guía de instalación para la aplicación del profesor: [packages/itca/horas-sociales/INSTALACION.md](packages/itca/horas-sociales/INSTALACION.md)
- README del módulo: [packages/itca/horas-sociales/README.md](packages/itca/horas-sociales/README.md)

## Pantallas

| Pantalla | Quién | Ruta |
| --- | --- | --- |
| Mi avance (horas aprobadas, en revisión y faltantes) | Estudiante | `/horas-sociales` |
| Proyecto de trabajo (FBSSE-001) | Estudiante | `/horas-sociales/proyecto` |
| Registro diario (FBSSE-002), con fotos de medio ambiente | Estudiante | `/horas-sociales/registro` |
| Finalización (FBSSE-003) | Estudiante | `/horas-sociales/finalizacion` |
| Reglas y días no hábiles | Estudiante y profesor | `/horas-sociales/reglas` |
| Revisión de horas (solo pruebas) | Profesor | `/horas-sociales/revision` |

Las reglas de negocio (R1 a R13) están en el README del módulo.

## Requisitos

- PHP 8.3 o más nuevo, con Composer.
- Git.
- Para MySQL: MySQL 8.x (probado con MySQL 8.4.3, por ejemplo con Laragon).
- Los comandos funcionan en Git Bash y en PowerShell.

## Instalación del proyecto de pruebas

```bash
git clone https://github.com/leem-lecter/horassociales.git
cd horassociales
composer install
cp .env.example .env
php artisan key:generate
```

Abrir `.env` y revisar que tenga estas líneas. `.env.example` ya las trae:

```env
SSE_LOGIN_PRUEBA=true
SSE_VISTA_PROFESOR=true
```

- `SSE_LOGIN_PRUEBA=true` activa el ingreso de prueba y los datos de prueba. **Solo para este proyecto de pruebas.**
  Sin esta línea, el seeder se niega a correr.
- `SSE_VISTA_PROFESOR=true` enciende la pantalla de Revisión del módulo. En el módulo viene apagada por defecto.

## Base de datos: SQLite o MySQL

### Opción A: SQLite (la más sencilla)

En `.env` debe quedar:

```env
DB_CONNECTION=sqlite
```

El archivo `database/database.sqlite` no viene en el repositorio. Cuando `migrate` pregunte si se quiere crear,
responder `yes`.

### Opción B: MySQL

Se usan dos bases separadas:

- `sse_host`: la que usa el navegador. Se le pueden cargar datos de prueba.
- `sse_pruebas`: la que usan las pruebas automáticas. **Las pruebas borran esta base** cada vez que corren.
  Nunca se deben poner datos reales en `sse_pruebas`.

**1. Crear las bases** (con MySQL encendido):

```bash
mysql -u root -e "CREATE DATABASE IF NOT EXISTS sse_host CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci; CREATE DATABASE IF NOT EXISTS sse_pruebas CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
```

Si la terminal no reconoce `mysql`, se puede usar la terminal de Laragon o un programa como HeidiSQL para crear las dos bases
con `utf8mb4`.

**2. En `.env`** poner estas líneas (la contraseña depende del MySQL instalado; en Laragon suele estar vacía):

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=sse_host
DB_USERNAME=root
DB_PASSWORD=
```

**3.** Si se cambió `.env`, limpiar la configuración:

```bash
php artisan config:clear
```

## Crear las tablas y cargar datos de prueba

Con SQLite o MySQL ya configurados:

```bash
php artisan migrate
php artisan sse:periodos
php artisan db:seed --class='Itca\HorasSociales\Database\Seeders\DatosDePruebaSeeder'
php artisan serve
```

Abrir http://127.0.0.1:8000/horas-sociales

El seeder crea estas cuentas. La contraseña es **`demo1234`** para todas:

| Usuario | Contraseña | Qué es |
| --- | --- | --- |
| `251234` | `demo1234` | Estudiante técnico con proyecto aprobado, horas aprobadas, en revisión y una no aprobada |
| `250042` | `demo1234` | Estudiante de ingeniería con el proyecto enviado, esperando aprobación |
| `249876` | `demo1234` | Estudiante a punto de terminar |
| `248765` | `demo1234` | Estudiante con un proyecto finalizado y un segundo proyecto en curso |
| `149525` | `demo1234` | Estudiante en blanco, sin proyectos ni horas |
| `coordinador` | `demo1234` | Profesor |

Si se ejecuta `db:seed` dos veces, los datos se actualizan sin duplicarse. Para empezar de cero, ejecutar
`php artisan migrate:fresh` y luego volver a correr los comandos de arriba.

## Pruebas automáticas

**Con SQLite** (rápido, la base está en memoria y no toca `sse_host` ni `sse_pruebas`):

```bash
php artisan test
```

**Con MySQL** (base `sse_pruebas`):

```bash
php artisan test --configuration=phpunit.mysql.xml
```

> **Aviso:** esta prueba **borra la base `sse_pruebas`**. Usarla solo con esa base.
> Si MySQL está apagado, la prueba parece colgada: no responde ni muestra error por un rato.
> Encender MySQL primero.

## Problemas comunes

| Síntoma | Causa | Solución |
| --- | --- | --- |
| `Route [login] not defined` | Falta `SSE_LOGIN_PRUEBA=true` en `.env` | Agregarla y ejecutar `php artisan config:clear` |
| Un cambio en `.env` no se nota | Configuración en caché | `php artisan config:clear` |
| `HorasSocialesServiceProvider.php: Failed to open stream` | El enlace de `vendor/itca/horas-sociales` se rompió al copiar o mover el proyecto | `rm -rf vendor/itca/horas-sociales` y luego `composer update itca/horas-sociales` |
| `composer update` cambia `composer.lock` solo por el nombre de la rama | Efecto de la instalación del paquete | `git restore composer.lock` |
| Git abre una pantalla negra con `~` | Git usa el editor Vim | Presionar `Esc`, escribir `:wq` y `Enter`. O cambiar el editor: `git config --global core.editor "nano"` |
| Una vista no se actualiza | Vistas en caché | `php artisan view:clear` |
| Error 500 al entrar un estudiante | Su carnet tiene más de 20 caracteres (MySQL lo rechaza) | Usar un carnet de 20 caracteres o menos |
| Las pruebas con MySQL parecen colgadas | MySQL está apagado | `Ctrl+C`, encender MySQL y volver a correrlas |

## Estructura de carpetas

```
horassociales/
├── packages/itca/horas-sociales/  EL MÓDULO. Lo único que se entrega
│   ├── INSTALACION.md             Guía para instalarlo en la aplicación del profesor
│   ├── README.md                  Qué hace, reglas, tablas y limitaciones
│   ├── config/                    Configuración del módulo
│   ├── database/                  Migraciones, seeders de días no hábiles y de datos de prueba
│   ├── resources/views/           Pantallas en Blade
│   ├── routes/                    Rutas del módulo
│   ├── src/                       Modelos, controladores, validaciones y comandos
│   └── tests/                     Pruebas automáticas del módulo
├── app/                           Laravel sin cambios
├── config/                        Configuración de Laravel del proyecto de pruebas
├── database/                      database.sqlite y migraciones propias de Laravel
├── docs/                          Prototipo HTML (las notas de trabajo quedan fuera de git)
├── public/                        Punto de entrada web
├── resources/                     Vistas de Laravel del proyecto de pruebas
├── routes/                        Rutas de Laravel del proyecto de pruebas
├── storage/app/private/           Fotos de evidencia (disco privado del módulo)
├── tests/                         Pruebas del proyecto de Laravel
├── phpunit.xml                    Pruebas con SQLite (php artisan test)
├── phpunit.mysql.xml              Pruebas con MySQL, base sse_pruebas
└── .env.example                   Plantilla de configuración
```

## Prototipo visual

Para ver cómo debe verse cada pantalla, abrir `docs/prototipo-horas-sociales.html` con doble clic.
