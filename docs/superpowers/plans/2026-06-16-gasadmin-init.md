# GasAdmin — Inicialización del proyecto base — Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Tener un proyecto Laravel 13.15.0 funcionando en `/var/www/gasadmin`, conectado a SQL Server (`gasadmin_db`), con login/logout/recuperar-contraseña/perfil (sin registro público ni verificación de email), plantilla AdminLTE 4 + Bootstrap 5 + jQuery (sin Tailwind), un usuario administrador inicial, y servido vía Apache en el puerto 8080.

**Architecture:** Scaffold estándar de Laravel 13 + Breeze (stack Blade) recortado a solo login/logout/forgot-password/profile. La UI de AdminLTE 4 se integra a mano (sin el paquete `jeroennoten/laravel-adminlte`, que solo soporta AdminLTE 3/Bootstrap 4) usando los assets npm reales de `admin-lte` vía Vite, con layouts Blade propios.

**Tech Stack:** Laravel 13.15.0 (versión exacta, ver Task 1), PHP 8.3.24, SQL Server (`sqlsrv`/`pdo_sqlsrv`), Breeze ^2.4 (blade, recortado), AdminLTE 4.0.2 + Bootstrap 5.3.x + jQuery 4.0.0 (npm, integración manual), Apache + PHP-FPM 8.3.

**Spec:** `docs/superpowers/specs/2026-06-16-gasadmin-init-design.md`

---

## Notas para quien ejecute este plan

- Varios pasos requieren `sudo` (instalar una extensión de PHP, configurar el vhost de Apache). El usuario que corre la sesión interactiva puede ejecutarlos con el prefijo `!` en su prompt; un subagente sin acceso a sudo deberá pedirle al usuario que los corra.
- Todos los comandos de `composer`/`npm`/`php artisan` se ejecutan como el usuario `desarrollador` (propietario de `/var/www/gasadmin`), nunca como root.
- La IP del servidor para `APP_URL` es `192.168.0.109` (confirmada con `hostname -I` durante el brainstorming).

---

### Task 1: Scaffold del proyecto Laravel y primer commit

**Files:**
- Create: todo el árbol de `/var/www/gasadmin` (scaffold de Laravel)
- Modify: ninguno (mueve archivos desde un directorio temporal)

- [ ] **Step 1: Crear el scaffold de Laravel en un directorio temporal**

`composer create-project laravel/laravel` no acepta un directorio destino no vacío, y `/var/www/gasadmin` ya tiene `docs/`. Por eso se crea aparte y se mueve.

Run: `composer create-project laravel/laravel /tmp/gasadmin-scaffold --no-interaction --no-scripts`
Expected: termina sin errores, crea `/tmp/gasadmin-scaffold` con el árbol estándar de Laravel (incluye `vendor/` ya instalado, pero sin `.env` ni `APP_KEY` porque se usó `--no-scripts`).

- [ ] **Step 2: Fijar la versión exacta de laravel/framework a 13.15.0**

Laravel 13.16.0 tiene una regresión confirmada (cualquier `php artisan` lanza `DevCommands should be registered in application code...`). Se fija 13.15.0 explícitamente.

Run: `cd /tmp/gasadmin-scaffold && composer require laravel/framework:13.15.0 --no-interaction`
Expected: termina sin errores.

Run: `php artisan --version`
Expected: `Laravel Framework 13.15.0`

- [ ] **Step 3: Mover el scaffold a `/var/www/gasadmin`, preservando `docs/`**

Run: `rsync -a /tmp/gasadmin-scaffold/ /var/www/gasadmin/ && rm -rf /tmp/gasadmin-scaffold`
Expected: sin salida de error.

Run: `ls /var/www/gasadmin`
Expected: aparecen tanto `artisan` como `docs` (y el resto del árbol de Laravel: `app`, `bootstrap`, `config`, `database`, `public`, `resources`, `routes`, `tests`, `vendor`, `composer.json`, etc.)

- [ ] **Step 4: Crear `.env` y generar `APP_KEY`**

Run: `cd /var/www/gasadmin && cp .env.example .env && php artisan key:generate --ansi`
Expected: `Application key set successfully.`

- [ ] **Step 5: Verificar que artisan funciona end-to-end**

Run: `php artisan --version`
Expected: `Laravel Framework 13.15.0` (sin la excepción de DevCommands)

- [ ] **Step 6: Inicializar git y hacer el primer commit**

El `.gitignore` que trae el skeleton de Laravel ya excluye `/vendor`, `/node_modules`, `.env`, etc., y no excluye `docs/`.

Run:
```bash
cd /var/www/gasadmin
git init -q
git add -A
git commit -q -m "Initial Laravel 13.15.0 scaffold + project spec"
```
Expected: el commit se crea sin error. Verificar con `git log --oneline` → debe mostrar 1 commit.

---

### Task 2: Habilitar `pdo_sqlite` para que corran los tests automatizados

**Files:** ninguno (paquete del sistema)

Laravel usa SQLite en memoria para los tests automatizados (`phpunit.xml` trae `DB_CONNECTION=sqlite`, `DB_DATABASE=:memory:`) — es independiente de que la app en producción use SQL Server, y evita que los tests toquen `gasadmin_db`. Verificado en este servidor: PHP 8.3 no tiene el driver `pdo_sqlite` instalado (`php -m | grep sqlite` no devuelve nada), así que los tests fallarían con "could not find driver" si no se instala.

- [ ] **Step 1: Pedir al usuario instalar la extensión (requiere sudo)**

Si estás ejecutando esto en una sesión interactiva con el usuario, pídele que corra (con el prefijo `!` si es Claude Code):
```bash
sudo apt-get install -y php8.3-sqlite3
```
Si eres un agente sin acceso a sudo, detente aquí y pide al usuario que lo ejecute antes de continuar.

- [ ] **Step 2: Verificar que la extensión quedó activa**

Run: `php -m | grep -i sqlite`
Expected: aparece `pdo_sqlite` y `sqlite3` en la lista.

---

### Task 3: Configurar `.env` para SQL Server y settings de la app

