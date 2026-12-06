# Guía de integración

Cómo conectar `php-auth` a una aplicación PHP. Las decisiones de diseño están en
[los ADRs](../adr/); el ejemplo completo, en
[`examples/native-php`](../../examples/native-php/README.md).

## Qué hace y qué no

- **Hace**: registro con verificación de email opcional, login con contraseña,
  sesiones con token opaco, logout, revocación, cambio y recuperación de
  contraseña, cliente OpenID Connect con PKCE, vinculación de identidades y
  establecimiento de contraseña en cuentas federadas.
- **No hace**: no toca cookies ni cabeceras, no envía correos, no tiene roles ni
  permisos, no trae UI.

## Instalación

Mientras el proyecto no esté publicado, los paquetes se instalan desde el
monorepo con repositorios de tipo `path`:

```json
{
    "require": {
        "php-auth/core": "^0.2",
        "php-auth/persistence-pdo": "^0.2",
        "php-auth/oidc-client": "^0.2"
    },
    "repositories": [
        {
            "type": "path",
            "url": "../auth-package/packages/*",
            "options": {
                "versions": {
                    "php-auth/core": "0.2.0",
                    "php-auth/oidc-client": "0.2.0",
                    "php-auth/persistence-pdo": "0.2.0"
                }
            }
        }
    ]
}
```

El adaptador PDO necesita `ext-pdo` y `ext-pdo_mysql`; el cliente OIDC,
`ext-json` y `ext-openssl`.

## Laravel y Symfony

Los adaptadores de framework hacen este cableado por ti: registran `Auth`, el
`PDO` y las migraciones en el contenedor, y añaden los comandos para migrar y
purgar. No traen rutas, controladores ni vistas.

- [Guía de Laravel](laravel.md) — Laravel 13.
- [Guía de Symfony](symfony.md) — Symfony 7.4 LTS.

Todo lo demás de esta guía sigue siendo aplicable: el token de sesión lo
transporta la aplicación, CSRF es suyo y el correo se conecta con un remitente.

## Cableado mínimo

```php
use PhpAuth\Core\Domain\Session\SessionExpirationPolicy;
use PhpAuth\Persistence\Pdo\PdoAuthFactory;
use PhpAuth\Persistence\Pdo\PdoConnectionFactory;

$pdo = PdoConnectionFactory::create($dsn, $username, $password);

$auth = PdoAuthFactory::create(
    pdo: $pdo,
    sessionPolicy: SessionExpirationPolicy::create(43200, 1800),
);
```

`Auth` también se puede construir a mano con colaboradores propios: cualquier
implementación de los contratos de `PhpAuth\Core\Contracts` sirve. Los dos
parámetros de la política son la vida absoluta y la inactividad, en segundos.

## Login, sesión y logout

```php
use PhpAuth\Core\Application\Exception\InvalidCredentialsException;

try {
    $result = $auth->login($email, $password);
} catch (InvalidCredentialsException) {
    // Mismo mensaje para email inexistente y contraseña incorrecta.
}

// $result->token es el token opaco; $result->expiresAt, la caducidad absoluta.
// La aplicación lo transporta en una cookie (ver más abajo).

$session = $auth->validateSession($token);   // null si no es válida
$auth->logout($token);
```

`validateSession()` devuelve `null` cuando el token es inválido, desconocido,
está revocado, ha caducado o el usuario no puede autenticarse. No distingue el
motivo. En cada validación correcta registra la actividad, para que la ventana
de inactividad se mantenga viva.

### Transporte del token

`php-auth` no escribe cookies. La recomendación es una cookie de sesión
`HttpOnly`, `SameSite=Lax`, `Path=/`, sin `Domain` y con `Secure` cuando la
petición llega por HTTPS. El ejemplo lo hace en
[`Cookie` y `Kernel`](../../examples/native-php/src/Http/Cookie.php).

Como la cookie se envía sola, los cambios de estado van por POST y con
protección CSRF. El ejemplo usa el patrón de doble envío con una segunda cookie
`HttpOnly` y un campo oculto ([ADR 0015](../adr/0015-token-transport-and-csrf-in-the-example.md)).

## Registro y cambio de contraseña

Sin verificación de email, `register()` crea la cuenta directamente:

```php
$registered = $auth->register($email, $password);   // RegisterUserResult
$auth->changePassword($userId, $currentPassword, $newPassword);
```

