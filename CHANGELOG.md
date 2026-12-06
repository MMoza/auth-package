# Changelog

Todas las decisiones relevantes de cada versión se documentan aquí. El formato
sigue [Keep a Changelog](https://keepachangelog.com/es-ES/1.1.0/) y el proyecto
usa [versionado semántico](https://semver.org/lang/es/).

Mientras la versión mayor sea `0`, una versión menor puede incluir cambios
incompatibles.

## [Unreleased]

## [0.2.0] - 2026-12-06

Adaptadores de framework e interfaz del ejemplo.

### Añadido

- `php-auth/laravel`: service provider con autodescubrimiento, configuración y
  migraciones publicables, y los comandos `php-auth:migrate` y
  `php-auth:purge`.
- `php-auth/symfony`: bundle con configuración tipada, alias públicos
  `php_auth.auth` y `php_auth.pdo`, y los mismos comandos en la consola.
- Los dos adaptadores conectan remitentes de correo y limitadores de intentos
  mediante la clase o el identificador de servicio que indique la aplicación.
- El ejemplo nativo tiene una página de bienvenida con acceso a la
  documentación, y `/login` y `/register` con tema claro y oscuro.
- ADR 0026 con el alcance de los adaptadores.

### Cambiado

- Las dependencias entre paquetes pasan a `^0.2`.
- El helper de plantillas del ejemplo se llama `esc()`, para no chocar con
  `e()` de Laravel cuando ambas librerías conviven en el mismo proyecto.

### Limitaciones conocidas

- Los adaptadores no incluyen rutas, controladores, middleware, vistas ni
  firewall: el transporte del token y CSRF siguen siendo de la aplicación.
- El cliente OpenID Connect no se cablea en los adaptadores; se compone en la
  aplicación igual que en el ejemplo.
- Versiones probadas: Laravel 13 y Symfony 7.4 LTS.

## [0.1.0] - 2026-12-06

Primera versión publicable del MVP.

### Añadido

- `php-auth/core`: registro directo y registro en dos pasos con verificación de
  email, inicio de sesión, sesiones con token opaco, validación, cierre de
  sesión, revocación, cambio de contraseña y recuperación con token de un solo
  uso.
- Registro con verificación de email: cuenta pendiente, enlace de un solo uso y
  activación al elegir la contraseña.
- `php-auth/persistence-pdo`: repositorios PDO para usuarios, credenciales,
  sesiones, identidades externas, recuperación de contraseña y verificación de
  email, con migraciones versionadas para MySQL 8.4.
- `php-auth/oidc-client`: Authorization Code Flow con PKCE, validación de
  `state`, `nonce`, firma, `iss`, `aud`, `azp`, tiempos y `at_hash`, y
  aprovisionamiento de cuentas federadas.
- Vinculación y desvinculación de identidades externas, y establecimiento de
  contraseña con nueva autenticación en el proveedor.
- Purga programable de sesiones, registros pendientes y solicitudes de
  restablecimiento caducadas.
- Aplicación de ejemplo en PHP nativo con cookies, CSRF, límite de intentos y
  recorrido completo contra Keycloak.
- 25 ADRs con las decisiones de arquitectura y seguridad.

### Seguridad

- Contraseñas con Argon2id y actualización automática de hashes obsoletos.
- Tokens de sesión, verificación y restablecimiento de 256 bits; solo se
  almacena su hash SHA-256.
- Respuestas y tiempos equivalentes para email inexistente y contraseña
  incorrecta, y para las solicitudes de registro y restablecimiento.
- ID Tokens rechazados si la firma, el emisor, la audiencia, el `nonce`, los
  tiempos o el `at_hash` no son válidos.
- El core no toca cookies ni cabeceras: el transporte y la protección CSRF son
  responsabilidad de la aplicación, con una guía y un ejemplo.

### Limitaciones conocidas

- No hay adaptadores para frameworks, MFA, passkeys, SAML ni LDAP.
- El transporte del token y el límite por IP los decide la aplicación.
- La entrega de correo la implementa la aplicación mediante los contratos de
  remitente.

[Unreleased]: https://github.com/MMoza/auth-package/compare/v0.2.0...HEAD
[0.2.0]: https://github.com/MMoza/auth-package/releases/tag/v0.2.0
[0.1.0]: https://github.com/MMoza/auth-package/releases/tag/v0.1.0