**Files:**
- Modify: `/var/www/gasadmin/.env`

- [ ] **Step 1: Editar `.env` con los valores de conexión y settings de la app**

Reemplaza las líneas correspondientes (deja el resto del archivo igual). Usa el editor de archivos para dejar exactamente estos valores:

```
APP_NAME=GasAdmin
APP_ENV=local
APP_DEBUG=true
APP_URL=http://192.168.0.109:8080

APP_LOCALE=es
APP_FALLBACK_LOCALE=en
APP_FAKER_LOCALE=en_US

APP_TIMEZONE=America/Ciudad_Juarez

DB_CONNECTION=sqlsrv
DB_HOST=<redacted>
DB_PORT=1433
DB_DATABASE=gasadmin_db
DB_USERNAME=<redacted>
DB_PASSWORD=<redacted>

SESSION_DRIVER=database
SESSION_LIFETIME=120

CACHE_STORE=database

QUEUE_CONNECTION=database

MAIL_MAILER=smtp
MAIL_HOST=
MAIL_PORT=587
MAIL_USERNAME=
MAIL_PASSWORD=
MAIL_ENCRYPTION=tls
MAIL_FROM_ADDRESS="no-reply@gasadmin.totalgas.com"
MAIL_FROM_NAME="${APP_NAME}"

ADMIN_EMAIL=aldo.ochoa@totalgas.com
ADMIN_PASSWORD=Fl3x.2026
```

Nota: `MAIL_HOST`/`MAIL_USERNAME`/`MAIL_PASSWORD` quedan vacíos a propósito — sin esto, "recuperar contraseña" no podrá enviar el correo de reset (fallará al intentar enviar, pero el resto del sitio funciona normal). Hay que llenarlos con credenciales SMTP reales antes de usar esa función en producción.

Nota: se deja `APP_ENV=local` y `APP_DEBUG=true` para esta fase de construcción (facilita ver errores reales mientras se arma la UI). `suppliersPortal` usa `production`/`debug=false` porque ya está en uso real. Antes de considerar este proyecto listo para uso real con datos sensibles, cambiar a `APP_ENV=production` y `APP_DEBUG=false` (si no, cualquier error expone trazas de stack y valores de `.env` a quien visite el sitio).

- [ ] **Step 2: Verificar la conexión a SQL Server desde Laravel**

Run: `php artisan tinker --execute="DB::connection()->getPdo(); echo 'OK';"`
Expected: imprime `OK` sin excepciones.

- [ ] **Step 3: Correr las migraciones contra `gasadmin_db`**

Run: `php artisan migrate --force`
Expected: crea las tablas `users`, `password_reset_tokens`, `sessions`, `cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs` (las migraciones por defecto del skeleton de Laravel 13). Salida termina con `DONE` en cada migración, sin errores.

- [ ] **Step 4: Verificar las tablas desde SQL Server**

Run: `php artisan tinker --execute="print_r(DB::select(\"SELECT TABLE_NAME FROM INFORMATION_SCHEMA.TABLES\"));"`
Expected: la lista incluye `users`, `password_reset_tokens`, `sessions`, `cache`, `jobs` (y las demás de las migraciones por defecto).

- [ ] **Step 5: Commit**

```bash
git add .env.example
git commit -q -m "Configure SQL Server connection and app settings"
```
(`.env` no se commitea — ya está en `.gitignore`.)

---

### Task 4: Instalar Breeze (stack Blade)

**Files:**
- Modify: `composer.json`, `package.json`
- Create: todo lo que genera `breeze:install blade` (controllers de Auth, vistas, rutas, etc. — se modifican/eliminan en las tareas siguientes)

- [ ] **Step 1: Requerir laravel/breeze**

Run: `composer require laravel/breeze --dev --no-interaction`
Expected: termina sin errores, agrega `laravel/breeze` a `require-dev` en `composer.json`.

- [ ] **Step 2: Instalar el stack Blade**

Run: `php artisan breeze:install blade --no-interaction`
Expected: imprime `INFO Breeze scaffolding installed successfully.` (esto también corre `npm install` y `npm run build` automáticamente con Tailwind — es esperado, se reemplaza en la Task 10).

- [ ] **Step 3: Verificar las rutas generadas**

Run: `php artisan route:list --name=login,register,password,verification,logout`
Expected: aparecen rutas `login`, `register`, `password.request`, `password.email`, `password.reset`, `password.store`, `verification.notice`, `verification.verify`, `verification.send`, `logout`, `password.confirm`, `password.update`.

- [ ] **Step 4: Commit**

```bash
git add -A
git commit -q -m "Install Laravel Breeze (blade stack)"
```

---

### Task 5: Eliminar registro público de usuarios

**Files:**
- Delete: `app/Http/Controllers/Auth/RegisteredUserController.php`
- Delete: `resources/views/auth/register.blade.php`
- Delete: `tests/Feature/Auth/RegistrationTest.php`
- Modify: `routes/auth.php`

- [ ] **Step 1: Eliminar el controller, la vista y el test de registro**

Run:
```bash
rm app/Http/Controllers/Auth/RegisteredUserController.php
rm resources/views/auth/register.blade.php
rm tests/Feature/Auth/RegistrationTest.php
```

- [ ] **Step 2: Quitar las rutas de registro de `routes/auth.php`**

Edita `routes/auth.php`. El bloque `Route::middleware('guest')->group(...)` debe quedar así (se quita el `use` de `RegisteredUserController` y las dos rutas `register`):