El registro exige una contraseña de al menos 8 caracteres y como máximo 4096
bytes. El cambio de contraseña revoca todas las sesiones del usuario. Si la
instancia tiene verificación de email, `register()` lanza
`RegistrationRequiresVerificationException` y hay que usar el flujo de dos pasos
que sigue.

## Registro con verificación de email

Para comprobar que quien se registra controla el buzón, configura un remitente:

```php
use PhpAuth\Core\Contracts\Notification\EmailVerificationSenderInterface;
use PhpAuth\Core\Domain\Identity\Email;
use PhpAuth\Core\Domain\Identity\EmailVerificationToken;

final class MiRemitente implements EmailVerificationSenderInterface
{
    public function send(Email $recipient, EmailVerificationToken $token): void
    {
        $url = 'https://app.example.com/register/complete?token=' . rawurlencode($token->toString());

        // Enviar el correo con $url.
    }
}

$auth = PdoAuthFactory::create($pdo, emailVerificationSender: new MiRemitente());

$auth->startRegistration($email);                   // misma respuesta siempre
$auth->completeRegistration($token, $newPassword);  // token de un solo uso
```

- `startRegistration()` responde igual si el email no existe, ya está
  registrado, está deshabilitado o está pendiente, así que no sirve para
  enumerar usuarios.
- La cuenta nace pendiente y no puede iniciar sesión hasta completar el
  registro. La contraseña se elige desde el enlace, de modo que quien controla
  el buzón acaba siendo el dueño de la cuenta.
- El token caduca a las 24 horas por defecto, solo vale una vez y una solicitud
  nueva sustituye a la anterior.
- Conviene limitar los envíos por IP desde la aplicación, además del límite por
  email que aplica la librería.

## Recuperación de contraseña

El core no envía correos: la aplicación implementa el remitente.

```php
use PhpAuth\Core\Contracts\Notification\PasswordResetSenderInterface;
use PhpAuth\Core\Domain\Credentials\PasswordResetToken;
use PhpAuth\Core\Domain\Identity\Email;

final class MiRemitente implements PasswordResetSenderInterface
{
    public function send(Email $recipient, PasswordResetToken $token): void
    {
        $url = 'https://app.example.com/password-reset/complete?token=' . rawurlencode($token->toString());

        // Enviar el correo con $url.
    }
}

$auth = PdoAuthFactory::create($pdo, passwordResetSender: new MiRemitente());

$auth->requestPasswordReset($email);            // misma respuesta siempre
$auth->resetPassword($token, $newPassword);     // token de un solo uso
```

- `requestPasswordReset()` responde igual si el email no existe, si la cuenta
  está deshabilitada o si existe, así que no sirve para enumerar usuarios.
- El token caduca a los 30 minutos por defecto, solo vale una vez y solo para la
  cuenta que lo solicitó. Al restablecer se revocan todas las sesiones.
- Conviene limitar los envíos por IP desde la aplicación, además del límite por
  email que aplica la librería.
- El enlace lleva el token en la URL, que es inevitable en un correo. Evita que
  esa URL acabe en logs o en la cabecera `Referer`.

## OpenID Connect

```php
use GuzzleHttp\Client;
use GuzzleHttp\Psr7\HttpFactory;
use PhpAuth\Oidc\OidcClientFactory;

$psr17 = new HttpFactory();

$oidc = OidcClientFactory::create(
    auth: $auth,
    httpClient: new Client(['timeout' => 10, 'http_errors' => false]),
    requestFactory: $psr17,
    streamFactory: $psr17,
    stateSecret: $stateSecret,          // aleatorio, 32 bytes o más
    providers: [$keycloak, $google],
    cache: $psr16Cache,                 // opcional, para discovery y claves
);
```

El flujo son dos rutas:

```php
// 1. Inicio: redirigir al proveedor con el estado firmado en una cookie.
$started = $oidc->startLogin('keycloak');
// $started->authorizationUrl y $started->stateCookieValue

// 2. Callback: el propósito del estado decide qué hacer.
$purpose = $oidc->purposeOf($stateCookie, 'keycloak');

if ($purpose === FlowPurpose::Authenticate) {
    $result = $oidc->completeLogin('keycloak', $code, $state, $stateCookie);
    // Authenticated: sesión creada. LinkingRequired: el email ya existe.
}

if ($purpose === FlowPurpose::Link) {
    $oidc->link('keycloak', $code, $state, $stateCookie, $authenticatedUserId);
}

if ($purpose === FlowPurpose::SetPassword) {
    $proof = $oidc->verifyPasswordSetup('keycloak', $code, $state, $stateCookie, $authenticatedUserId);
    // Guardar el comprobante y pedir la contraseña en un formulario:
    $oidc->setLocalPassword($authenticatedUserId, $proof, $newPassword);
}
```

