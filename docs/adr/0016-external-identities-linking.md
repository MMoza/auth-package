# ADR 0016 — Identidades externas: aprovisionamiento, vinculación y desvinculación

- Estado: Aceptado
- Fecha: 2026-12-04

## Contexto

El blueprint (§6.4, §10) exige que la identidad local y la identidad que la ha
validado se mantengan separadas, que la combinación de proveedor y sujeto sea
única y que nunca se vinculen cuentas solo porque coincida el email. §16 deja
pendiente el proceso de vinculación y desvinculación.

## Decisión

- Una identidad externa se identifica por `providerId + subject` (el claim `sub`
  del ID Token). El email nunca se usa como identificador.
- `ExternalIdentity` vive en `auth-core`, con su contrato de repositorio.
  `auth-persistence-pdo` añade la tabla `external_identities`, con clave
  primaria `(provider_id, subject)` y colación binaria para el sujeto.
- El callback resuelve la identidad así:
  - **Vínculo conocido**: se autentica al usuario local y se crea una sesión de
    `php-auth`. No se guarda ningún token del proveedor.
  - **Vínculo desconocido y email verificado que no existe en local**: se crea
    una cuenta local sin contraseña y su vínculo, de forma atómica.
  - **Vínculo desconocido y email que ya existe**: no se vincula. El resultado
    es `LinkingRequired`, con el proveedor, el sujeto y el email.
  - **Sin email verificado**: `EmailNotVerifiedException`.
- **Vincular** exige una sesión local y la contraseña actual de la cuenta. El
  identificador del usuario viaja dentro del estado firmado del flujo.
- **Desvincular** exige sesión y contraseña, no permite quedarse sin ningún
  método de autenticación y revoca todas las sesiones del usuario.
- Las cuentas sin contraseña local no pueden vincular ni desvincular
  identidades en esta versión.

## Consecuencias

- No hay alta ni vinculación automáticas por coincidencia de email.
- El aprovisionamiento depende de que el proveedor afirme `email_verified`.
- `LinkingRequired` es un resultado esperado, no una excepción: la aplicación
  decide cómo pedir el inicio de sesión local.
- Una cuenta creada por SSO no puede añadir ni quitar proveedores hasta que
  tenga contraseña. Es una limitación consciente frente al riesgo de que una
  sesión robada añada acceso permanente.
- La vinculación y la desvinculación se implementan en la segunda iteración;
  esta entrega deja el modelo, la persistencia y el resultado del callback.
