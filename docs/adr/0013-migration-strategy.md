# ADR 0013 — Estrategia de migraciones

- Estado: Aceptado
- Fecha: 2026-12-04

## Contexto

El blueprint (§9, §16) deja abierta la estrategia de migraciones del adaptador
PDO. El paquete debe entregar el esquema de sus propias tablas, y hay que
decidir si incluye un ejecutor o si delega en herramientas externas.

## Decisión

- El paquete distribuye migraciones como ficheros SQL numerados en
  `database/migrations/`, en orden lexicográfico: `0001_create_users.sql`,
  `0002_create_credentials.sql`, `0003_create_sessions.sql`.
- El paquete incluye un ejecutor mínimo, `PdoMigrationRunner`, que aplica los
  ficheros pendientes en orden y registra las versiones aplicadas en la tabla
  `php_auth_migrations`.
- Cada fichero contiene una única sentencia DDL. MySQL confirma el DDL de forma
  implícita y no puede deshacerlo, así que una sentencia por fichero evita
  esquemas a medio aplicar.
- Las migraciones se ejecutan desde un único proceso, en el despliegue o en la
  preparación del entorno de tests, nunca en cada petición.
- No se añade ninguna dependencia de herramientas de migración.

## Consecuencias

- El consumidor puede usar el ejecutor del paquete o aplicar los ficheros con su
  propia herramienta.
- Si el registro de la versión falla después de aplicar el DDL, la migración
  queda aplicada pero sin registrar y hay que intervenir manualmente.
- El ejecutor no es transaccional, por la naturaleza del DDL en MySQL.
- El esquema es específico de MySQL 8 (ADR 0012).
