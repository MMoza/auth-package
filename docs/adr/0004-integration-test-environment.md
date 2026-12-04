# ADR 0004 — Entorno de tests de integración con Docker y MySQL 8.4

- Estado: Aceptado
- Fecha: 2026-12-04

## Contexto

El blueprint fija MySQL 8 como base de datos de referencia (§2, §9) y exige
tests de integración para los repositorios PDO, el mapeo, las restricciones y
las transacciones (§13). La máquina de desarrollo no tiene un servidor MySQL
local, pero sí Docker.

## Decisión

- El repositorio incluye un `docker-compose.yml` con la imagen `mysql:8.4`
  (versión LTS; MySQL 8.0 ya está en fin de vida).
- El servicio expone la base de datos `php_auth_test`, con usuario propio,
  puerto configurable y healthcheck.
- La conexión se parametriza con variables de entorno documentadas en
  `.env.example`.
- En el Sprint 0 no se crea esquema SQL ni tests de integración. La suite
  `integration` de PHPUnit queda declarada y vacía.

## Consecuencias

- El entorno queda listo para el Sprint 3 sin rehacer la CI.
- Cualquier persona que clone el repositorio reproduce el mismo servidor.
- Requiere Docker en la máquina de desarrollo.
- Hay que revisar la versión de la imagen y el healthcheck cuando se añadan los
  repositorios PDO y el esquema.