El estado firmado (`state`, `nonce`, `code_verifier`, propósito y cuenta) viaja en
una cookie `HttpOnly`, `SameSite=Lax`, `Secure` y de 10 minutos
([ADR 0018](../adr/0018-oidc-flow-state-cookie.md)).

Para vincular y desvincular identidades:

```php
$oidc->beginLink($userId, 'keycloak', $currentPassword);
$oidc->unlink($userId, 'keycloak', $currentPassword);
```

Ambas exigen la contraseña actual; desvincular revoca todas las sesiones.

## Límite de intentos

`Auth` acepta un limitador por propósito, con claves por email normalizado. El
límite por IP, que necesita contexto HTTP, lo aplica la aplicación antes de
llamar:

```php
use PhpAuth\Core\AuthRateLimiters;

$auth = PdoAuthFactory::create($pdo, rateLimiters: new AuthRateLimiters(
    login: $limiter,
    register: $limiter,
    passwordReset: $limiter,
    registration: $limiter,
));

$limiter->consume('ip:login:' . $clientIp);
```

Los casos de uso usan las claves `login:`, `register:`, `password-reset:` y
`registration:` seguidas del email. El contrato es `RateLimiterInterface`, con un
único método `consume(string $key)`.

## Purga de datos caducados

Las sesiones revocadas y caducadas, los registros que nunca se completaron y las
solicitudes de restablecimiento vencidas no se borran solos. Conviene programar
una tarea:

```php
$auth->purgeSessions();
$auth->purgePendingRegistrations();
$auth->purgeExpiredPasswordResetRequests();
```

Los registros pendientes se conservan siete días desde su solicitud más reciente
([ADR 0024](../adr/0024-purge-of-pending-registrations.md)). La política se
configura en la fábrica:

```php
$auth = PdoAuthFactory::create(
    $pdo,
    pendingRegistrationPolicy: PendingRegistrationPolicy::create(86400 * 30),
);
```

## Excepciones que conviene capturar

| Excepción | Cuándo |
| --- | --- |
| `InvalidCredentialsException` | Email o contraseña no válidos, también en el cambio de contraseña |
| `UserCannotAuthenticateException` | Contraseña correcta, cuenta deshabilitada o pendiente |
| `DuplicateEmailException` | El email ya está registrado (solo en el registro directo) |
| `InvalidEmailException`, `InvalidPasswordException` | Formato o política |
| `InvalidEmailVerificationTokenException` | Enlace de registro inválido, caducado o usado |
| `InvalidPasswordResetTokenException` | Enlace de restablecimiento inválido, caducado o usado |
| `EmailVerificationUnavailableException` | Se pidió el registro verificado sin remitente configurado |
| `RegistrationRequiresVerificationException` | Se llamó a `register()` con verificación configurada |
| `PasswordResetUnavailableException` | Se pidió un restablecimiento sin remitente configurado |
| `SessionNotFoundException`, `UserNotFoundException` | Recurso inexistente |
| `TooManyAttemptsException` | Límite de intentos superado |
| `OidcException` y sus subclases | Cualquier fallo del flujo federado |

Los mensajes de login y de registro no deben confirmar si un email existe
([ADR 0010](../adr/0010-anti-enumeration-and-rate-limiting.md)).

## Lista de comprobación

- HTTPS en producción, y cookie de sesión con `Secure`.
- Cambios de estado por POST, con CSRF.
- El token de sesión nunca en URLs, logs ni mensajes de error.
- Límite de intentos por IP y por email.
- Tarea programada que llame a `purgeSessions()`,
  `purgePendingRegistrations()` y `purgeExpiredPasswordResetRequests()`.
- El secreto del estado OIDC es aleatorio y no se versiona.
- El `redirect_uri` de cada proveedor apunta exactamente al callback.

## Dónde seguir

- [ADRs](../adr/) — todas las decisiones, con su contexto.
- [Ejemplo en PHP nativo](../../examples/native-php/README.md) — aplicación
  completa con cookies, CSRF, limitador, registro verificado, recuperación de
  contraseña y Keycloak.
- [Guía de Laravel](laravel.md) y [guía de Symfony](symfony.md).
- [Guía de desarrollo](development.md) — cómo trabajar en el monorepo.
