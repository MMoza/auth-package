# ADR 0008 — Credenciales locales: una por usuario

- Estado: Aceptado
- Fecha: 2026-12-04

## Contexto

El blueprint (§9) propone permitir una sola credencial local por usuario en el
MVP y (§16) deja la decisión abierta. El dominio no puede comprobar esta
restricción por sí solo, porque no conoce las credenciales de otros usuarios.

## Decisión

- En el MVP existe como máximo una credencial local por usuario.
- La restricción se expresa en el contrato del repositorio: la búsqueda por
  usuario devuelve `?Credential` (Sprint 2).
- La garantía definitiva es un índice único sobre `user_id` en la tabla
  `credentials` (Sprint 3).
- Cambiar la contraseña sustituye el hash de la credencial existente; no se
  crea una credencial nueva.
- La contraseña en texto plano nunca forma parte de la entidad.

## Consecuencias

- El modelo y el contrato del repositorio son simples.
- Añadir otros tipos de credencial (passkeys, MFA) obligará a revisar esta
  decisión, el contrato y el esquema.
