# GasAdmin — Inicialización del proyecto base

**Fecha:** 2026-06-16
**Estado:** Aprobado

## Contexto

Nuevo proyecto Laravel para TotalGas, llamado `gasadmin`, que vivirá en
`/var/www/gasadmin` junto a otros proyectos del servidor (`suppliersPortal`,
`hrms`, etc.). Esta fase cubre únicamente la base del proyecto: scaffold,
conexión a base de datos, autenticación mínima y plantilla AdminLTE. No
incluye funcionalidad de negocio.

## Stack y versiones

| Componente | Versión | Nota |
|---|---|---|
| Laravel | **13.15.0 exacto** (no `^13.0`) | Laravel 13.16.0 tiene una regresión confirmada: cualquier comando `php artisan` lanza `Exception: DevCommands should be registered in application code, not within vendor packages. Attempted to register command: server` y rompe la instalación (reproducido y verificado en este entorno; aislado por bisección entre 13.15.0 funcional y 13.16.0 roto). Se fija la versión exacta para evitar resolver el patch roto. Revisar en el futuro si Laravel publica un fix y se puede volver a `^13.0`. |
| PHP | 8.3.24 (ya instalado en el servidor) | |
| Composer | 2.8.10 (ya instalado) | |
| AdminLTE | 4.0.2 (paquete npm `admin-lte`) | Bootstrap 5 nativo. No existe aún versión estable del paquete Blade `jeroennoten/laravel-adminlte` para AdminLTE 4 (solo soporta AdminLTE 3 / Bootstrap 4), así que se integra a mano: assets crudos vía npm + Vite, layout Blade construido por nosotros. |
| Bootstrap | 5.3.x | Viene como peer-dependency de AdminLTE 4 (no se usa Tailwind en ningún archivo) |
| jQuery | 4.0.0 (npm `jquery`) | AdminLTE 4 ya no depende de jQuery; se agrega aparte, expuesta como `window.$`/`window.jQuery`, para uso futuro de la app (plugins tipo DataTables/Select2) |
| Auth | Laravel Breeze ^2.4 (stack Blade), recortado | Ver sección "Autenticación" |
| Base de datos | SQL Server (driver `sqlsrv` / `pdo_sqlsrv`, ya instalados en el servidor) | |

## Base de datos

Conexión verificada en vivo durante el brainstorming: login contra el servidor
SQL Server interno funciona, y la base de datos `gasadmin_db` existe (fue
creada/corregida por el usuario durante la sesión) y está vacía. Ver `.env`
local (no versionado) para las credenciales reales.

`.env`:
```
DB_CONNECTION=sqlsrv
DB_HOST=<redacted>
DB_PORT=1433
DB_DATABASE=gasadmin_db
DB_USERNAME=<redacted>
DB_PASSWORD=<redacted>

SESSION_DRIVER=database
CACHE_STORE=database
QUEUE_CONNECTION=database
```

Las migraciones por defecto del skeleton de Laravel 13 ya incluyen `users`,
`password_reset_tokens`, `sessions`, `cache` y `jobs` — no se necesitan
comandos `php artisan *:table` adicionales para los drivers `database`.

### Otros valores de `.env` (propuesta, a confirmar)

```
APP_NAME=GasAdmin
APP_TIMEZONE=America/Ciudad_Juarez
APP_LOCALE=es
APP_FALLBACK_LOCALE=en
```
`APP_TIMEZONE` sigue la convención de `suppliersPortal` (mismo servidor,
mismo cliente). `APP_LOCALE=es` (a diferencia de `suppliersPortal`, que usa
`en`) porque la app es 100% en español: esto hace que el formateo de
fechas con Carbon (`translatedFormat()`) salga en español automáticamente.
`APP_FALLBACK_LOCALE` se deja en `en` porque Laravel solo trae de fábrica
los mensajes de validación del framework en inglés; traducirlos al español
requeriría publicarlos (`php artisan lang:publish`) y traducirlos a mano,
lo cual queda fuera de alcance de esta fase base (YAGNI) y se puede hacer
después si se necesita.

## Autenticación (alcance final)

