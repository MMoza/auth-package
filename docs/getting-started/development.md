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

- `composer test:integration` termina con error mientras la suite de
  integración esté vacía, porque `phpunit.xml` activa
  `failOnEmptyTestSuite="true"`. Es el comportamiento esperado hasta el Sprint 3.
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
`php_auth_test` y el usuario `php_auth`. Todavía no hay esquema SQL: se añade
en el Sprint 3.

## Convenciones

- `declare(strict_types=1)` en todos los ficheros PHP.
- Estilo PSR-12 más las reglas de `.php-cs-fixer.dist.php`.
- Objetos de valor inmutables y `DateTimeImmutable` para el tiempo.
- El core no depende de frameworks, ORM, sesiones nativas ni superglobales.
- Los tests son deterministas: el tiempo se inyecta mediante un reloj
  sustituible, sin pausas ni dependencia del reloj real.
- Cada comportamiento nuevo llega con sus tests.
- Las decisiones que afectan a la arquitectura se registran como un ADR en
  `docs/adr/`.

## Integración continua

El workflow `.github/workflows/ci.yml` ejecuta la instalación, la validación de
Composer, el estilo, el análisis estático y los tests unitarios sobre PHP 8.4 y
8.5. El job de integración con MySQL se añadirá en el Sprint 3.

Mientras el repositorio no tenga remoto en GitHub, el workflow está escrito pero
no se ejecuta.
