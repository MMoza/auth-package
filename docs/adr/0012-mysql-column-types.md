# ADR 0012 — Esquema MySQL: tipos de columnas

- Estado: Aceptado
- Fecha: 2026-12-04

## Contexto

El blueprint (§9) fija MySQL 8 como base de datos de referencia y pide que la
longitud, la codificación y el tipo SQL de UUID y hashes queden documentados en
la implementación. El dominio representa los identificadores como UUID v7 en
forma canónica y el hash de sesión como SHA-256 en hexadecimal minúsculas.

## Decisión

- **Identificadores**: `BINARY(16)`. El adaptador convierte entre la forma
  canónica y los 16 bytes con `UuidCodec`. Los UUID v7 ordenados por tiempo
  mantienen la localidad de los índices.
- **Email**: `VARCHAR(254)` con juego de caracteres `ascii` y colación
  `ascii_bin`, con índice único. La colación binaria impide que la base de datos
  iguale mayúsculas y minúsculas: la normalización es responsabilidad del
  dominio (ADR 0006).
- **Estado**: `VARCHAR(16)` `ascii_bin`, con `CHECK (status IN ('active', 'disabled'))`.
- **Hash de contraseña**: `VARCHAR(255)` `ascii_bin`.
- **Hash de token**: `CHAR(64)` `ascii_bin`, con índice único.
- **Fechas**: `DATETIME(6)` en UTC y sin valores por defecto. El dominio aporta
  todos los instantes. `revoked_at` es `NULL` mientras la sesión no está
  revocada.
- **Claves foráneas**: `ON DELETE CASCADE`, para no dejar credenciales ni
  sesiones huérfanas.
- **Índices**: único en `credentials.user_id` (una credencial por usuario,
  ADR 0008) e índice en `sessions.user_id`.

## Consecuencias

- El esquema es compacto y el adaptador es el único código que conoce los tipos
  binarios.
- El esquema es específico de MySQL 8. Otros motores necesitarían otro
  adaptador y otras migraciones.
- La restricción única del email es la garantía definitiva frente a condiciones
  de carrera; el adaptador la traduce a `DuplicateEmailException`.