```php
<?php

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\ConfirmablePasswordController;
use App\Http\Controllers\Auth\EmailVerificationNotificationController;
use App\Http\Controllers\Auth\EmailVerificationPromptController;
use App\Http\Controllers\Auth\NewPasswordController;
use App\Http\Controllers\Auth\PasswordController;
use App\Http\Controllers\Auth\PasswordResetLinkController;
use App\Http\Controllers\Auth\VerifyEmailController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('login', [AuthenticatedSessionController::class, 'create'])
        ->name('login');

    Route::post('login', [AuthenticatedSessionController::class, 'store']);

    Route::get('forgot-password', [PasswordResetLinkController::class, 'create'])
        ->name('password.request');

    Route::post('forgot-password', [PasswordResetLinkController::class, 'store'])
        ->name('password.email');

    Route::get('reset-password/{token}', [NewPasswordController::class, 'create'])
        ->name('password.reset');

    Route::post('reset-password', [NewPasswordController::class, 'store'])
        ->name('password.store');
});

Route::middleware('auth')->group(function () {
    Route::get('verify-email', EmailVerificationPromptController::class)
        ->name('verification.notice');

    Route::get('verify-email/{id}/{hash}', VerifyEmailController::class)
        ->middleware(['signed', 'throttle:6,1'])
        ->name('verification.verify');

    Route::post('email/verification-notification', [EmailVerificationNotificationController::class, 'store'])
        ->middleware('throttle:6,1')
        ->name('verification.send');

    Route::get('confirm-password', [ConfirmablePasswordController::class, 'show'])
        ->name('password.confirm');

    Route::post('confirm-password', [ConfirmablePasswordController::class, 'store']);

    Route::put('password', [PasswordController::class, 'update'])->name('password.update');

    Route::post('logout', [AuthenticatedSessionController::class, 'destroy'])
        ->name('logout');
});
```

- [ ] **Step 2: Verificar que la ruta de registro ya no existe**

Run: `php artisan route:list --name=register`
Expected: ninguna ruta listada (salida vacía o "Your application doesn't have any routes matching the given name.").

- [ ] **Step 3: Commit**

```bash
git add -A
git commit -q -m "Remove public registration"
```

---

### Task 6: Eliminar verificación de email

**Files:**
- Delete: `app/Http/Controllers/Auth/EmailVerificationPromptController.php`
- Delete: `app/Http/Controllers/Auth/VerifyEmailController.php`
- Delete: `app/Http/Controllers/Auth/EmailVerificationNotificationController.php`
- Delete: `resources/views/auth/verify-email.blade.php`
- Delete: `tests/Feature/Auth/EmailVerificationTest.php`
- Modify: `routes/auth.php`

- [ ] **Step 1: Eliminar los controllers, la vista y el test**

Run:
```bash
rm app/Http/Controllers/Auth/EmailVerificationPromptController.php
rm app/Http/Controllers/Auth/VerifyEmailController.php
rm app/Http/Controllers/Auth/EmailVerificationNotificationController.php
rm resources/views/auth/verify-email.blade.php
rm tests/Feature/Auth/EmailVerificationTest.php
```

- [ ] **Step 2: Quitar las rutas de verificación de `routes/auth.php`**

El archivo completo queda así (también se quitan los `use` correspondientes):

```php
<?php

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\ConfirmablePasswordController;
use App\Http\Controllers\Auth\NewPasswordController;
use App\Http\Controllers\Auth\PasswordController;
use App\Http\Controllers\Auth\PasswordResetLinkController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('login', [AuthenticatedSessionController::class, 'create'])
        ->name('login');

    Route::post('login', [AuthenticatedSessionController::class, 'store']);

    Route::get('forgot-password', [PasswordResetLinkController::class, 'create'])
        ->name('password.request');

    Route::post('forgot-password', [PasswordResetLinkController::class, 'store'])
        ->name('password.email');

    Route::get('reset-password/{token}', [NewPasswordController::class, 'create'])
        ->name('password.reset');

    Route::post('reset-password', [NewPasswordController::class, 'store'])
        ->name('password.store');
});

Route::middleware('auth')->group(function () {
    Route::get('confirm-password', [ConfirmablePasswordController::class, 'show'])
        ->name('password.confirm');

    Route::post('confirm-password', [ConfirmablePasswordController::class, 'store']);

    Route::put('password', [PasswordController::class, 'update'])->name('password.update');

    Route::post('logout', [AuthenticatedSessionController::class, 'destroy'])
        ->name('logout');
});
```

- [ ] **Step 3: Verificar**

Run: `php artisan route:list --name=verification`
Expected: salida vacía (sin rutas de verificación).

- [ ] **Step 4: Commit**

```bash
git add -A
git commit -q -m "Remove email verification"
```

---

### Task 7: Eliminar confirmación de contraseña (no se usa en ninguna ruta protegida)

**Files:**
- Delete: `app/Http/Controllers/Auth/ConfirmablePasswordController.php`
- Delete: `resources/views/auth/confirm-password.blade.php`
- Delete: `tests/Feature/Auth/PasswordConfirmationTest.php`
- Modify: `routes/auth.php`

- [ ] **Step 1: Eliminar el controller, la vista y el test**

Run:
```bash
rm app/Http/Controllers/Auth/ConfirmablePasswordController.php
rm resources/views/auth/confirm-password.blade.php
rm tests/Feature/Auth/PasswordConfirmationTest.php
```

- [ ] **Step 2: Dejar `routes/auth.php` en su forma final**

```php
<?php

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\NewPasswordController;
use App\Http\Controllers\Auth\PasswordController;
use App\Http\Controllers\Auth\PasswordResetLinkController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('login', [AuthenticatedSessionController::class, 'create'])
        ->name('login');

    Route::post('login', [AuthenticatedSessionController::class, 'store']);

    Route::get('forgot-password', [PasswordResetLinkController::class, 'create'])
        ->name('password.request');

    Route::post('forgot-password', [PasswordResetLinkController::class, 'store'])
        ->name('password.email');

    Route::get('reset-password/{token}', [NewPasswordController::class, 'create'])
        ->name('password.reset');

    Route::post('reset-password', [NewPasswordController::class, 'store'])
        ->name('password.store');
});

Route::middleware('auth')->group(function () {
    Route::put('password', [PasswordController::class, 'update'])->name('password.update');

    Route::post('logout', [AuthenticatedSessionController::class, 'destroy'])
        ->name('logout');
});
```

- [ ] **Step 3: Verificar**

