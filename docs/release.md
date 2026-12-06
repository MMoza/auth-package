# Publicar una versión

El proceso está fijado en el [ADR 0025](adr/0025-release-and-packagist.md). Esta
guía es la lista de pasos.

## Requisitos previos, una sola vez

1. Crear en GitHub los repositorios de los paquetes:
   - `MMoza/php-auth-core`
   - `MMoza/php-auth-laravel`
   - `MMoza/php-auth-persistence-pdo`
   - `MMoza/php-auth-oidc-client`
   - `MMoza/php-auth-symfony`
2. Crear un token con permiso de escritura sobre esos repositorios y guardarlo
   como secreto `PACKAGES_TOKEN`.
3. Definir la variable de Actions `SPLIT_PACKAGES_ENABLED` con el valor `true`.
4. Hacer públicos los cinco repositorios cuando se vayan a registrar en
   Packagist.
5. Registrar cada repositorio en Packagist y activar la integración con GitHub.

## Preparar la versión

Suponiendo la versión `0.3.0`:

1. Actualizar `repositories[0].options.versions` en `composer.json` y en
   `examples/native-php/composer.json`.
2. Actualizar las restricciones entre paquetes a `^0.3` en los `composer.json`
   de `packages/*` que dependan de otro paquete.
3. Actualizar `COMPOSER_ROOT_VERSION` en los flujos de CI.
4. Añadir la sección `## [0.3.0] - AAAA-MM-DD` al `CHANGELOG`.
5. Actualizar el `composer.lock`:

   ```bash
   composer update
   ```

6. Comprobar que todo es coherente:

   ```bash
   composer check:release 0.3.0
   composer ci
   composer test:integration
   ```

7. Ejecutar el recorrido de extremo a extremo:

   ```bash
   php examples/native-php/database/migrate.php
   bash tests/e2e/oidc-flow.sh
   ```

8. Hacer commit y esperar a que la CI de `main` esté en verde.

## Revisar la API pública

Antes de etiquetar, comprobar que:

- Los puntos de entrada documentados siguen siendo `PhpAuth\Core\Auth`,
  `PhpAuth\Core\EmailVerification`, `PdoAuthFactory`, `OidcClient`,
  `OidcClientFactory`, `PhpAuthServiceProvider` y `PhpAuthBundle`.
- Ningún doble de test ni detalle de infraestructura está en `src/`; viven en
  `tests/Support` o en el paquete de persistencia.
- Las excepciones nuevas están en la tabla de la guía de integración.
- La guía de integración y el README describen el comportamiento actual.

Mientras la versión mayor sea `0`, un cambio incompatible puede llegar en una
versión menor, pero debe quedar claro en el `CHANGELOG`.

## Etiquetar

```bash
git tag -a v0.3.0 -m "php-auth 0.3.0"
git push origin v0.3.0
```

La etiqueta dispara dos flujos:

- `Release`: comprueba la coherencia, ejecuta las comprobaciones estáticas y
  unitarias, y crea la release de GitHub con la sección del `CHANGELOG`.
- `Split packages`: copia cada paquete a su repositorio y crea la misma
  etiqueta. Si `SPLIT_PACKAGES_ENABLED` no es `true`, el paso se omite.

## Verificar

1. La release de GitHub existe y sus notas son la sección correcta.
2. Los cinco repositorios divididos tienen la etiqueta `v0.3.0`.
3. Packagist ha actualizado los paquetes.
4. En un proyecto limpio:

   ```bash
   composer require php-auth/core php-auth/persistence-pdo php-auth/oidc-client
   ```

5. La prueba automática de instalación también debe pasar:

   ```bash
   composer test:install
   ```

## Mientras no haya Packagist

`composer test:install` valida los manifiestos, las dependencias y el autoload
con repositorios `path`. Es lo máximo que se puede comprobar sin publicar. La
prueba con `composer require` real solo pasa cuando los repositorios divididos
son públicos y Packagist los conoce.
