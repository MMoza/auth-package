# ADR 0025 — Versiones, release y distribución en Packagist

- Estado: Aceptado
- Fecha: 2026-12-06

## Contexto

Los paquetes viven en un monorepo privado y se consumen mediante repositorios
`path` (ADR 0001). La versión `0.1.0` está fijada en el manifiesto raíz y en el
del ejemplo, pero no hay un proceso definido para etiquetar, publicar ni
verificar una instalación real.

Packagist trabaja con un repositorio por paquete: no lee subdirectorios. Para
publicar `php-auth/core`, `php-auth/persistence-pdo` y
`php-auth/oidc-client` hacen falta tres repositorios independientes, generados
desde el monorepo.

## Decisión

### Versionado

- Cada paquete sigue versionado semántico y comparte la misma versión.
- Mientras la versión mayor sea `0`, un cambio incompatible puede llegar en una
  versión menor. El `CHANGELOG` lo indica.
- La versión se declara solo en el manifiesto raíz y en el del ejemplo
  (`repositories[].options.versions`), nunca en el `composer.json` de cada
  paquete (ADR 0001).
- Las dependencias entre paquetes usan `^0.<menor>`, de modo que una versión
  nueva de un paquete no obliga a actualizar los demás.

### Repositorios divididos

- En cada etiqueta `vX.Y.Z`, un flujo de trabajo copia
  `packages/auth-core`, `packages/auth-persistence-pdo` y
  `packages/auth-oidc-client` a los repositorios `php-auth-core`,
  `php-auth-persistence-pdo` y `php-auth-oidc-client`.
- Los repositorios divididos son de solo escritura desde CI: la fuente de verdad
  es siempre el monorepo y no se editan a mano.
- El flujo usa un token con permiso de escritura sobre esos repositorios y se
  activa con la variable `SPLIT_PACKAGES_ENABLED`. Sin ella, el paso se omite,
  para que una etiqueta no falle en un repositorio recién clonado.

### Release

- La etiqueta es `vX.Y.Z`, anotada, sobre un commit de `main` con la CI en verde.
- `tools/check-release.php` comprueba antes de publicar que la versión coincide
  en el manifiesto raíz, el ejemplo, el `composer.lock`, las restricciones entre
  paquetes y el `CHANGELOG`.
- El flujo `release.yml` se dispara con la etiqueta, comprueba la coherencia,
  ejecuta las mismas comprobaciones estáticas y unitarias que la CI y crea o
  actualiza la release de GitHub con la sección correspondiente del `CHANGELOG`.
  La integración y el recorrido de extremo a extremo se ejecutan antes de
  etiquetar, sobre `main`.
- La release no vuelve a publicar artefactos: Packagist construye la distribución
  desde la etiqueta del repositorio dividido.

### Instalación verificada

- `tests/release/install-from-packages.sh` crea un proyecto limpio, instala los
  tres paquetes como lo haría un consumidor y ejecuta un `smoke` que comprueba
  el autoload, las versiones instaladas y que la fábrica PDO se puede construir.
- La CI ejecuta esa prueba en cada cambio. No depende de Packagist: usa
  repositorios `path`, pero valida los manifiestos y el autoload reales de cada
  paquete.

### Publicación en Packagist

Es el único paso manual, porque necesita una cuenta y repositorios públicos:

1. Hacer públicos los tres repositorios divididos.
2. Registrarlos en Packagist con la integración de GitHub.
3. Verificar `composer require php-auth/core` en un proyecto limpio.

## Consecuencias

- Una etiqueta publica a la vez la release de GitHub y, si está configurado, los
  repositorios divididos.
- El monorepo puede seguir siendo privado, pero los repositorios divididos deben
  ser públicos para que Packagist los lea sin credenciales.
- Cambiar de versión exige tocar el manifiesto raíz, el del ejemplo, las
  restricciones entre paquetes, el `composer.lock`, la CI y el `CHANGELOG`; el
  comprobador de release detecta si alguno se queda atrás.
- La instalación desde Packagist no se puede probar hasta completar el paso
  manual; la prueba de instalación desde los paquetes cubre todo lo anterior.
