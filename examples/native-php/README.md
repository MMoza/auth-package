# Aplicación de ejemplo en PHP nativo

Aplicación mínima que integra `php-auth`: registro, inicio de sesión, zona
protegida, cierre de sesión y cambio de contraseña. Sirve para comprobar que el
core funciona de principio a fin y para enseñar cómo se conecta con una
aplicación real sin framework.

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

Abre `http://127.0.0.1:8080/login`.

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
| `GET` | `/` | Redirige a `/profile` o a `/login` |
| `GET`, `POST` | `/register` | Crear cuenta |
| `GET`, `POST` | `/login` | Iniciar sesión |
| `POST` | `/logout` | Cerrar la sesión actual |
| `GET` | `/profile` | Zona protegida |
| `GET`, `POST` | `/profile/password` | Cambiar la contraseña |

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
- No hay recuperación de contraseña ni verificación por email.
- No hay renovación ni rotación de sesión (ADR 0007).
