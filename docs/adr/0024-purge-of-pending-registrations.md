# ADR 0024 — Purga de registros pendientes y solicitudes caducadas

- Estado: Aceptado
- Fecha: 2026-12-06

## Contexto

El ADR 0023 crea una cuenta en estado `pending-verification` al pedir el
registro. Si la persona nunca completa el enlace, la cuenta permanece y su email
sigue ocupado, aunque el token haya caducado. No hay forma de liberarlo salvo
borrar la fila a mano.

Las solicitudes de restablecimiento de contraseña se borran al usarse, pero las
que caducan sin usarse también se acumulan. Las sesiones ya tenían su propia
purga desde el ADR 0021.

## Decisión

### Retención de registros pendientes

- `PendingRegistrationPolicy` fija cuánto se conserva una cuenta pendiente:
  siete días por defecto.
- La retención se mide desde la **solicitud más reciente**, no desde la creación
  de la cuenta. Pedir un enlace nuevo reinicia el plazo, de modo que una purga
  nunca invalida un enlace que todavía podría usarse.
- Si la cuenta pendiente no tiene solicitud, se usa su fecha de creación como
  respaldo.
- `UserRepositoryInterface::purgePendingVerification($lastRequestBefore)` borra
  las cuentas `pending-verification` cuya referencia no es posterior al instante
  indicado. La clave foránea `ON DELETE CASCADE` borra también su solicitud.
- Las cuentas `active` y `disabled` no se tocan nunca.

### Solicitudes de restablecimiento

- `PasswordResetRequestRepositoryInterface::purgeExpired($now)` borra las
  solicitudes cuyo `expires_at` ya pasó.

### Exposición

- `PurgePendingRegistrations` y `PurgeExpiredPasswordResetRequests` son los
  casos de uso, con el reloj inyectado.
- `Auth` los expone como `purgePendingRegistrations()` y
  `purgeExpiredPasswordResetRequests()`, junto a `purgeSessions()`. Todos
  devuelven el número de filas borradas.
- `PdoAuthFactory::create()` acepta una `PendingRegistrationPolicy` opcional.
  Sin ella se usa la de por defecto.

### Tarea programada

La aplicación decide la frecuencia. El ejemplo incluye un único punto de
entrada, `examples/native-php/database/purge.php`, que ejecuta las tres purgas.
Es idempotente y puede programarse a diario.

## Consecuencias

- Un email que nunca completó el registro vuelve a estar disponible después de
  la retención.
- Las solicitudes de verificación no se purgan por separado: viven mientras vive
  la cuenta pendiente y desaparecen con ella. La retención (siete días) es mayor
  que la vida del token (un día), así que no se guardan tokens utilizables de
  más.
- La purga no distingue entre una cuenta pendiente legítima y una creada por un
  tercero: ambas caducan igual. Es el comportamiento deseado, porque hasta
  completar el enlace no hay un dueño verificado.
- Si una aplicación necesita conservar cuentas pendientes más tiempo, puede
  pasar su propia `PendingRegistrationPolicy`.
- Borrar una cuenta pendiente libera su email, pero no revoca nada más: no tiene
  credencial, sesiones ni identidades externas.
