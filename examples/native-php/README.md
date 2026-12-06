# Aplicación de ejemplo en PHP nativo

Aplicación mínima que integra `php-auth`: registro con verificación de email,
inicio de sesión, zona protegida, cierre de sesión, cambio y recuperación de
contraseña. Sirve para comprobar que el core funciona de principio a fin y para
enseñar cómo se conecta con una aplicación real sin framework.

## Requisitos

- PHP 8.4.1 o superior
- Composer 2
- MySQL 8.4 (el `docker-compose.yml` de la raíz lo levanta)

## Puesta en marcha desde el monorepo

```bash
# En la raíz del repositorio
composer install
docker compose up -d
php examples/native-php/database/migrate.php

php -S 127.0.0.1:8080 -t examples/native-php/public examples/native-php/public/index.php
```

Abre `http://127.0.0.1:8080/`: la página de bienvenida enlaza a la documentación y a `/login` y `/register`.

El `docker-compose.yml` crea dos bases de datos: `php_auth_test`, para los tests
de integración, y `php_auth_example`, para esta aplicación. La segunda se crea
con el script de `docker/mysql/init/`, que solo se ejecuta la primera vez que se
inicializa el volumen. Si el volumen ya existía, hay que crear la base de datos
a mano o reiniciar el volumen con `docker compose down -v`.

## Uso como proyecto independiente

El ejemplo tiene su propio `composer.json`, con repositorios de tipo `path` a
los paquetes del monorepo:

```bash
cd examples/native-php
composer install
php database/migrate.php
php -S 127.0.0.1:8080 -t public public/index.php
```

## Configuración

Los valores por defecto están en `config/config.php` y se pueden cambiar con
variables de entorno:

| Variable | Valor por defecto |
| --- | --- |
| `PHP_AUTH_DSN` | `mysql:host=127.0.0.1;port=3306;dbname=php_auth_example;charset=utf8mb4` |
| `PHP_AUTH_DB_USER` | `php_auth` |
| `PHP_AUTH_DB_PASSWORD` | `php_auth` |

El resto de ajustes, como los nombres de las cookies, los límites de intentos y
la política de expiración de sesión, se editan en `config/config.php`.

## Rutas

| Método | Ruta | Qué hace |
| --- | --- | --- |
| `GET` | `/` | Página de bienvenida con enlaces a la documentación |
| `GET`, `POST` | `/register` | Pedir el enlace de registro |
| `GET`, `POST` | `/register/complete` | Elegir la contraseña y activar la cuenta |
| `GET`, `POST` | `/login` | Iniciar sesión |
| `POST` | `/logout` | Cerrar la sesión actual |
| `GET` | `/profile` | Zona protegida, identidades vinculadas |
| `GET`, `POST` | `/profile/password` | Cambiar la contraseña |
| `POST` | `/profile/password/setup` | Empezar a establecer una contraseña |
| `POST` | `/profile/password/set` | Guardar la contraseña nueva |
| `POST` | `/profile/identities/link` | Empezar a vincular un proveedor |
| `POST` | `/profile/identities/unlink` | Desvincular un proveedor |
| `GET` | `/oidc/{proveedor}` | Empezar el login federado |
| `GET` | `/oidc/{proveedor}/callback` | Callback del proveedor |
| `GET`, `POST` | `/password-reset` | Pedir un enlace de restablecimiento |
| `GET`, `POST` | `/password-reset/complete` | Elegir la contraseña nueva |

## Interfaz

- La cabecera sigue la preferencia de color del sistema, y el botón de tema la
  cambia y la recuerda en `localStorage`.
- Las plantillas están en `templates/`, los estilos en
  `public/assets/app.css` y el cambio de tema en `public/assets/app.js`.
- El helper de escape de las plantillas se llama `esc()`, para no chocar con
  `e()` de Laravel cuando ambas librerías conviven.

## OpenID Connect

El `docker-compose.yml` de la raíz levanta un Keycloak de desarrollo en
`http://localhost:8082`, con el realm `php-auth` importado desde
`docker/keycloak/realm.json`. Trae un cliente confidencial, `php-auth-example`,
y un usuario de prueba: `demo` / `demo-password-123`, con el email
`demo@example.com` verificado.

Para probar el login federado:

1. Abre `/login` y pulsa el enlace del proveedor `keycloak`.
2. Autentícate en Keycloak. La aplicación crea la cuenta local, sin contraseña,
   y la sesión.
3. En `/profile` aparece "Establecer una contraseña": el proveedor vuelve a
   autenticarte y luego eliges la contraseña. Con ella ya puedes iniciar sesión
   sin el proveedor.
4. Cierra sesión, intenta registrarte con `demo@example.com` y vuelve a entrar
   con Keycloak: el registro responde igual pero no envía ningún mensaje, porque
   la cuenta ya existe, y el login federado tampoco vincula por email.
