# ADR 0021 — Ciclo de vida de la sesión: purga, sin renovación ni rotación

- Estado: Aceptado
- Fecha: 2026-12-05

## Contexto

El ADR 0007 dejó pendientes la renovación y la rotación de sesión, y la tabla
de sesiones crece sin límite: las filas revocadas y caducadas se acumulan
porque nada las borra.

## Decisión

### Purga

- `SessionRepositoryInterface::purge($now, $policy)` borra las sesiones que ya
  no pueden usarse: revocadas, expiradas por vida absoluta y expiradas por
  inactividad. Devuelve cuántas ha borrado.
- `PurgeSessions` y `Auth::purgeSessions()` exponen la operación con el reloj
  inyectado.
- Se ejecuta desde una tarea programada, nunca en cada petición.

### Renovación y rotación

- No hay renovación del límite absoluto ni rotación del token en el MVP.
- El token se genera en el login, así que no hay fijación de sesión; solo se
  almacena su hash.
- La ventana de inactividad se desliza con `lastActivityAt`; la vida absoluta es
  un tope duro.
- Esta decisión se revisa si aparecen sesiones de larga duración o cambios de
  privilegio, que hoy no existen.

### Actividad

- `ValidateSession` registra la actividad en cada validación correcta, lo que
  implica una escritura por petición. Se acepta el coste.

## Consecuencias

- La tabla de sesiones deja de crecer sin límite, siempre que se programe la
  purga.
- Una sesión no puede durar más que la vida absoluta, aunque se use sin parar.
- Un token robado vale como mucho hasta el tope absoluto, y deja de valer si se
  revoca la sesión o se cambia la contraseña.
- Una aplicación con mucho tráfico paga una escritura por petición. Si llega a
  ser un problema, la salida natural es registrar la actividad con menos
  frecuencia, no cambiar el modelo.
