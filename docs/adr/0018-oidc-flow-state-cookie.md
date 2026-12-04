# ADR 0018 — Estado del flujo OIDC: cookie firmada

- Estado: Aceptado
- Fecha: 2026-12-04

## Contexto

Entre la redirección al proveedor y el callback hay que conservar `state`,
`nonce` y `code_verifier`, y saber a qué proveedor y a qué usuario corresponde
el flujo. El core no manipula cookies ni cabeceras, así que el paquete entrega
un valor y la aplicación lo transporta.

## Decisión

- `AuthorizationState` agrupa proveedor, `state`, `nonce`, `code_verifier`,
  emisión y caducidad.
- `SignedAuthorizationState` lo firma con HMAC-SHA256 usando un secreto de
  aplicación de al menos 32 bytes. El valor resultante es opaco y no se puede
  forjar sin el secreto.
- La aplicación lo transporta en una cookie `HttpOnly`, `SameSite=Lax`,
  `Secure` y con `Max-Age` de 10 minutos. `Lax` es necesario porque el callback
  es una navegación GET desde otro sitio.
- El callback verifica la firma, la caducidad, que el proveedor del estado
  coincide con la ruta y que el `state` recibido coincide con el almacenado,
  con `hash_equals`.
- No hay almacén en servidor: el estado es sin estado y el código de
  autorización del proveedor es de un solo uso.

## Consecuencias

- No hace falta tabla, repositorio ni limpieza de caducados.
- `state`, `nonce` y `code_verifier` nunca viajan en la URL.
- Si el secreto de la aplicación se filtra, se pueden forjar estados. Es un
  secreto de configuración, no una credencial de usuario.
- El valor ocupa unos 200 bytes, muy por debajo del límite de una cookie.
- La alternativa, un almacén en servidor con consumo de un solo uso, queda
  descartada por ahora.
