# ADR 0006 — Identidad: normalización de email y estados de usuario

- Estado: Aceptado
- Fecha: 2026-12-04

## Contexto

El blueprint (§16) deja abiertas la política exacta de normalización y
comparación de emails y la política de estado y activación de usuarios. Ambas
son necesarias para implementar `Email`, `UserStatus` y `User`.

## Decisión

### Email

- Se normaliza recortando espacios laterales y pasando el valor completo a
  minúsculas.
- Se valida con `filter_var()` y `FILTER_VALIDATE_EMAIL`.
- Longitud máxima: 254 caracteres.
- Solo se aceptan direcciones ASCII. Los dominios IDN no se soportan en el MVP.
- La unicidad y la comparación se aplican siempre sobre el valor normalizado.
- El email es inmutable en el MVP: no existe caso de uso para cambiarlo.

### Estados de usuario

- `UserStatus` tiene dos valores: `active` y `disabled`.
- El registro crea usuarios `active`. No hay verificación por email en el MVP.
- Solo un usuario `active` puede autenticarse.
- Deshabilitar un usuario no revoca sus sesiones por sí solo. La validación de
  sesión comprobará el estado del usuario (Sprint 2) y la revocación explícita
  de sesiones es responsabilidad de la aplicación.

## Consecuencias

- La normalización evita cuentas duplicadas por mayúsculas o espacios.
- Los emails no ASCII se rechazan. Es una limitación conocida, no un descuido:
  se revisará cuando exista demanda real.
- No hay flujo de activación ni de recuperación de contraseña en el MVP.
- Un cambio de email futuro necesitará un caso de uso propio y manejo explícito
  de la unicidad.
