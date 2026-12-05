# ADR 0017 — Validación del ID Token y librería JOSE

- Estado: Aceptado
- Fecha: 2026-12-04

## Contexto

El blueprint (§10) pide usar librerías maduras para las operaciones
criptográficas y la validación de tokens, no aceptar tokens sin validación
completa y no diseñar criptografía propia. Hay que elegir librería y decidir
qué se delega y qué se valida en `php-auth`.

## Decisión

- La firma y el manejo de claves se delegan en **`firebase/php-jwt`**: no tiene
  dependencias y resuelve la verificación de JWS y el parseo de JWK Sets.
- El HTTP se inyecta con **PSR-18** y las factorías de mensajes con **PSR-17**.
  El caché de discovery y de claves es **PSR-16** y opcional.
- `php-auth` valida por su cuenta, de forma explícita:
  - el algoritmo, contra una lista blanca asimétrica (RS, PS, ES y EdDSA);
  - la ausencia de `alg: none` y de firmas con secreto compartido;
  - `typ`, que debe ser `JWT` o estar ausente;
  - `kid`, con un reintento que refresca el JWK Set cuando la clave no se
    conoce, para tolerar la rotación del proveedor;
  - `iss`, `aud`, `azp` cuando hay varias audiencias, `exp`, `iat`, `nbf` con
    un margen de 60 segundos, `nonce` y `at_hash` cuando está presente;
  - `sub`, que debe ser un sujeto válido.
- El reloj inyectado se traslada a la librería durante la verificación y los
  valores estáticos se restauran después, para que los tests sean deterministas
  y no se altere el estado global.

## Consecuencias

- La huella de dependencias del paquete es mínima.
- No se soporta JWE: un ID Token cifrado se rechaza.
- La lista blanca excluye HMAC: un ID Token firmado con el secreto del cliente
  dejaría que cualquiera que lo conozca emitiera tokens.
- `at_hash` se calcula con el hash del algoritmo de firma: SHA-256 para RS256,
  PS256 y ES256, SHA-384 para RS384 y ES384, SHA-512 para RS512 y EdDSA. La
  variante de EdDSA está comprobada contra Keycloak 26, que firma con Ed25519 y
  emite `at_hash` con SHA-512.
- Los claims se validan en código propio y se prueban con vectores generados en
  los tests, sin red.
- Un `kid` desconocido provoca una segunda descarga del JWK Set, lo que acota el
  coste de un ataque de claves inventadas.
