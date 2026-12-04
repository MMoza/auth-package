# php-auth

Librería PHP de autenticación agnóstica del framework, con un core independiente
y adaptadores separados. El objetivo inicial es la autenticación local
(registro, login, sesiones stateful y revocación); la evolución prevista es un
cliente OpenID Connect y, más adelante, un proveedor de identidad propio.

> **Estado: Sprint 3 — Persistencia y sesiones.**
> El core contiene el modelo de dominio, los contratos, las implementaciones
> nativas y los casos de uso de registro, login, validación de sesión, logout,
> revocación y cambio de contraseña. El paquete `auth-persistence-pdo` añade los
> repositorios PDO, el gestor de transacciones y las migraciones para MySQL 8.
> Todavía no hay aplicación de ejemplo.

## Paquetes

| Paquete | Namespace | Contenido |
| --- | --- | --- |
| `php-auth/core` | `PhpAuth\Core\` | Dominio, casos de uso y contratos. Sin dependencias de framework ni de infraestructura. |
| `php-auth/persistence-pdo` | `PhpAuth\Persistence\Pdo\` | Repositorios PDO, mapeo a base de datos, transacciones y migraciones para MySQL 8. |

## Requisitos

- PHP 8.4.1 o superior (el desarrollo local usa 8.5)
- Composer 2
- Docker, solo para los tests de integración con MySQL

## Puesta en marcha

```bash
composer install
composer ci
```

`composer ci` valida los manifiestos de Composer, comprueba el estilo, ejecuta
el análisis estático y lanza los tests unitarios.

## Estructura

```text
php-auth/
├── packages/
│   ├── auth-core/
│   └── auth-persistence-pdo/
├── docs/
│   ├── architecture/blueprint.md
│   ├── adr/
│   └── getting-started/development.md
├── .github/workflows/ci.yml
├── docker-compose.yml
├── composer.json
├── phpunit.xml
├── phpstan.neon
└── .php-cs-fixer.dist.php
```

## Documentación

- [Blueprint de arquitectura y MVP](docs/architecture/blueprint.md) — documento
  de referencia del proyecto.
- [Guía de desarrollo](docs/getting-started/development.md) — comandos,
  convenciones y entorno local.
- [ADRs](docs/adr/) — decisiones arquitectónicas registradas.

## Licencia

[MIT](LICENSE).
