# Guía de desarrollo

## Requisitos

- PHP 8.4.1 o superior
- Composer 2
- Docker (opcional, necesario para los tests de integración)
- Git

## Instalación

```bash
composer install
```

Las dependencias de los paquetes del monorepo se resuelven mediante
repositorios de tipo `path` declarados en el `composer.json` raíz, así que un
único `composer install` basta para trabajar en todos los paquetes.

## Comandos

Todos se ejecutan desde la raíz del repositorio.

| Comando | Qué hace |
| --- | --- |
| `composer validate:composer` | Valida el `composer.json` raíz y el de cada paquete en modo estricto. |
| `composer lint` | Comprueba el estilo con PHP-CS-Fixer (`--dry-run --diff`). |
| `composer fix` | Corrige el estilo automáticamente. |
| `composer analyse` | Ejecuta PHPStan en nivel `max` con reglas estrictas. |
| `composer test` | Lanza los tests unitarios. |
| `composer test:integration` | Lanza los tests de integración (requiere MySQL). |
| `composer ci` | Encadena `validate`, `lint`, `analyse` y `test`. |

### Particularidades conocidas

- PHP-CS-Fixer muestra un aviso cuando se ejecuta con una versión de PHP
  superior a la mínima del proyecto. Es informativo y no afecta al resultado;
  la matriz de CI ejecuta también el linter sobre PHP 8.4.
- Las versiones de los paquetes del monorepo se fijan en
  `repositories[].options.versions` del `composer.json` raíz. Los paquetes no
  declaran campo `version`, para poder publicarlos sin cambios.
- `composer.lock` se versiona: la raíz es un workspace de desarrollo y así la
  CI es reproducible.

## Base de datos para integración

MySQL 8.4 se levanta con Docker:

```bash
cp .env.example .env   # opcional, para cambiar credenciales o puerto
docker compose up -d   # espera al healthcheck
docker compose down -v # elimina el contenedor y el volumen
```

Por defecto el servidor escucha en `127.0.0.1:3306`, con la base de datos
`php_auth_test` y el usuario `php_auth`. Los tests de integración aplican las
migraciones del paquete `auth-persistence-pdo` al empezar y vacían las tablas
de datos antes de cada test.

La conexión se puede cambiar con las variables de entorno
`PHP_AUTH_TEST_DSN`, `PHP_AUTH_TEST_USER` y `PHP_AUTH_TEST_PASSWORD`. Si el
servidor no está disponible, los tests fallan: no se omiten en silencio.

El esquema se crea con `PdoMigrationRunner`, que aplica los ficheros SQL de
`packages/auth-persistence-pdo/database/migrations/` y registra las versiones
aplicadas en la tabla `php_auth_migrations`.

`docker compose up -d` levanta también un Keycloak de desarrollo en
`http://localhost:8082`, con el realm `php-auth` importado desde
`docker/keycloak/realm.json`. Sirve para probar el flujo OpenID Connect del
ejemplo. El puerto se cambia con `KEYCLOAK_PORT`.

## Aplicación de ejemplo

`examples/native-php` es una aplicación PHP nativa que integra los dos
paquetes. Desde la raíz:

```bash
docker compose up -d
php examples/native-php/database/migrate.php
php -S 127.0.0.1:8080 -t examples/native-php/public examples/native-php/public/index.php
```

Su código está cubierto por las herramientas de la raíz: `composer test`
ejecuta sus tests unitarios, y PHPStan y PHP-CS-Fixer analizan `src`, `tests`,
`config`, `database` y `public`. Las plantillas de `templates/` quedan fuera de
PHPStan, porque son ficheros de vista con variables sueltas.

El ejemplo usa la base de datos `php_auth_example`, que se crea con el script de
`docker/mysql/init/` la primera vez que se inicializa el volumen. Los detalles
de configuración y las decisiones de seguridad están en
[`examples/native-php/README.md`](../../examples/native-php/README.md).

## Convenciones

- `declare(strict_types=1)` en todos los ficheros PHP.
- Estilo PSR-12 más las reglas de `.php-cs-fixer.dist.php`.
- Objetos de valor inmutables y `DateTimeImmutable` para el tiempo.
- El core no depende de frameworks, ORM, sesiones nativas ni superglobales.
- Los tests son deterministas: el tiempo se inyecta mediante un reloj
  sustituible, sin pausas ni dependencia del reloj real.
- Cada comportamiento nuevo llega con sus tests.
- Los repositorios en memoria de `auth-core` y los PDO de `auth-persistence-pdo`
  cumplen los mismos contratos: las baterías de `tests/Contract/` se ejecutan
  contra las dos implementaciones.
- Las decisiones que afectan a la arquitectura se registran como un ADR en
  `docs/adr/`.

## Integración continua

El workflow `.github/workflows/ci.yml` tiene tres jobs:

- `checks` (PHP 8.4 y 8.5): validación de Composer, estilo, análisis estático y
  tests unitarios.
- `integration` (PHP 8.4 y 8.5): tests de integración contra un servicio MySQL 8.4.
- `oidc` (PHP 8.5): flujo OpenID Connect de extremo a extremo contra Keycloak.

El job `oidc` levanta Keycloak con el realm de `docker/keycloak/realm.json`,
arranca la aplicación de ejemplo y ejecuta `tests/e2e/oidc-flow.sh`, que recorre
con `curl` el login federado, el establecimiento de contraseña, la vinculación,
la desvinculación, la recuperación de contraseña y el registro con verificación
de email. El mismo script
se puede ejecutar en local con la aplicación y Keycloak en marcha y la base
`php_auth_example` vacía.
