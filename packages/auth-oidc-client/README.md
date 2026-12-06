# php-auth/oidc-client

Cliente OpenID Connect para `php-auth`: Authorization Code Flow con PKCE,
validación completa del ID Token y aprovisionamiento de cuentas federadas.

Valida `state`, `nonce`, firma, `iss`, `aud`, `azp`, tiempos y `at_hash`. También
cubre la vinculación y desvinculación de identidades y el establecimiento de
contraseña con nueva autenticación en el proveedor.

## Instalación

```bash
composer require php-auth/oidc-client
```

## Uso

```php
use PhpAuth\Oidc\OidcClientFactory;

$oidc = OidcClientFactory::create(
    auth: $auth,
    httpClient: $httpClient,
    requestFactory: $requestFactory,
    streamFactory: $streamFactory,
    stateSecret: $stateSecret,
    providers: [$provider],
);
```

La guía completa está en el
[repositorio principal](https://github.com/MMoza/auth-package/blob/main/docs/getting-started/usage.md).

## Licencia

MIT.
