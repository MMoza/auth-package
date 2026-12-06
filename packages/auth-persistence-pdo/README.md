# php-auth/persistence-pdo

Adaptador de persistencia PDO para `php-auth`: repositorios, mapeo entre dominio
y base de datos, transacciones, migraciones y `PdoAuthFactory`.

Requiere MySQL 8.4 y las extensiones `pdo` y `pdo_mysql`.

## Instalación

```bash
composer require php-auth/persistence-pdo
```

## Uso

```php
use PhpAuth\Persistence\Pdo\PdoAuthFactory;
use PhpAuth\Persistence\Pdo\PdoConnectionFactory;

$auth = PdoAuthFactory::create(
    PdoConnectionFactory::create($dsn, $username, $password),
);
```

Las migraciones viven en `database/migrations` y se aplican con
`PdoMigrationRunner`. La guía completa está en el
[repositorio principal](https://github.com/MMoza/auth-package/blob/main/docs/getting-started/usage.md).

## Licencia

MIT.