Run: `php artisan route:list --name=auth`
Expected: solo aparecen `login`, `password.request`, `password.email`, `password.reset`, `password.store`, `password.update`, `logout` (más las del resto de la app, por ejemplo `password.confirm` ya NO debe aparecer).

- [ ] **Step 4: Commit**

```bash
git add -A
git commit -q -m "Remove password confirmation (was unused)"
```

---

### Task 8: Limpiar `routes/web.php` y arreglar los tests de ruta raíz/dashboard

**Files:**
- Modify: `routes/web.php`
- Modify: `tests/Feature/ExampleTest.php`
- Create: `tests/Feature/DashboardTest.php`
- Delete: `resources/views/welcome.blade.php`

- [ ] **Step 1: Dejar `routes/web.php` así**

```php
<?php

use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect()->route('dashboard');
})->name('home');

Route::get('/dashboard', function () {
    return view('dashboard');
})->middleware('auth')->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
```

Nota: `/` ya no muestra la página `welcome` de Laravel — redirige a `/dashboard`, que a su vez redirige a `/login` si el usuario no está autenticado (comportamiento normal del middleware `auth`). Ya no lleva el middleware `verified` (no hay verificación de email).

- [ ] **Step 2: Borrar la vista welcome**

Run: `rm resources/views/welcome.blade.php`

- [ ] **Step 3: Reescribir `tests/Feature/ExampleTest.php`**

```php
<?php

namespace Tests\Feature;

use Tests\TestCase;

class ExampleTest extends TestCase
{
    public function test_root_redirects_guests_to_login(): void
    {
        $response = $this->get('/');

        $response->assertRedirect('/login');
    }
}
```

- [ ] **Step 4: Crear `tests/Feature/DashboardTest.php`**

```php
<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_login(): void
    {
        $response = $this->get('/dashboard');

        $response->assertRedirect('/login');
    }

    public function test_authenticated_users_can_view_dashboard(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get('/dashboard');

        $response->assertOk();
    }
}
```

- [ ] **Step 5: Correr los tests de esta tarea**

Run: `php artisan test --filter=ExampleTest`
Expected: `OK (1 test, ...)`. Nota: si todavía no se hizo el seeder/UI de las tareas siguientes esto puede fallar por la vista de `dashboard.blade.php` o `login.blade.php` referenciando algo no migrado todavía — si falla aquí por eso, está bien, se vuelve a correr al final de la Task 16. Si falla por la redirección en sí, hay que revisar `routes/web.php`.

- [ ] **Step 6: Commit**

```bash
git add -A
git commit -q -m "Clean up root/dashboard routes, remove welcome view"
```

---

### Task 9: Seeder del usuario administrador

**Files:**
- Modify: `database/seeders/DatabaseSeeder.php`

- [ ] **Step 1: Reescribir el seeder para crear el admin desde `.env`**

```php
<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        User::query()->firstOrCreate(
            ['email' => env('ADMIN_EMAIL')],
            [
                'name' => 'Administrador',
                'password' => env('ADMIN_PASSWORD'),
                'email_verified_at' => now(),
            ]
        );
    }
}
```

`password` se guarda hasheado automáticamente porque `App\Models\User` ya tiene el cast `'password' => 'hashed'` (definido en `casts()`, viene de fábrica con el skeleton de Laravel 13).

- [ ] **Step 2: Correr el seeder contra `gasadmin_db`**

Run: `php artisan db:seed --force`
Expected: termina sin error.

- [ ] **Step 3: Verificar que el usuario admin existe**

Run: `php artisan tinker --execute="echo App\Models\User::where('email', 'aldo.ochoa@totalgas.com')->exists() ? 'EXISTE' : 'NO EXISTE';"`
Expected: `EXISTE`

- [ ] **Step 4: Commit**

```bash
git add -A
git commit -q -m "Add admin user seeder"
```

---

### Task 10: Quitar Tailwind/Alpine, instalar AdminLTE 4 + Bootstrap 5 + jQuery

**Files:**
- Modify: `package.json`
- Modify: `resources/css/app.css`
- Modify: `resources/js/app.js`
- Delete: `tailwind.config.js`, `postcss.config.js`

- [ ] **Step 1: Desinstalar los paquetes de Tailwind/Alpine**

Run: `npm uninstall tailwindcss @tailwindcss/forms @tailwindcss/vite autoprefixer alpinejs postcss`
Expected: termina sin error, `package.json` ya no los lista en `devDependencies`.

- [ ] **Step 2: Borrar los configs de Tailwind/PostCSS**

Run: `rm tailwind.config.js postcss.config.js`

- [ ] **Step 3: Instalar AdminLTE 4, Bootstrap 5, jQuery y dependencias**

Run: `npm install admin-lte@4.0.2 bootstrap@^5.3.8 @popperjs/core@^2.11.8 overlayscrollbars@^2.16.0 bootstrap-icons@^1.13.1 jquery@^4.0.0`
Expected: termina sin error. `package.json` → `dependencies` ahora incluye estos 6 paquetes.

- [ ] **Step 4: Reescribir `resources/css/app.css`**

```css
@import "bootstrap-icons/font/bootstrap-icons.css";
@import "overlayscrollbars/overlayscrollbars.css";
@import "admin-lte/dist/css/adminlte.css";
```

Nota: `admin-lte/dist/css/adminlte.css` ya incluye todo Bootstrap 5 compilado adentro (variables, utilidades y componentes) — no hace falta importar un `bootstrap.css` aparte.

- [ ] **Step 5: Reescribir `resources/js/app.js`**

```js
import $ from 'jquery';
window.$ = window.jQuery = $;

import 'bootstrap';
import { OverlayScrollbars } from 'overlayscrollbars';
import 'admin-lte';

document.addEventListener('DOMContentLoaded', function () {
    const sidebarWrapper = document.querySelector('.sidebar-wrapper');
    const isMobile = window.innerWidth <= 992;

    if (sidebarWrapper && !isMobile) {
        OverlayScrollbars(sidebarWrapper, {
            scrollbars: {
                theme: 'os-theme-light',
                autoHide: 'leave',
                clickScroll: true,
            },
        });
    }
});
```