5. Inicia sesión con la contraseña, ve a `/profile` y vincula el proveedor con
   la contraseña actual. A partir de ahí, el login federado entra en esa cuenta.
6. Desvincular exige también la contraseña y revoca todas las sesiones.

El estado del flujo (`state`, `nonce` y `code_verifier`) viaja en la cookie
`php_auth_oidc_state`, firmada con HMAC-SHA256, `HttpOnly`, `SameSite=Lax`,
`Secure` y con 10 minutos de caducidad. El proveedor, los nombres de las
cookies y el secreto del estado se configuran en `config/config.php` o con las
variables `PHP_AUTH_OIDC_ISSUER`, `PHP_AUTH_OIDC_CLIENT_ID`,
`PHP_AUTH_OIDC_CLIENT_SECRET`, `PHP_AUTH_OIDC_REDIRECT_URI` y
`PHP_AUTH_OIDC_STATE_SECRET`.

El secreto del estado que trae la configuración es solo para desarrollo: en
producción hay que sustituirlo por uno aleatorio de al menos 32 bytes.

El recorrido completo está automatizado en `tests/e2e/oidc-flow.sh`, que la CI
ejecuta contra este mismo Keycloak. En local, con la aplicación y Keycloak en
marcha y la base `php_auth_example` vacía:

```bash
bash tests/e2e/oidc-flow.sh
```

## Purga de datos caducados

Las sesiones revocadas y caducadas, los registros que nunca se completaron y las
solicitudes de restablecimiento vencidas no se borran solos. Para limpiarlos,
desde la raíz del monorepo:

```bash
php examples/native-php/database/purge.php
```

Conviene programarlo como tarea periódica. Los registros pendientes se conservan
siete días desde su solicitud más reciente.

## Registro con verificación de email

En `/register` solo se pide el email. La aplicación crea una cuenta pendiente y
envía un enlace para elegir la contraseña; hasta entonces la cuenta no puede
iniciar sesión. La respuesta es la misma exista o no el email, para no permitir
enumerar usuarios.

En `/register/complete` se elige la contraseña y la cuenta queda activa. El
enlace caduca en 24 horas, es de un solo uso y una solicitud nueva sustituye a
la anterior.

## Correo en desarrollo

Como el ejemplo no envía correos, los remitentes de desarrollo escriben los
mensajes en `examples/native-php/var/mail/`. Para completar un flujo, abre el
enlace que aparece en el último fichero de ese directorio.

Una aplicación real implementa `EmailVerificationSenderInterface` y
`PasswordResetSenderInterface` con su librería de correo. En la recuperación, el
enlace caduca en 30 minutos, es de un solo uso y al restablecer la contraseña se
revocan todas las sesiones.

## Seguridad

Las decisiones están en el [ADR 0015](../../docs/adr/0015-token-transport-and-csrf-in-the-example.md).

- **Token de sesión**: cookie `php_auth_session`, `HttpOnly`, `SameSite=Lax`,
  `Path=/`, sin `Domain` y sin caducidad. `Secure` se añade cuando la petición
  llega por HTTPS.
- **CSRF**: cookie `php_auth_csrf` con un valor aleatorio que se copia a un
  campo oculto de cada formulario y se compara con `hash_equals`. Se rota al
  iniciar sesión y se borra al cerrarla.
- **Sin cambios de estado por GET**: el logout y el cambio de contraseña son
  POST, y las respuestas redirigen con `303`.
- **Mensajes neutros**: ni el login ni el registro confirman si un email existe.
- **Rate limiting**: ventana fija en `var/rate-limit/`, por IP desde la
  aplicación y por email desde los casos de uso. Al superar el límite se
  responde `429`. En producción se usaría Redis o APCu.
- **Vinculación de identidades**: nunca por coincidencia de email. Vincular y
  desvincular exigen la contraseña actual, y desvincular revoca todas las
  sesiones. Las cuentas sin contraseña local no pueden hacerlo.
- **Cabeceras**: CSP, `X-Content-Type-Options`, `X-Frame-Options`,
  `Referrer-Policy` y HSTS cuando hay HTTPS.
- **Plantillas**: todo valor impreso pasa por `e()`, que escapa con
  `htmlspecialchars`.

### HTTPS

En desarrollo el ejemplo funciona sobre HTTP y por eso la cookie no lleva
`Secure`. En producción HTTPS es obligatorio: sin él, la cookie viaja en claro y
`Secure` no se aplica. Con HTTPS se recomienda además el prefijo `__Host-` en
los nombres de las cookies, que impide que un subdominio las inyecte.

## Limitaciones

- `php -S` sirve una petición cada vez: es suficiente para el ejemplo, no para
  producción.
- El limitador en fichero no se comparte entre varias instancias.
- No hay envío real de correo: los remitentes de desarrollo escriben en
  `var/mail`.
- No hay renovación ni rotación de sesión (ADR 0007).
