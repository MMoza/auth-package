# ADR 0003 — Versión mínima de PHP 8.4.1 y matriz de compatibilidad

- Estado: Aceptado
- Fecha: 2026-12-04

## Contexto

El blueprint (§2) dejaba la versión mínima en PHP 8.2+, pendiente de validar la
matriz de compatibilidad. A fecha de esta decisión:

- PHP 8.2 termina su soporte de seguridad en diciembre de 2026.
- PHPUnit 13, la versión actual, requiere PHP 8.4.1 o superior.
- El entorno de desarrollo local usa PHP 8.5.

## Decisión

- Todos los paquetes y la raíz declaran `php: ^8.4.1`.
- La matriz de CI cubre PHP 8.4 y 8.5.
- Herramientas: PHPUnit `^13.5`, PHPStan `^2.3` en nivel `max` con
  `phpstan/phpstan-strict-rules`, PHP-CS-Fixer `^3.95`.

## Consecuencias

- Se puede usar la versión actual de PHPUnit y mantener el nivel de análisis
  estático más alto desde el primer commit.
- La matriz es pequeña y barata de mantener.
- Se excluye a proyectos en PHP 8.2 u 8.3. Si aparece una necesidad real, se
  revisará con un ADR nuevo.
- La matriz se ampliará cuando se acerque PHP 8.6.