- [ ] **Step 6: Verificar que el build de Vite compila sin errores**

Run: `npm run build`
Expected: termina con `✓ built in ...`, genera `public/build/manifest.json` y assets en `public/build/assets/`.

- [ ] **Step 7: Commit**

```bash
git add -A
git commit -q -m "Replace Tailwind/Alpine with AdminLTE 4, Bootstrap 5 and jQuery"
```

---

### Task 11: Restilizar los componentes Blade pequeños a Bootstrap 5

**Files:**
- Modify: `resources/views/components/input-label.blade.php`
- Modify: `resources/views/components/text-input.blade.php`
- Modify: `resources/views/components/input-error.blade.php`
- Modify: `resources/views/components/primary-button.blade.php`
- Modify: `resources/views/components/secondary-button.blade.php`
- Modify: `resources/views/components/danger-button.blade.php`
- Modify: `resources/views/components/auth-session-status.blade.php`
- Delete: `resources/views/components/application-logo.blade.php`, `dropdown.blade.php`, `dropdown-link.blade.php`, `nav-link.blade.php`, `responsive-nav-link.blade.php`, `modal.blade.php`

Estos componentes los usan las vistas de auth y de perfil (Tasks 13 y 15). Se restilizan aquí para no repetir el trabajo en cada vista.

- [ ] **Step 1: `input-label.blade.php`**

```blade
@props(['value'])

<label {{ $attributes->merge(['class' => 'form-label']) }}>
    {{ $value ?? $slot }}
</label>
```

- [ ] **Step 2: `text-input.blade.php`**

```blade
@props(['disabled' => false])

<input @disabled($disabled) {{ $attributes->merge(['class' => 'form-control']) }}>
```

- [ ] **Step 3: `input-error.blade.php`**

```blade
@props(['messages'])

@if ($messages)
    <div {{ $attributes->merge(['class' => 'text-danger small mt-1']) }}>
        @foreach ((array) $messages as $message)
            <div>{{ $message }}</div>
        @endforeach
    </div>
@endif
```

- [ ] **Step 4: `primary-button.blade.php`**

```blade
<button {{ $attributes->merge(['type' => 'submit', 'class' => 'btn btn-primary']) }}>
    {{ $slot }}
</button>
```

- [ ] **Step 5: `secondary-button.blade.php`**

```blade
<button {{ $attributes->merge(['type' => 'button', 'class' => 'btn btn-outline-secondary']) }}>
    {{ $slot }}
</button>
```

- [ ] **Step 6: `danger-button.blade.php`**

```blade
<button {{ $attributes->merge(['type' => 'submit', 'class' => 'btn btn-danger']) }}>
    {{ $slot }}
</button>
```

- [ ] **Step 7: `auth-session-status.blade.php`**

```blade
@props(['status'])

@if ($status)
    <div {{ $attributes->merge(['class' => 'alert alert-success']) }}>
        {{ $status }}
    </div>
@endif
```

- [ ] **Step 8: Borrar los componentes que ya no se usan**

Estos solo los usaba `layouts/navigation.blade.php` (se borra en la Task 12) o `delete-user-form.blade.php` (se reescribe sin `<x-modal>` en la Task 15).

Run:
```bash
rm resources/views/components/application-logo.blade.php
rm resources/views/components/dropdown.blade.php
rm resources/views/components/dropdown-link.blade.php
rm resources/views/components/nav-link.blade.php
rm resources/views/components/responsive-nav-link.blade.php
rm resources/views/components/modal.blade.php
```

- [ ] **Step 9: Commit**

```bash
git add -A
git commit -q -m "Restyle shared Blade components to Bootstrap 5"
```

---

### Task 12: Layouts AdminLTE (admin + guest)

**Files:**
- Create: `resources/views/layouts/admin.blade.php`
- Create: `resources/views/partials/navbar.blade.php`
- Create: `resources/views/partials/sidebar.blade.php`
- Modify: `resources/views/layouts/guest.blade.php`
- Modify: `app/View/Components/AppLayout.php`
- Delete: `resources/views/layouts/navigation.blade.php`

- [ ] **Step 1: Crear `resources/views/partials/navbar.blade.php`**

```blade
<nav class="app-header navbar navbar-expand bg-body">
    <div class="container-fluid">
        <ul class="navbar-nav">
            <li class="nav-item">
                <a class="nav-link" data-lte-toggle="sidebar" href="#" role="button">
                    <i class="bi bi-list"></i>
                </a>
            </li>
        </ul>

        <ul class="navbar-nav ms-auto">
            <li class="nav-item dropdown user-menu">
                <a href="#" class="nav-link dropdown-toggle" data-bs-toggle="dropdown">
                    <i class="bi bi-person-circle me-1"></i>
                    <span class="d-none d-md-inline">{{ auth()->user()->name }}</span>
                </a>
                <ul class="dropdown-menu dropdown-menu-end">
                    <li>
                        <a href="{{ route('profile.edit') }}" class="dropdown-item">
                            <i class="bi bi-person-gear me-2"></i> Perfil
                        </a>
                    </li>
                    <li><hr class="dropdown-divider"></li>
                    <li>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="dropdown-item">
                                <i class="bi bi-box-arrow-right me-2"></i> Cerrar sesión
                            </button>
                        </form>
                    </li>
                </ul>
            </li>
        </ul>
    </div>
</nav>
```

- [ ] **Step 2: Crear `resources/views/partials/sidebar.blade.php`**

```blade
<aside class="app-sidebar bg-body-secondary shadow" data-bs-theme="dark">
    <div class="sidebar-brand">
        <a href="{{ route('dashboard') }}" class="brand-link">
            <span class="brand-text fw-bold">{{ config('app.name') }}</span>
        </a>
    </div>

    <div class="sidebar-wrapper">
        <nav class="mt-2" aria-label="Main navigation">
            <ul class="nav sidebar-menu flex-column" data-lte-toggle="treeview" data-accordion="false">
                <li class="nav-item">
                    <a href="{{ route('dashboard') }}" class="nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }}">
                        <i class="nav-icon bi bi-speedometer2"></i>
                        <p>Dashboard</p>
                    </a>
                </li>
            </ul>
        </nav>
    </div>
</aside>
```

