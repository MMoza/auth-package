# ADR 0014 — Casos de uso de sesión: validación, cierre, revocación y cambio de contraseña

- Estado: Aceptado
- Fecha: 2026-12-04

## Contexto

El blueprint (§3.1, §8) exige validar una sesión a partir de su token, cerrar la
sesión actual, revocar una sesión concreta, revocar todas las sesiones de un
usuario e invalidar las sesiones tras un cambio de contraseña. Quedaba por
decidir la forma de cada resultado y la política de invalidación.

## Decisión

- **`ValidateSession`** recibe el token en claro y devuelve
  `?ValidateSessionResult`. Devuelve `null` si el token está mal formado, no
  existe, está revocado, ha expirado o el usuario no puede autenticarse. No
  distingue el motivo. En cada validación correcta registra la actividad, para
  que la ventana de inactividad se mantenga viva.
- **`LogoutUser`** es idempotente: un token mal formado, desconocido o ya
  revocado no produce error.
- **`RevokeSession`** recibe el usuario autenticado y el identificador de
  sesión, y lanza `SessionNotFoundException` si la sesión no existe o pertenece
  a otro usuario. Revocar una sesión ya revocada no produce error.
- **`RevokeAllSessions`** delega en una operación masiva del repositorio
  (`revokeAllForUser`), que devuelve el número de sesiones revocadas.
- **`ChangePassword`** verifica la contraseña actual, valida la nueva con la
  política, actualiza el hash y revoca todas las sesiones del usuario, todo
  dentro de una transacción. Tras el cambio, el usuario debe volver a iniciar
  sesión.

## Consecuencias

- El adaptador trata "no autenticado" sin capturar excepciones.
- La validación escribe en cada petición, porque actualiza la actividad. Es el
  coste de la expiración por inactividad.
- El cambio de contraseña es atómico: nunca queda una contraseña nueva con
  sesiones antiguas activas.
- `SessionRepositoryInterface` crece con `findById`, `findByTokenHash`,
  `update` y `revokeAllForUser`; `UserRepositoryInterface` con `findById`.