Se instala Breeze (`composer require laravel/breeze --dev` +
`php artisan breeze:install blade`) y luego se recorta a lo siguiente:

**Se queda:**
- Login / logout (`AuthenticatedSessionController`)
- Recuperar / restablecer contraseña (`PasswordResetLinkController`,
  `NewPasswordController`) — requiere SMTP real configurado en `MAIL_*`
  para que el correo de reseteo se envíe; queda pendiente de credenciales
  reales (no se reutilizan automáticamente las de `suppliersPortal` sin
  confirmación explícita).
- Página de perfil (`ProfileController`): cambiar nombre/email, cambiar
  contraseña propia, eliminar cuenta propia.

**Se elimina por completo:**
- Registro público: `RegisteredUserController`, ruta/vista `register`.
- Verificación de email: `EmailVerificationPromptController`,
  `VerifyEmailController`, `EmailVerificationNotificationController`,
  rutas/vista `verify-email`. El middleware `verified` se quita de la ruta
  `/dashboard` (queda solo `auth`).
- Confirmación de contraseña: `ConfirmablePasswordController`, ruta/vista
  `confirm-password` (no está enlazada a ninguna ruta protegida por
  defecto, se puede eliminar sin romper nada).

**Usuario inicial:** se crea vía `DatabaseSeeder`, leyendo `ADMIN_EMAIL` y
`ADMIN_PASSWORD` desde `.env` (no hardcodeado en el código fuente), con
`email_verified_at` ya establecido. No habrá pantalla pública de registro;
cualquier usuario adicional se crea manualmente (seeder/tinker).

## UI — AdminLTE 4 integrado a mano

```
resources/css/app.css
  -> @import de admin-lte/dist/css/adminlte.css + bootstrap-icons

resources/js/app.js
  -> import bootstrap (JS bundle) + overlayscrollbars + admin-lte/dist/js/adminlte.js
  -> import jquery, expuesta como window.$ / window.jQuery

resources/views/layouts/admin.blade.php   <- layout autenticado (sidebar+navbar+footer)
resources/views/layouts/guest.blade.php   <- layout tipo "login-box" de AdminLTE
resources/views/partials/navbar.blade.php
resources/views/partials/sidebar.blade.php
resources/views/dashboard.blade.php       <- reemplaza welcome.blade.php
```

Sin Tailwind en ningún archivo: se elimina `tailwind.config.js` y cualquier
clase Tailwind que Breeze genere por defecto en las vistas de auth/perfil,
reemplazándolas por markup Bootstrap 5 / AdminLTE.

## Servidor web

Vhost de Apache nuevo, **puerto 8080** (verificado libre, no choca con
80/82/443/8001/8003/8439 ya usados por otros proyectos del servidor),
`DocumentRoot /var/www/gasadmin/public`, PHP-FPM 8.3 vía
`proxy:unix:/run/php/php8.3-fpm.sock`, siguiendo el mismo patrón que
`suppliersPortal.conf`. Sin SSL ni dominio por ahora (HTTP plano, fase
base); se puede formalizar con dominio/certificado después.

## Control de versiones

`/var/www` no es un repositorio git. `gasadmin` será su propio repositorio
(igual que `suppliersPortal`). Debido a que `composer create-project`
rechaza directorios no vacíos (incluso si solo contienen `.git` + `docs/`),
el orden de la implementación será:
1. Escribir este spec en `docs/superpowers/specs/` (ya hecho, sin `git init`
   todavía).
2. Hacer scaffold de Laravel en un directorio temporal y mover su contenido
   a `/var/www/gasadmin` (preservando `docs/`).
3. `git init` + primer commit una vez que el proyecto completo (código +
   spec) esté en su lugar.

## Fuera de alcance (YAGNI)

No se construye en esta fase, porque no fue solicitado y no hay necesidad
concreta todavía:
- Registro público de usuarios y verificación de email.
- Roles y permisos (`spatie/laravel-permission`).
- DataTables, exportes a Excel/PDF.
- Cualquier endpoint de API.
- Dominio propio / certificado SSL para el vhost.

Si alguna de estas necesidades aparece más adelante, se diseña e implementa
en su propio ciclo, no se anticipa aquí.
