# php-auth/symfony

Integración de `php-auth` con Symfony: bundle, configuración y migraciones. No
incluye rutas, controladores, middleware ni vistas.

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

Configura la conexión y el resto de opciones:

```yaml
# config/packages/php_auth.yaml
php_auth:
    connection:
        dsn: '%env(PHP_AUTH_DSN)%'
        username: '%env(PHP_AUTH_DB_USER)%'
        password: '%env(PHP_AUTH_DB_PASSWORD)%'
```

## Uso

```bash
php bin/console php-auth:migrate
php bin/console php-auth:purge
```

El contenedor expone `PhpAuth\Core\Auth`, `PDO` y `PdoMigrationRunner` mediante
inyección de dependencias:

```php
use PhpAuth\Core\Auth;

final class LoginController
{
    public function __construct(private readonly Auth $auth)
    {
    }
}
```

El transporte del token, CSRF, las rutas y el correo siguen siendo
responsabilidad de la aplicación. La guía completa está en
[docs/getting-started/symfony.md](https://github.com/MMoza/auth-package/blob/main/docs/getting-started/symfony.md).

## Licencia

MIT.
