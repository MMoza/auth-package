# php-auth/laravel

Integración de `php-auth` con Laravel: service provider, configuración y
migraciones. No incluye rutas, controladores, middleware ni vistas.

## Instalación

```bash
composer require php-auth/laravel
```

Laravel descubre el proveedor automáticamente. Publica la configuración y el SQL
si quieres revisarlos o personalizarlos:

```bash
php artisan vendor:publish --tag=php-auth-config
php artisan vendor:publish --tag=php-auth-migrations
```

Configura la conexión en `.env`:

```dotenv
PHP_AUTH_DSN="mysql:host=127.0.0.1;port=3306;dbname=app;charset=utf8mb4"
PHP_AUTH_DB_USER=app
PHP_AUTH_DB_PASSWORD=secret
```

## Uso

```bash
php artisan php-auth:migrate
php artisan php-auth:purge
```

El contenedor expone `PhpAuth\Core\Auth`, `PDO` y `PdoMigrationRunner`:

```php
use PhpAuth\Core\Auth;

final class LoginController
{
    public function __invoke(Auth $auth): array
    {
        $result = $auth->login($email, $password);
        // Guarda $result->token en una cookie HttpOnly y valida con
        // $auth->validateSession($token).
    }
}
```

El transporte del token, CSRF, las rutas y el correo siguen siendo
responsabilidad de la aplicación. La guía completa está en
[docs/getting-started/laravel.md](https://github.com/MMoza/auth-package/blob/main/docs/getting-started/laravel.md).

## Licencia

MIT.
