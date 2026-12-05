# php-auth

Librería PHP de autenticación agnóstica del framework, con un core independiente
y adaptadores separados. El objetivo inicial es la autenticación local
(registro, login, sesiones stateful y revocación); la evolución prevista es un
cliente OpenID Connect y, más adelante, un proveedor de identidad propio.

> **Estado: cliente OIDC con vinculación de identidades.**
> El MVP de autenticación local está completo, con su aplicación de ejemplo en
> `examples/native-php`. El paquete `auth-oidc-client` implementa el flujo de
> código de autorización con PKCE, la validación del ID Token, el
> aprovisionamiento de cuentas, la vinculación y desvinculación de identidades y
> el establecimiento de contraseña con verificación en el proveedor, todo
> probado contra Keycloak. Todavía no hay adaptadores de framework.

## Paquetes

| Paquete | Namespace | Contenido |
| --- | --- | --- |
| `php-auth/core` | `PhpAuth\Core\` | Dominio, casos de uso y contratos. Sin dependencias de framework ni de infraestructura. |
| `php-auth/persistence-pdo` | `PhpAuth\Persistence\Pdo\` | Repositorios PDO, mapeo a base de datos, transacciones y migraciones para MySQL 8. |
| `php-auth/oidc-client` | `PhpAuth\Oidc\` | Cliente OpenID Connect: discovery, PKCE, intercambio de código y validación del ID Token. |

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
el análisis estático y lanza los tests unitarios. La
[guía de integración](docs/getting-started/usage.md) explica cómo usar los
paquetes desde otra aplicación.

## Estructura

```text
php-auth/
├── packages/
│   ├── auth-core/
│   ├── auth-oidc-client/
│   └── auth-persistence-pdo/
├── examples/
│   └── native-php/
├── docker/
│   └── mysql/init/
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
- [Guía de integración](docs/getting-started/usage.md) — cómo conectar los
  paquetes a una aplicación.
- [Guía de desarrollo](docs/getting-started/development.md) — comandos,
  convenciones y entorno local.
- [Aplicación de ejemplo](examples/native-php/README.md) — cómo ejecutarla y
  qué decisiones de seguridad aplica.
- [ADRs](docs/adr/) — decisiones arquitectónicas registradas.

## Licencia

[MIT](LICENSE).
