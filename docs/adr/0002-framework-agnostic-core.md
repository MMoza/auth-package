# ADR 0002 — Core sin dependencias de framework ni de infraestructura

- Estado: Aceptado
- Fecha: 2026-12-04

## Contexto

El blueprint (§2, §5) establece que `auth-core` no debe depender de Laravel,
Symfony, ORM, sesiones nativas ni mecanismos HTTP, y que el dominio y los casos
de uso deben depender de contratos y no de implementaciones. Esa intención solo
se sostiene si el manifiesto del paquete lo refleja de forma explícita.

## Decisión

- `php-auth/core` declara un único requisito: `php`.
- Cualquier necesidad de infraestructura (persistencia, hashing, generación de
  identificadores y tokens, reloj, transacciones) se expresa como contrato en
  `src/Contracts/` y se implementa fuera del core.
- Las herramientas de calidad no son dependencias del core: viven en la raíz
  del monorepo.

## Consecuencias

- El core es instalable en cualquier aplicación PHP, con o sin framework.
- Los tests del core no necesitan base de datos, contenedor ni servidor web, y
  son deterministas.
- Hay que escribir implementaciones propias de piezas que un framework ya
  trae hechas. Es un coste deliberado: mantiene el core pequeño y auditable.
- Añadir una dependencia al core es una decisión que requiere ADR.
