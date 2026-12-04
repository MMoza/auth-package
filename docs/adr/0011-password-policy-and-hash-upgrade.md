# ADR 0011 — Contraseñas: política mínima y actualización de hashes

- Estado: Aceptado
- Fecha: 2026-12-04

## Contexto

El blueprint (§10) fija el uso de `password_hash()`, `password_verify()` y
`password_needs_rehash()`, y pide evaluar Argon2id con parámetros razonables,
pero no define una política de contraseñas ni dónde se aplica.

## Decisión

### Política

- `PlainPassword` valida la política y solo se usa en el registro.
- Mínimo 8 caracteres, contados como caracteres UTF-8.
- Máximo 4096 bytes, como protección frente a entradas abusivas.
- Sin reglas de composición: no se exigen dígitos, símbolos ni mayúsculas.
- `LoginUser` no aplica la política, para no rechazar credenciales antiguas.
  Solo descarta de forma inmediata las contraseñas de más de 4096 bytes, que
  trata como credenciales inválidas sin llegar a verificarlas.

### Hashing

- `NativePasswordHasher` usa Argon2id cuando está disponible, con
  `memory_cost` de 64 MiB, `time_cost` de 4 y un hilo. Si no lo está, usa bcrypt
  con coste 12.
- Los parámetros se fijan de forma explícita, para que un cambio de valores por
  defecto en PHP no altere el coste de forma silenciosa.
- `needsRehash()` se apoya en `password_needs_rehash()`.
- Tras un login correcto, `LoginUser` actualiza el hash de la credencial si
  `needsRehash()` lo indica.

## Consecuencias

- La política es un mínimo, no un requisito de complejidad.
- Los hashes se actualizan de forma transparente cuando cambian los parámetros.
- Un cambio de parámetros no invalida las credenciales existentes.
- Si la actualización del hash falla, el login falla: no se continúa con un
  estado que no se ha podido persistir.
