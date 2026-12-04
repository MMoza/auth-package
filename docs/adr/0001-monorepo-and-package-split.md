# ADR 0001 — Monorepo con paquetes Composer independientes

- Estado: Aceptado
- Fecha: 2026-12-04

## Contexto

El blueprint (§4) propone un monorepo con un core independiente y adaptadores
separados, y §12 fija Composer como herramienta de distribución. Hay que decidir
cómo se resuelven las dependencias entre paquetes durante el desarrollo, antes
de publicar nada en Packagist, y dónde vive la configuración de las herramientas
de calidad.

## Decisión

- El repositorio es un monorepo con un `composer.json` raíz de tipo `project`
  que declara repositorios de tipo `path` sobre `packages/*`.
- Las versiones de los paquetes se fijan en `repositories[].options.versions`
  del manifiesto raíz, en lugar de declarar un campo `version` en cada paquete.
- Existe un único `vendor/` en la raíz. PHPUnit, PHPStan y PHP-CS-Fixer se
  instalan y se ejecutan desde la raíz.
- El `autoload-dev` de los tests de cada paquete se declara también en la raíz,
  porque Composer ignora el `autoload-dev` de los paquetes instalados como
  dependencia.
- Los paquetes no declaran dependencias de desarrollo distintas de PHPUnit; el
  resto de herramientas vive en la raíz.

## Consecuencias

- Un solo `composer install` y una sola configuración de herramientas para todo
  el repositorio.
- Los paquetes se mantienen publicables: sin campo `version` y sin dependencias
  de desarrollo propias del workspace.
- Las versiones de los paquetes hay que mantenerlas en el manifiesto raíz.
- Cuando se cree `examples/native-php` (Sprint 4), necesitará su propia
  declaración de repositorios `path`.
- `composer validate --strict` avisa si se añade un campo `version` a un
  paquete, lo que evita publicar versiones fijadas por error.
