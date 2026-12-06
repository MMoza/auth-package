# php-auth/core

Núcleo de autenticación para aplicaciones PHP sin framework: dominio, casos de
uso, contratos y la fachada `PhpAuth\Core\Auth`.

No depende de frameworks ni de infraestructura. La persistencia, el reloj, el
hash de contraseñas y la entrega de correo se conectan mediante contratos.

## Instalación

```bash
composer require php-auth/core
```

## Uso

```php
use PhpAuth\Core\Auth;

$registered = $auth->register('user@example.com', 'correct horse battery staple');
$result = $auth->login('user@example.com', 'correct horse battery staple');
```

La guía completa está en el
[repositorio principal](https://github.com/MMoza/auth-package/blob/main/docs/getting-started/usage.md).

## Paquetes relacionados

- `php-auth/persistence-pdo`: repositorios PDO y migraciones para MySQL.
- `php-auth/oidc-client`: cliente OpenID Connect con PKCE y validación del ID
  Token.

## Licencia

MIT.