- [ ] **Step 3: Crear `resources/views/layouts/admin.blade.php`**

```blade
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ config('app.name') }}</title>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="layout-fixed sidebar-expand-lg bg-body-tertiary">
    <div class="app-wrapper">
        @include('partials.navbar')
        @include('partials.sidebar')

        <main class="app-main">
            <div class="app-content-header">
                <div class="container-fluid">
                    <div class="row">
                        <div class="col-sm-6">
                            <h3 class="mb-0">@yield('page-title', 'Dashboard')</h3>
                        </div>
                    </div>
                </div>
            </div>

            <div class="app-content">
                <div class="container-fluid">
                    {{ $slot ?? '' }}
                    @yield('content')
                </div>
            </div>
        </main>

        <footer class="app-footer">
            <strong>{{ config('app.name') }}</strong> &copy; {{ now()->year }}
        </footer>
    </div>
</body>
</html>
```

- [ ] **Step 4: Reescribir `resources/views/layouts/guest.blade.php`**

```blade
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ config('app.name') }}</title>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="login-page bg-body-secondary">
    <div class="login-box">
        <div class="login-logo">
            <b>{{ config('app.name') }}</b>
        </div>

        <div class="card">
            <div class="card-body login-card-body">
                {{ $slot }}
            </div>
        </div>
    </div>
</body>
</html>
```

- [ ] **Step 5: Apuntar `AppLayout` a `layouts.admin`**

Edita `app/View/Components/AppLayout.php`:

```php
<?php

namespace App\View\Components;

use Illuminate\View\Component;
use Illuminate\View\View;

class AppLayout extends Component
{
    /**
     * Get the view / contents that represents the component.
     */
    public function render(): View
    {
        return view('layouts.admin');
    }
}
```

- [ ] **Step 6: Borrar la navegación vieja**

Run: `rm resources/views/layouts/navigation.blade.php`

- [ ] **Step 7: Commit**

```bash
git add -A
git commit -q -m "Add AdminLTE admin/guest layouts"
```

---

### Task 13: Vistas de autenticación con AdminLTE (login, forgot-password, reset-password)

**Files:**
- Modify: `resources/views/auth/login.blade.php`
- Modify: `resources/views/auth/forgot-password.blade.php`
- Modify: `resources/views/auth/reset-password.blade.php`

- [ ] **Step 1: Reescribir `resources/views/auth/login.blade.php`**

```blade
<x-guest-layout>
    <p class="login-box-msg">Inicia sesión</p>

    <x-auth-session-status class="mb-3" :status="session('status')" />

    <form method="POST" action="{{ route('login') }}">
        @csrf

        <div class="mb-3">
            <x-input-label for="email" value="Correo electrónico" />
            <x-text-input id="email" type="email" name="email" :value="old('email')" required autofocus autocomplete="username" />
            <x-input-error :messages="$errors->get('email')" />
        </div>

        <div class="mb-3">
            <x-input-label for="password" value="Contraseña" />
            <x-text-input id="password" type="password" name="password" required autocomplete="current-password" />
            <x-input-error :messages="$errors->get('password')" />
        </div>

        <div class="row">
            <div class="col-7">
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" name="remember" id="remember">
                    <label class="form-check-label" for="remember">Recordarme</label>
                </div>
            </div>
            <div class="col-5">
                <div class="d-grid">
                    <x-primary-button>Entrar</x-primary-button>
                </div>
            </div>
        </div>
    </form>

    <p class="mt-3 mb-0">
        <a href="{{ route('password.request') }}">Olvidé mi contraseña</a>
    </p>
</x-guest-layout>
```

- [ ] **Step 2: Reescribir `resources/views/auth/forgot-password.blade.php`**

```blade
<x-guest-layout>
    <p class="login-box-msg">Recuperar contraseña</p>

    <p class="text-secondary small">
        Escribe tu correo electrónico y te enviaremos un enlace para restablecer tu contraseña.
    </p>

    <x-auth-session-status class="mb-3" :status="session('status')" />

    <form method="POST" action="{{ route('password.email') }}">
        @csrf

        <div class="mb-3">
            <x-input-label for="email" value="Correo electrónico" />
            <x-text-input id="email" type="email" name="email" :value="old('email')" required autofocus />
            <x-input-error :messages="$errors->get('email')" />
        </div>

        <div class="d-grid">
            <x-primary-button>Enviar enlace de recuperación</x-primary-button>
        </div>
    </form>

    <p class="mt-3 mb-0">
        <a href="{{ route('login') }}">Volver a iniciar sesión</a>
    </p>
</x-guest-layout>
```

- [ ] **Step 3: Reescribir `resources/views/auth/reset-password.blade.php`**

```blade
<x-guest-layout>
    <p class="login-box-msg">Restablecer contraseña</p>

    <form method="POST" action="{{ route('password.store') }}">
        @csrf

        <input type="hidden" name="token" value="{{ $request->route('token') }}">

        <div class="mb-3">
            <x-input-label for="email" value="Correo electrónico" />
            <x-text-input id="email" type="email" name="email" :value="old('email', $request->email)" required autofocus autocomplete="username" />
            <x-input-error :messages="$errors->get('email')" />
        </div>

        <div class="mb-3">
            <x-input-label for="password" value="Nueva contraseña" />
            <x-text-input id="password" type="password" name="password" required autocomplete="new-password" />
            <x-input-error :messages="$errors->get('password')" />
        </div>

        <div class="mb-3">
            <x-input-label for="password_confirmation" value="Confirmar contraseña" />
            <x-text-input id="password_confirmation" type="password" name="password_confirmation" required autocomplete="new-password" />
            <x-input-error :messages="$errors->get('password_confirmation')" />
        </div>

        <div class="d-grid">
            <x-primary-button>Restablecer contraseña</x-primary-button>
        </div>
    </form>
</x-guest-layout>
```

