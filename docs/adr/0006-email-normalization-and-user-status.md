# ADR 0006 — Identidad: normalización de email y estados de usuario

- Estado: Aceptado; los estados de usuario se amplían en el ADR 0023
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
- El registro directo crea usuarios `active`. El ADR 0023 añade el estado
  `pending-verification` y el flujo de activación por email.
- Solo un usuario `active` puede autenticarse.
- Deshabilitar un usuario no revoca sus sesiones por sí solo. La validación de
  sesión comprueba el estado del usuario y la revocación explícita de sesiones
  es responsabilidad de la aplicación.

## Consecuencias

- La normalización evita cuentas duplicadas por mayúsculas o espacios.
- Los emails no ASCII se rechazan. Es una limitación conocida, no un descuido:
  se revisará cuando exista demanda real.
- El flujo de activación y la recuperación de contraseña se añaden en los ADR
  0023 y 0022, respectivamente.
- Un cambio de email futuro necesitará un caso de uso propio y manejo explícito
  de la unicidad.
