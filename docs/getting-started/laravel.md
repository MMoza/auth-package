# Guía de Laravel

Cómo usar `php-auth` en una aplicación Laravel 13. El adaptador solo cablea el
core: registra `Auth`, el `PDO` y las migraciones en el contenedor, y añade dos
comandos. Las rutas, las cookies, el CSRF y el correo siguen siendo tuyos
([ADR 0026](../adr/0026-framework-adapters.md)).

## Instalación

```bash
composer require php-auth/laravel
```

Laravel descubre el proveedor automáticamente. Si quieres revisar o
personalizar la configuración y el SQL:

```bash
php artisan vendor:publish --tag=php-auth-config
php artisan vendor:publish --tag=php-auth-migrations
```

La configuración publicada es `config/php-auth.php`. Los valores vienen de
variables de entorno:

```dotenv
PHP_AUTH_DSN="mysql:host=127.0.0.1;port=3306;dbname=app;charset=utf8mb4"
PHP_AUTH_DB_USER=app
PHP_AUTH_DB_PASSWORD=secret

PHP_AUTH_SESSION_ABSOLUTE_LIFETIME=43200
PHP_AUTH_SESSION_IDLE_TIMEOUT=1800
PHP_AUTH_PASSWORD_RESET_TOKEN_LIFETIME=3600
PHP_AUTH_EMAIL_VERIFICATION_TOKEN_LIFETIME=86400
PHP_AUTH_PENDING_REGISTRATION_RETENTION=604800
```

`PHP_AUTH_MIGRATIONS_PATH` es opcional: si no se indica, las migraciones se leen
del paquete `php-auth/persistence-pdo`. El SQL publicado en
`database/php-auth` sirve para revisarlo; para usarlo, apunta la variable a ese
directorio.

## Migrar y purgar

```bash
php artisan php-auth:migrate
php artisan php-auth:purge
```

`php-auth:purge` acepta `--sessions`, `--registrations` y `--password-resets`
para purgar solo una parte; sin opciones, purga todo. Programa la purga en
`routes/console.php`:

```php
use Illuminate\Support\Facades\Schedule;

Schedule::command('php-auth:purge')->hourly()->withoutOverlapping();
```

## Usar la fachada

El contenedor resuelve `PhpAuth\Core\Auth` como singleton:

```php
use PhpAuth\Core\Auth;
use PhpAuth\Core\Application\Exception\InvalidCredentialsException;

final class LoginController
{
    public function __construct(private readonly Auth $auth)
    {
    }

    public function __invoke(Request $request)
    {
        try {
            $result = $this->auth->login(
                $request->string('email')->toString(),
                $request->string('password')->toString(),
            );
        } catch (InvalidCredentialsException) {
            // Mismo mensaje para email inexistente y contraseña incorrecta.
            return back()->withErrors(['email' => 'Credenciales no válidas']);
        }

        return redirect('/profile')->withCookie($this->sessionCookie($result->token->toString()));
    }
}
```

`$result->token` es un token opaco. Guárdalo en una cookie `HttpOnly`, `Secure`
y `SameSite=Lax`, y valida la sesión en cada petición:

```php
$session = $this->auth->validateSession($request->cookie('php_auth_session') ?? '');

if ($session === null) {
    return redirect('/login');
}
```

El adaptador no registra middleware ni toca la sesión nativa de Laravel. El
transporte del token y la protección CSRF de tus rutas son responsabilidad de
la aplicación; la [guía de integración](usage.md) describe el patrón completo.

También puedes resolver `PDO` y
`PhpAuth\Persistence\Pdo\Migration\PdoMigrationRunner` desde el contenedor, y
usar los alias `php-auth.auth` y `php-auth.pdo`.

## Correo y límites de intentos

Los remitentes y los limitadores son servicios de tu aplicación. Indica su clase
en `config/php-auth.php`:

```php
'senders' => [
    'password_reset' => App\Auth\MailPasswordResetSender::class,
    'email_verification' => App\Auth\MailEmailVerificationSender::class,
],

'rate_limiters' => [
    'login' => App\Auth\LoginRateLimiter::class,
    'register' => null,
    'password_reset' => null,
    'registration' => null,
],
```

- Sin remitente de restablecimiento, la recuperación de contraseña no está
  disponible y el core lanza `PasswordResetUnavailableException`.
- Con remitente de verificación, el registro es en dos pasos:
  `startRegistration()` y `completeRegistration()`. `register()` lanza
  `RegistrationRequiresVerificationException` ([ADR 0023](../adr/0023-registration-with-email-verification.md)).
- Los limitadores implementan `RateLimiterInterface` y reciben una clave por
  propósito y por email. El límite por IP es tuyo.

## OpenID Connect

El adaptador no cablea el cliente OIDC: necesita un cliente HTTP PSR-18, un
secreto de estado y los proveedores, que pertenecen a la aplicación. Compónlo
igual que en el ejemplo nativo:

```php
use PhpAuth\Oidc\OidcClientFactory;

$oidc = OidcClientFactory::create(
    auth: $auth,
    httpClient: $httpClient,
    requestFactory: $requestFactory,
    streamFactory: $streamFactory,
    stateSecret: config('services.oidc.state_secret'),
    providers: $providers,
);
```

## Comprobar la instalación

```bash
php artisan list php-auth
php artisan about
```

Si el proveedor no se descubre, comprueba `bootstrap/providers.php` y que
`composer dump-autoload` se haya ejecutado.
