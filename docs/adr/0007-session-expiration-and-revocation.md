# ADR 0007 — Sesiones: expiración, actividad y revocación

- Estado: Aceptado
- Fecha: 2026-12-04

## Contexto

El blueprint (§6.3) exige que el modelo contemple expiración absoluta y por
inactividad, con una primera política sencilla y configurable, y (§16) deja
abiertas la política concreta de expiración y la de renovación y rotación.

## Decisión

- `SessionExpirationPolicy` expresa la política con dos duraciones en segundos:
  vida absoluta (por defecto 12 horas) e inactividad (por defecto 30 minutos).
  Ambas son configurables y la inactividad no puede superar la vida absoluta.
- Una sesión es válida en un instante `now` si no está revocada y se cumplen
  `now < expiresAt` y `now < lastActivityAt + inactividad`. En el instante
  exacto de expiración la sesión deja de ser válida.
- `recordActivity()` exige que la sesión sea válida en ese instante y nunca
  hace retroceder `lastActivityAt`, para tolerar pequeños ajustes del reloj.
- `revoke()` es idempotente: conserva la primera marca de revocación.
- No hay renovación ni rotación automática de sesión en el MVP.
- La entidad solo almacena el hash del token. El token en claro existe fuera de
  la entidad: el caso de uso lo devuelve al consumidor en el momento de crear
  la sesión.
- El hash del token es SHA-256 en hexadecimal minúsculas. Es adecuado porque el
  token tiene 256 bits de entropía; no es una contraseña y no requiere una
  función de derivación lenta.

## Consecuencias

- La expiración es configurable sin cambiar el modelo ni los casos de uso.
- La renovación y la rotación quedan como decisión pendiente; el modelo ya
  admite `lastActivityAt` y `expiresAt` para incorporarlas.
- El adaptador de persistencia puede guardar el hash como `BINARY(32)` o como
  `CHAR(64)`; la conversión es responsabilidad del mapeo.
