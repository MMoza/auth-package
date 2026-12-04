# ADR 0015 — Transporte del token y protección CSRF en la aplicación de ejemplo

- Estado: Aceptado
- Fecha: 2026-12-04

## Contexto

El blueprint (§10, §16) pide documentar cómo se transporta el token de sesión
de forma segura y cómo se protege CSRF en cada adaptador, y deja la decisión
pendiente. El core no manipula cookies ni cabeceras: la decisión corresponde a
la aplicación consumidora, y la aplicación PHP nativa es el primer caso.

## Decisión

### Transporte del token

- El token opaco que devuelve `LoginUser` viaja en una cookie de sesión
  (`php_auth_session`), sin `Expires` ni `Max-Age`: desaparece al cerrar el
  navegador y la expiración real la aplica el servidor.
- Atributos: `HttpOnly`, `SameSite=Lax`, `Path=/` y sin `Domain`, de modo que
  solo el host la recibe.
- `Secure` se activa cuando la petición llega por HTTPS. En desarrollo sobre
  HTTP se omite, y la documentación del ejemplo explica cómo levantar HTTPS.
- Ningún cambio de estado se realiza por GET: el logout es POST.
- El token no aparece en URLs, logs ni mensajes de error.

### Protección CSRF

- Patrón de doble envío: una segunda cookie (`php_auth_csrf`, con los mismos
  atributos) contiene un valor aleatorio que el servidor pinta en un campo
  oculto de cada formulario y compara con `hash_equals` en cada POST.
- El token CSRF se rota al iniciar sesión y se borra al cerrarla, junto con la
  cookie de sesión.
- El mecanismo cubre login y registro, que también necesitan protección.

### Rate limiting

- El ejemplo incluye un limitador de ventana fija en fichero, inyectado en
  `LoginUser` y `RegisterUser` para las claves por email, y usado por la
  aplicación para las claves por IP.
- La documentación indica que en producción se usaría un almacén compartido
  como Redis o APCu.

## Consecuencias

- Un XSS no puede leer el token de sesión, porque la cookie es `HttpOnly`.
- `SameSite=Lax` no basta por sí solo: no cubre navegadores que no lo aplican
  ni ataques desde subdominios del mismo sitio. Por eso se añade el token CSRF,
  y se recomienda el prefijo `__Host-` en despliegues con HTTPS.
- El ejemplo funciona en HTTP local, pero en producción HTTPS es obligatorio:
  sin él, `Secure` no se aplica y la cookie es vulnerable en tránsito.
- El core no cambia: sigue sin conocer cookies ni cabeceras.
- Los adaptadores de framework usarán el CSRF y la configuración de cookies del
  framework correspondiente.
