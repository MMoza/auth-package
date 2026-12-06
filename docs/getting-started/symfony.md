# Guía de Symfony

Cómo usar `php-auth` en una aplicación Symfony 7.4 LTS. El bundle solo cablea el
core: registra `Auth`, el `PDO` y las migraciones en el contenedor, y añade dos
comandos de consola. Las rutas, las cookies, el CSRF y el correo siguen siendo
tuyos ([ADR 0026](../adr/0026-framework-adapters.md)).

## Instalación

```bash
composer require php-auth/symfony
```

Registra el bundle en `config/bundles.php`:

```php
return [
    // ...
    PhpAuth\Symfony\PhpAuthBundle::class => ['all' => true],
];
```

Configura la conexión:

```yaml
# config/packages/php_auth.yaml
php_auth:
    connection:
        dsn: '%env(PHP_AUTH_DSN)%'
        username: '%env(PHP_AUTH_DB_USER)%'
        password: '%env(PHP_AUTH_DB_PASSWORD)%'
```

```dotenv
PHP_AUTH_DSN="mysql:host=127.0.0.1;port=3306;dbname=app;charset=utf8mb4"
PHP_AUTH_DB_USER=app
PHP_AUTH_DB_PASSWORD=secret
```

El resto de opciones tiene valores por defecto:

```yaml
php_auth:
    session:
        absolute_lifetime_seconds: 43200
        idle_timeout_seconds: 1800
    password_reset:
        token_lifetime_seconds: 3600
    registration:
        email_verification_token_lifetime_seconds: 86400
        pending_retention_seconds: 604800
    migrations:
        path: null   # null usa las migraciones del paquete
```

El contenedor se valida al compilar: si el tiempo de inactividad supera la vida
absoluta de la sesión, la compilación falla con un mensaje claro.

## Migrar y purgar

```bash
php bin/console php-auth:migrate
php bin/console php-auth:purge
```

`php-auth:purge` acepta `--sessions`, `--registrations` y `--password-resets`
para purgar solo una parte; sin opciones, purga todo. Programa la purga con
cron o con el planificador de tu elección:

```cron
0 * * * * cd /srv/app && php bin/console php-auth:purge --no-interaction
```

## Usar la fachada

El servicio `PhpAuth\Core\Auth` se puede inyectar por constructor:

```php
use PhpAuth\Core\Application\Exception\InvalidCredentialsException;
use PhpAuth\Core\Auth;
use Symfony\Component\HttpFoundation\Cookie;
use Symfony\Component\HttpFoundation\Response;

final class LoginController
{
    public function __construct(private readonly Auth $auth)
    {
    }

    public function __invoke(Request $request): Response
    {
        try {
            $result = $this->auth->login(
                (string) $request->request->get('email'),
                (string) $request->request->get('password'),
            );
        } catch (InvalidCredentialsException) {
            // Mismo mensaje para email inexistente y contraseña incorrecta.
            return new Response('Credenciales no válidas', Response::HTTP_UNAUTHORIZED);
        }

        $response = new Response('', Response::HTTP_SEE_OTHER, ['Location' => '/profile']);
        $response->headers->setCookie(Cookie::create(
            'php_auth_session',
            $result->token->toString(),
            0,
            '/',
            null,
            true,
            true,
            false,
            Cookie::SAMESITE_LAX,
        ));

        return $response;
    }
}
```

`$result->token` es un token opaco. Valida la sesión en cada petición:

```php
$session = $this->auth->validateSession((string) $request->cookies->get('php_auth_session', ''));

if ($session === null) {
    return new RedirectResponse('/login');
}
```

El bundle no registra rutas, ni middleware, ni firewall: el transporte del token
y la protección CSRF de tus formularios son responsabilidad de la aplicación.
La [guía de integración](usage.md) describe el patrón completo.

También están disponibles `PDO`,
`PhpAuth\Persistence\Pdo\Migration\PdoMigrationRunner` y los alias públicos
`php_auth.auth` y `php_auth.pdo`.

## Correo y límites de intentos

Los remitentes y los limitadores son servicios de tu aplicación. Indica su
identificador de servicio:

```yaml
php_auth:
    senders:
        password_reset: App\Auth\MailPasswordResetSender
        email_verification: App\Auth\MailEmailVerificationSender
    rate_limiters:
        login: App\Auth\LoginRateLimiter
        register: ~
        password_reset: ~
        registration: ~
```

- Sin remitente de restablecimiento, la recuperación de contraseña no está
  disponible y el core lanza `PasswordResetUnavailableException`.
- Con remitente de verificación, el registro es en dos pasos:
  `startRegistration()` y `completeRegistration()`. `register()` lanza
  `RegistrationRequiresVerificationException` ([ADR 0023](../adr/0023-registration-with-email-verification.md)).
- Los limitadores implementan `RateLimiterInterface` y reciben una clave por
  propósito y por email. El límite por IP es tuyo.
- Si un identificador no existe, el contenedor falla al compilar.

## OpenID Connect

El bundle no cablea el cliente OIDC: necesita un cliente HTTP PSR-18, un
secreto de estado y los proveedores, que pertenecen a la aplicación. Compónlo
igual que en el ejemplo nativo:

```php
use PhpAuth\Oidc\OidcClientFactory;

$oidc = OidcClientFactory::create(
    auth: $auth,
    httpClient: $httpClient,
    requestFactory: $requestFactory,
    streamFactory: $streamFactory,
    stateSecret: $stateSecret,
    providers: $providers,
);
```

## Comprobar la instalación

```bash
php bin/console list php-auth
php bin/console debug:container PhpAuth\\Core\\Auth
```
