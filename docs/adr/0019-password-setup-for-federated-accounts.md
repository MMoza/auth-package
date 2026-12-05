# ADR 0019 — Establecer contraseña en cuentas sin contraseña local

- Estado: Aceptado
- Fecha: 2026-12-04

## Contexto

Las cuentas creadas por aprovisionamiento federado no tienen credencial local
(ADR 0016). Con el diseño anterior eso dejaba dos huecos: no podían vincular ni
desvincular identidades, porque esas operaciones exigen la contraseña actual, y
tampoco podían ponerse una contraseña, porque `ChangePassword` exige la actual.

## Decisión

- El estado firmado del flujo lleva un propósito: `authenticate`, `link` o
  `set-password`. Cada caso de uso exige el suyo y rechaza los demás.
- `BeginPasswordSetup` exige sesión autenticada, que la cuenta no tenga
  contraseña y que tenga una identidad vinculada para el proveedor elegido.
  Arranca el flujo con propósito `set-password`, con `max_age=0` y con
  `prompt=login`, para que el proveedor autentique de nuevo. `max_age` solo no
  basta: Keycloak reautentica en silencio cuando la sesión es reciente.
- `VerifyPasswordSetup` valida el callback: estado, código, ID Token, que la
  identidad autenticada esté vinculada a la cuenta y que `auth_time` no sea más
  antiguo de 5 minutos. Devuelve un comprobante firmado con HMAC-SHA256 y 5
  minutos de caducidad.
- `SetLocalPassword` valida el comprobante (firma, cuenta y caducidad), aplica
  la política de contraseña y crea la credencial. No revoca las sesiones: el
  paso de verificación ya ha demostrado que la cuenta la controla la persona que
  está en el proveedor.
- La contraseña nueva no viaja en el estado ni se guarda entre la redirección y
  el callback: se pide en un formulario posterior, y el comprobante viaja en un
  campo oculto.

## Consecuencias

- Una cuenta solo-SSO puede ponerse contraseña y, a partir de ahí, vincular y
  desvincular identidades con las reglas de ADR 0016.
- El paso de verificación depende del proveedor: si ignora `max_age` y
  `prompt=login` y no envía `auth_time`, la garantía se reduce a "el proveedor
  ha autenticado al usuario".
- El comprobante es un valor firmado, no un secreto: quien lo tenga necesita
  además la sesión de la cuenta.
- No se revisan las sesiones existentes al establecer la contraseña, a
  diferencia del cambio de contraseña, donde la revocación sí es obligatoria.
