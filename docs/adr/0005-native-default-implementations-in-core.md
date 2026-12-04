# ADR 0005 — Implementaciones nativas por defecto en el core

- Estado: Aceptado
- Fecha: 2026-12-04

## Contexto

El blueprint (§7) define contratos para el reloj, la generación de
identificadores, el hashing de contraseñas y la generación de tokens de sesión,
pero no dice dónde viven sus implementaciones. El paquete `auth-persistence-pdo`
cubre solo la persistencia, y §4 pide no crear más paquetes de los necesarios
para el MVP. La aplicación de ejemplo tampoco debe reimplementar piezas de
seguridad (§5).

## Decisión

- El core incluye implementaciones nativas de PHP en `src/Clock/` y
  `src/Security/`, fuera de `Domain`, `Application` y `Contracts`.
- Sprint 1: `SystemClock` (UTC) y `UuidV7Generator`.
- Sprint 2: hasher de contraseñas y generador de tokens de sesión.
- Los casos de uso siguen dependiendo únicamente de los contratos.
- `UuidV7Generator` recibe un `ClockInterface` y construye UUID v7 con un
  contador monotónico de 12 bits en `rand_a`, de modo que los identificadores
  generados en el mismo milisegundo mantienen el orden y no retroceden si el
  reloj se ajusta hacia atrás.

## Consecuencias

- El core es utilizable sin configuración adicional y la aplicación de ejemplo
  no contiene lógica de seguridad propia.
- Los tests pueden sustituir reloj y generadores sin tocar el dominio.
- La estructura de §4 se amplía con `src/Clock` y `src/Security`.
- Estas clases son código de seguridad: cualquier cambio requiere revisión
  explícita y tests.