- [ ] **Step 4: Commit**

```bash
git add -A
git commit -q -m "Restyle auth views with AdminLTE login-box"
```

---

### Task 14: Vista del dashboard

**Files:**
- Modify: `resources/views/dashboard.blade.php`

- [ ] **Step 1: Reescribir `resources/views/dashboard.blade.php`**

```blade
<x-app-layout>
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-body">
                    Bienvenido, {{ auth()->user()->name }}.
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
```

- [ ] **Step 2: Commit**

```bash
git add -A
git commit -q -m "Restyle dashboard view"
```

---

### Task 15: Vista de perfil con AdminLTE

**Files:**
- Modify: `resources/views/profile/edit.blade.php`
- Modify: `resources/views/profile/partials/update-profile-information-form.blade.php`
- Modify: `resources/views/profile/partials/update-password-form.blade.php`
- Modify: `resources/views/profile/partials/delete-user-form.blade.php`

- [ ] **Step 1: Reescribir `resources/views/profile/edit.blade.php`**

```blade
<x-app-layout>
    <div class="row">
        <div class="col-lg-8">
            <div class="card mb-3">
                <div class="card-body">
                    @include('profile.partials.update-profile-information-form')
                </div>
            </div>

            <div class="card mb-3">
                <div class="card-body">
                    @include('profile.partials.update-password-form')
                </div>
            </div>

            <div class="card border-danger">
                <div class="card-body">
                    @include('profile.partials.delete-user-form')
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
```

- [ ] **Step 2: Reescribir `update-profile-information-form.blade.php`**

Se quita por completo el bloque de reenvío de verificación de email (la ruta `verification.send` ya no existe — dejarlo tronaría la página).

```blade
<section>
    <header>
        <h2 class="h5">Información del perfil</h2>
        <p class="text-secondary small">Actualiza tu nombre y correo electrónico.</p>
    </header>

    <form method="post" action="{{ route('profile.update') }}" class="mt-3">
        @csrf
        @method('patch')

        <div class="mb-3">
            <x-input-label for="name" value="Nombre" />
            <x-text-input id="name" name="name" type="text" :value="old('name', $user->name)" required autofocus autocomplete="name" />
            <x-input-error :messages="$errors->get('name')" />
        </div>

        <div class="mb-3">
            <x-input-label for="email" value="Correo electrónico" />
            <x-text-input id="email" name="email" type="email" :value="old('email', $user->email)" required autocomplete="username" />
            <x-input-error :messages="$errors->get('email')" />
        </div>

        <div class="d-flex align-items-center gap-3">
            <x-primary-button>Guardar</x-primary-button>

            @if (session('status') === 'profile-updated')
                <span class="text-success small">Guardado.</span>
            @endif
        </div>
    </form>
</section>
```

- [ ] **Step 3: Reescribir `update-password-form.blade.php`**

```blade
<section>
    <header>
        <h2 class="h5">Actualizar contraseña</h2>
        <p class="text-secondary small">Usa una contraseña larga y única para mantener tu cuenta segura.</p>
    </header>

    <form method="post" action="{{ route('password.update') }}" class="mt-3">
        @csrf
        @method('put')

        <div class="mb-3">
            <x-input-label for="update_password_current_password" value="Contraseña actual" />
            <x-text-input id="update_password_current_password" name="current_password" type="password" autocomplete="current-password" />
            <x-input-error :messages="$errors->updatePassword->get('current_password')" />
        </div>

        <div class="mb-3">
            <x-input-label for="update_password_password" value="Nueva contraseña" />
            <x-text-input id="update_password_password" name="password" type="password" autocomplete="new-password" />
            <x-input-error :messages="$errors->updatePassword->get('password')" />
        </div>

        <div class="mb-3">
            <x-input-label for="update_password_password_confirmation" value="Confirmar contraseña" />
            <x-text-input id="update_password_password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" />
            <x-input-error :messages="$errors->updatePassword->get('password_confirmation')" />
        </div>

        <div class="d-flex align-items-center gap-3">
            <x-primary-button>Guardar</x-primary-button>

            @if (session('status') === 'password-updated')
                <span class="text-success small">Guardado.</span>
            @endif
        </div>
    </form>
</section>
```

- [ ] **Step 4: Reescribir `delete-user-form.blade.php` (modal nativo de Bootstrap 5, sin Alpine)**

```blade
<section>
    <header>
        <h2 class="h5">Eliminar cuenta</h2>
        <p class="text-secondary small">
            Una vez que tu cuenta sea eliminada, todos sus recursos y datos se borrarán permanentemente.
        </p>
    </header>

    <button type="button" class="btn btn-danger" data-bs-toggle="modal" data-bs-target="#confirm-user-deletion">
        Eliminar cuenta
    </button>

    <div class="modal fade" id="confirm-user-deletion" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <form method="post" action="{{ route('profile.destroy') }}">
                    @csrf
                    @method('delete')

                    <div class="modal-header">
                        <h2 class="h5 modal-title">¿Seguro que quieres eliminar tu cuenta?</h2>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                    </div>

                    <div class="modal-body">
                        <p class="text-secondary small">
                            Esta acción no se puede deshacer. Escribe tu contraseña para confirmar.
                        </p>

                        <x-input-label for="password" value="Contraseña" class="visually-hidden" />
                        <x-text-input id="password" name="password" type="password" placeholder="Contraseña" />
                        <x-input-error :messages="$errors->userDeletion->get('password')" />
                    </div>

                    <div class="modal-footer">
                        <x-secondary-button data-bs-dismiss="modal">Cancelar</x-secondary-button>
                        <x-danger-button>Eliminar cuenta</x-danger-button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</section>
```

- [ ] **Step 5: Commit**

```bash
git add -A
git commit -q -m "Restyle profile views with Bootstrap 5"
```

---

### Task 16: Build de assets y verificación manual end-to-end

**Files:** ninguno (solo verificación)

- [ ] **Step 1: Compilar assets**

Run: `npm run build`
Expected: `✓ built in ...`, sin errores.

- [ ] **Step 2: Correr toda la suite de tests**

