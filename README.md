# php-auth

[![CI](https://github.com/MMoza/auth-package/actions/workflows/ci.yml/badge.svg)](https://github.com/MMoza/auth-package/actions/workflows/ci.yml)

Librería PHP de autenticación para aplicaciones que no quieren depender de un
framework. Un core pequeño y sin dependencias de infraestructura, adaptadores
separados y un cliente OpenID Connect con validación completa del ID Token.

> **Estado.** El MVP de autenticación local y el cliente OIDC están completos y
> probados contra MySQL 8.4 y Keycloak 26. No hay adaptadores de framework, y
> el proyecto no está publicado en Packagist.

## Qué incluye

- Registro directo o con verificación de email en dos pasos: la cuenta no se
  activa hasta elegir la contraseña desde el enlace.
- Email único y contraseña con hash Argon2id.
- Login, sesiones con token opaco, validación, logout y revocación.
- Cambio de contraseña con revocación de todas las sesiones, y recuperación de
  contraseña con token de un solo uso.
- Controles contra enumeración de usuarios y puntos de extensión para limitar
  intentos.
- Cliente OpenID Connect: Authorization Code Flow con PKCE, validación de
  `state`, `nonce`, firma, `iss`, `aud`, `azp`, tiempos y `at_hash`.
- Aprovisionamiento de cuentas federadas, vinculación y desvinculación de
  identidades, y establecimiento de contraseña con verificación en el
  proveedor.

## Qué no incluye

- No toca cookies ni cabeceras: el transporte del token y la protección CSRF
  los decide la aplicación, con una guía y un ejemplo.
- No envía correos: la verificación y el restablecimiento entregan el token a un
  remitente que implementa la aplicación.
- No tiene roles, permisos, MFA, passkeys, SAML ni LDAP.
- No es un proveedor de identidad.

## Paquetes

| Paquete | Namespace | Contenido |
| --- | --- | --- |
| `php-auth/core` | `PhpAuth\Core\` | Dominio, casos de uso, contratos y la fachada `Auth`. Sin dependencias de framework ni de infraestructura. |
| `php-auth/persistence-pdo` | `PhpAuth\Persistence\Pdo\` | Repositorios PDO, mapeo, transacciones, migraciones para MySQL 8 y `PdoAuthFactory`. |
| `php-auth/oidc-client` | `PhpAuth\Oidc\` | Cliente OpenID Connect y la fachada `OidcClient`. |

## Uso rápido

```php
use PhpAuth\Core\Domain\Session\SessionExpirationPolicy;
use PhpAuth\Persistence\Pdo\PdoAuthFactory;
use PhpAuth\Persistence\Pdo\PdoConnectionFactory;

$auth = PdoAuthFactory::create(
    pdo: PdoConnectionFactory::create($dsn, $username, $password),
    sessionPolicy: SessionExpirationPolicy::create(43200, 1800),
);

$registered = $auth->register('user@example.com', 'correct horse battery staple');

$result = $auth->login('user@example.com', 'correct horse battery staple');
// $result->token: token opaco que la aplicación transporta en una cookie.
// $result->expiresAt: caducidad absoluta de la sesión.

$session = $auth->validateSession($token);   // null si no es válida
$auth->logout($token);
```

Para exigir la verificación del email, configura un remitente y usa el alta en
dos pasos:

```php
$auth = PdoAuthFactory::create($pdo, emailVerificationSender: new MiRemitente());

$auth->startRegistration('user@example.com');                  // envía el enlace
$auth->completeRegistration($token, 'correct horse battery staple');
```

La [guía de integración](docs/getting-started/usage.md) explica el resto:
transporte del token, CSRF, verificación de email, OpenID Connect, límite de
intentos, purga de sesiones y las excepciones que conviene capturar.

## Requisitos

- PHP 8.4.1 o superior
- Composer 2
- MySQL 8.4 para el adaptador PDO
- Extensiones: `pdo`, `pdo_mysql`, `json` y `openssl`

## Desarrollo

```bash
composer install
composer ci                   # validación, estilo, análisis estático y tests unitarios

docker compose up -d          # MySQL 8.4 y Keycloak 26
composer test:integration     # repositorios PDO contra MySQL
bash tests/e2e/oidc-flow.sh   # flujo OIDC completo contra Keycloak
```

La CI ejecuta los tres bloques sobre PHP 8.4 y 8.5. Los detalles están en la
[guía de desarrollo](docs/getting-started/development.md).

## Arquitectura

El core no conoce bases de datos, sesiones nativas ni HTTP. Los casos de uso
dependen de contratos, y las implementaciones viven fuera:

```text
aplicación  ──►  Auth / OidcClient  ──►  casos de uso  ──►  contratos
                                                        ▲
                          implementaciones ────────────┘
                   (PDO, reloj, hasher, generadores, HTTP)
```

Las decisiones que dan forma al diseño están en [los ADRs](docs/adr/). Las más
relevantes:

- [Core sin dependencias](docs/adr/0002-framework-agnostic-core.md)
- [Sesiones: expiración, actividad y revocación](docs/adr/0007-session-expiration-and-revocation.md)
- [Controles anti-enumeración y rate limiting](docs/adr/0010-anti-enumeration-and-rate-limiting.md)
- [Validación del ID Token](docs/adr/0017-id-token-validation-and-jose-library.md)
- [API pública: fachadas](docs/adr/0020-public-api-facades.md)

## Seguridad

Lo que hace la librería:

- Contraseñas con `password_hash()` en Argon2id y actualización automática de
  hashes obsoletos.
- Tokens de sesión, de verificación y de restablecimiento de 256 bits generados
  con `random_bytes()`, de los que solo se almacena el hash SHA-256.
- Mismos errores y tiempos para email inexistente y contraseña incorrecta, y la
  misma respuesta al pedir un registro o un restablecimiento.
- ID Tokens rechazados si la firma, el emisor, la audiencia, el `nonce`, los
  tiempos o el `at_hash` no son válidos.

Lo que debe hacer quien integra:

- HTTPS en producción y cookies de sesión con `Secure`, `HttpOnly` y
  `SameSite`.
- Cambios de estado por POST con protección CSRF.
- Límite de intentos por IP, además del límite por email que aplica la
  librería.
- Una tarea programada que purgue las sesiones caducadas.

## Documentación

- [Blueprint de arquitectura y MVP](docs/architecture/blueprint.md)
- [Guía de integración](docs/getting-started/usage.md)
- [Guía de desarrollo](docs/getting-started/development.md)
- [Aplicación de ejemplo](examples/native-php/README.md)
- [ADRs](docs/adr/) — 23 decisiones registradas
- [Política de seguridad](SECURITY.md)

## Pendiente

- Purga de cuentas pendientes de verificación: el enlace caduca, pero la cuenta
  pendiente permanece. Necesita una tarea programada cuando haya un consumidor.
- Adaptadores PSR-15, Laravel y Symfony: se crearán cuando haya una aplicación
  que los necesite.
- Publicación en Packagist y proceso de release.

## Licencia

[MIT](LICENSE).
