# ADR 0009 — API de los casos de uso: entradas y resultados

- Estado: Aceptado
- Fecha: 2026-12-04

## Contexto

El blueprint (§11) deja abierta la forma de la API pública: DTOs de
entrada/salida o value objects públicos. Los datos de entrada llegan desde
HTTP, es decir, sin validar ni normalizar; los datos de salida ya son valores
del dominio.

## Decisión

- Cada caso de uso es una clase final con inyección de dependencias por
  constructor y un método `execute()`.
- Las entradas son DTOs inmutables con tipos primitivos
  (`RegisterUserRequest`, `LoginUserRequest`). El caso de uso valida y
  normaliza esos datos con los value objects, de modo que el consumidor no
  necesita construir objetos del dominio.
- Las salidas son objetos de resultado inmutables que exponen value objects ya
  validados: `UserId`, `Email`, `SessionToken` y `DateTimeImmutable`.
- Los colaboradores se inyectan siempre mediante contratos.

## Consecuencias

- El consumidor solo depende de los DTOs, los resultados y los contratos; no
  conoce repositorios ni entidades.
- Los errores de validación son excepciones de dominio, no códigos de estado.
- La API pública es pequeña y estable: añadir un caso de uso no altera los
  existentes.
- Los resultados exponen tipos del dominio. El consumidor los usa, por ejemplo,
  con `toString()` para construir la cookie de sesión.