Run: `php artisan test`
Expected: todos los tests pasan (`OK (N tests, ...)`). Si algo falla, revisar el mensaje — lo más probable es una vista que todavía referencia una ruta o componente eliminado.

- [ ] **Step 3: Levantar el servidor de desarrollo y probar manualmente**

Job control (`%1`) no sobrevive entre invocaciones de shell separadas, así que el PID se guarda en un archivo:

Run: `nohup php artisan serve --host=0.0.0.0 --port=18099 > /tmp/gasadmin-serve.log 2>&1 & echo $! > /tmp/gasadmin-serve.pid`

Run: `sleep 1 && curl -s -o /dev/null -w "%{http_code}\n" http://127.0.0.1:18099/`
Expected: `302` (redirige a `/login`)

Run: `curl -s -o /dev/null -w "%{http_code}\n" http://127.0.0.1:18099/login`
Expected: `200`

Run: `curl -s http://127.0.0.1:18099/login | grep -o "login-box-msg\">[^<]*"`
Expected: `login-box-msg">Inicia sesión` (confirma que la vista AdminLTE se está renderizando, no la vista default de Laravel)

Run: `kill "$(cat /tmp/gasadmin-serve.pid)" && rm /tmp/gasadmin-serve.pid` para apagar el servidor de prueba.

- [ ] **Step 4: Commit (si quedó algo pendiente de las verificaciones)**

```bash
git add -A
git commit -q -m "Verify build and test suite pass" --allow-empty
```

---

### Task 17: Vhost de Apache en el puerto 8080

**Files:**
- Create: `/etc/apache2/sites-available/gasadmin.conf` (requiere sudo)
- Modify: `/etc/apache2/ports.conf` (requiere sudo)

- [ ] **Step 1: Agregar el puerto 8080 a `ports.conf`**

Pide al usuario que corra (prefijo `!` si es Claude Code), o ejecútalo si tienes sudo disponible:
```bash
sudo sed -i '/^Listen 8003$/a Listen 8080' /etc/apache2/ports.conf
```
Expected: `grep "Listen 8080" /etc/apache2/ports.conf` muestra la línea agregada.

- [ ] **Step 2: Crear el vhost**

Pide al usuario que cree `/etc/apache2/sites-available/gasadmin.conf` con sudo, con este contenido exacto:

```apache
<VirtualHost *:8080>
    ServerName 192.168.0.109
    DocumentRoot /var/www/gasadmin/public

    <Directory /var/www/gasadmin/public>
        AllowOverride All
        Require all granted
        Options FollowSymLinks
    </Directory>

    <FilesMatch \.php$>
        SetHandler "proxy:unix:/run/php/php8.3-fpm.sock|fcgi://localhost/"
    </FilesMatch>

    ErrorLog ${APACHE_LOG_DIR}/gasadmin_error.log
    CustomLog ${APACHE_LOG_DIR}/gasadmin_access.log combined
</VirtualHost>
```

Comando sugerido (correr con sudo):
```bash
sudo tee /etc/apache2/sites-available/gasadmin.conf > /dev/null <<'EOF'
<VirtualHost *:8080>
    ServerName 192.168.0.109
    DocumentRoot /var/www/gasadmin/public

    <Directory /var/www/gasadmin/public>
        AllowOverride All
        Require all granted
        Options FollowSymLinks
    </Directory>

    <FilesMatch \.php$>
        SetHandler "proxy:unix:/run/php/php8.3-fpm.sock|fcgi://localhost/"
    </FilesMatch>

    ErrorLog ${APACHE_LOG_DIR}/gasadmin_error.log
    CustomLog ${APACHE_LOG_DIR}/gasadmin_access.log combined
</VirtualHost>
EOF
```

- [ ] **Step 3: Habilitar el sitio y recargar Apache**

```bash
sudo a2ensite gasadmin.conf
sudo apache2ctl configtest
sudo systemctl reload apache2
```
Expected: `apache2ctl configtest` responde `Syntax OK`; el reload no da error.

- [ ] **Step 4: Verificar que el sitio responde**

Run: `curl -s -o /dev/null -w "%{http_code}\n" http://127.0.0.1:8080/login`
Expected: `200`

- [ ] **Step 5: Ajustar permisos de `storage/` y `bootstrap/cache/` para el usuario de PHP-FPM**

Verifica primero qué usuario corre PHP-FPM:
Run: `ps aux | grep "php-fpm: pool" | head -2`

Si corre como `www-data` (lo usual), da permisos de escritura sin cambiar el dueño (el proyecto sigue siendo de `desarrollador`):
```bash
sudo chgrp -R www-data /var/www/gasadmin/storage /var/www/gasadmin/bootstrap/cache
sudo chmod -R 775 /var/www/gasadmin/storage /var/www/gasadmin/bootstrap/cache
```

- [ ] **Step 6: Verificar desde el navegador**

Pide al usuario que abra `http://192.168.0.109:8080/login` en su navegador y confirme que ve la pantalla de login con el estilo AdminLTE (caja centrada, fondo gris, ícono de Bootstrap Icons en el campo de contraseña si se agregó, botón azul "Entrar").

- [ ] **Step 7: Commit final**

```bash
cd /var/www/gasadmin
git add -A
git commit -q -m "Document base project setup complete" --allow-empty
git log --oneline
```

---

## Checklist final de verificación

- [ ] `php artisan --version` → `Laravel Framework 13.15.0`
- [ ] `php artisan test` → todos los tests pasan
- [ ] `php artisan tinker --execute="echo App\Models\User::count();"` → al menos `1` (el admin)
- [ ] `curl http://192.168.0.109:8080/login` → 200, contiene `login-box-msg`
- [ ] Login manual en el navegador con `aldo.ochoa@totalgas.com` / `Fl3x.2026` → redirige a `/dashboard` y se ve la plantilla AdminLTE con sidebar
- [ ] `git log --oneline` en `/var/www/gasadmin` → historial de commits incrementales, sin `.env` ni `node_modules`/`vendor` trackeados (`git status` limpio)
