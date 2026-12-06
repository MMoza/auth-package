# ADR 0020 — API pública: fachadas y fábrica de cableado

- Estado: Aceptado
- Fecha: 2026-12-05

## Contexto

El blueprint (§11) pide una API pública pequeña, explícita y estable, que no
exponga detalles internos ni obligue al consumidor a conocer la estructura del
dominio, y §14 pedía revisarla al cerrar el ejemplo. La revisión encontró que
quien quisiera integrar `php-auth` tenía que construir diecisiete casos de uso
con unos treinta y cinco argumentos en total, copiando el cableado del ejemplo.
Eso contradice el objetivo: el consumidor acababa conocer repositorios, casos de
uso y sus dependencias.

## Decisión

- `PhpAuth\Core\Auth` es el punto de entrada de la autenticación local. Recibe
  los colaboradores por constructor, con argumentos con nombre, y expone
  acciones con parámetros escalares: `register`, `login`, `validateSession`,
  `logout`, `changePassword`, `revokeSession`, `revokeAllSessions`,
  `hasLocalPassword`, `externalIdentitiesOf` y `purgeSessions`. Los ADR 0022,
  0023 y 0024 añaden la recuperación de contraseña, el registro verificado y las
  purgas programadas.
- Los colaboradores de `Auth` son propiedades públicas de solo lectura, para que
  otros paquetes se cableen desde la misma instancia.
- `PhpAuth\Persistence\Pdo\PdoAuthFactory::create()` construye un `Auth` con
  repositorios PDO y las implementaciones nativas del core.
- `PhpAuth\Oidc\OidcClient` es el punto de entrada del cliente OpenID Connect y
  se construye sobre un `Auth`. `OidcClientFactory::create()` lo cablea con el
  cliente HTTP y el caché de la aplicación.
- Los casos de uso siguen siendo públicos: la fachada no los sustituye, los
  agrupa.
- `Auth` recibe un limitador por propósito, porque tienen perfiles de abuso
  distintos.

## Consecuencias

- El cableado del ejemplo baja de unas ciento veinte líneas a unas cuarenta, y
  el consumidor ya no necesita conocer los casos de uso.
- Los DTOs de entrada siguen siendo la interfaz de los casos de uso; la fachada
  los construye a partir de parámetros escalares.
- La fachada crea los casos de uso en cada llamada. El coste es despreciable y
  evita estado.
- Exponer los colaboradores es una concesión pragmática: quien use `Auth`
  directamente no debería tocar sus repositorios, pero los paquetes vecinos los
  necesitan para cablearse.
