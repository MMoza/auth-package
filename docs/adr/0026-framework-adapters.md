# ADR 0026 — Adaptadores de Laravel y Symfony

- Estado: Aceptado
- Fecha: 2026-12-06

## Contexto

El core y sus adaptadores de infraestructura son independientes de framework
(ADR 0001). Para que una aplicación Laravel o Symfony pueda usar `php-auth` sin
escribir el cableado a mano, hacen falta paquetes que traduzcan la configuración
del framework al grafo de objetos del core.

El riesgo de un adaptador es convertirse en una segunda aplicación: rutas,
controladores, vistas y políticas propias que dupliquen el core y queden
desincronizadas. El ejemplo nativo ya demuestra el flujo completo y es el lugar
donde vive la interfaz.

## Decisión

- Se crean dos paquetes, `php-auth/laravel` y `php-auth/symfony`, con el mismo
  alcance: cableado y migraciones.
- Cada adaptador:
  - registra el `PDO`, la fachada `Auth` y `PdoMigrationRunner` en el
    contenedor del framework;
  - traduce su configuración nativa a las políticas del core (sesión,
    recuperación de contraseña, verificación de email y retención de registros
    pendientes);
  - permite conectar remitentes de correo y limitadores mediante el identificador
    de un servicio de la aplicación, sin implementarlos él mismo;
  - publica la configuración y el SQL de migraciones, y ofrece comandos para
    migrar y purgar.
- Los adaptadores no incluyen rutas, controladores, middleware, vistas ni
  autenticación por sesión del framework. El token de sesión sigue siendo
  opaco y lo transporta la aplicación, como en el ejemplo nativo.
- El cliente OpenID Connect no se cablea en los adaptadores: necesita un cliente
  HTTP PSR-18 y un secreto de estado que pertenecen a la aplicación. La
  composición se documenta y se puede copiar del ejemplo.
- Versiones soportadas: Laravel 13 y Symfony 7.4 LTS, con PHP 8.4 o superior.
  Las restricciones de Composer impiden instalar versiones no probadas.
- Las pruebas de los adaptadores construyen el contenedor real de cada framework
  (sin arrancar una aplicación completa) y comprueban que `Auth` se resuelve y
  que los comandos están registrados.
- La interfaz de ejemplo (welcome, `/login` y `/register`) se queda en
  `examples/native-php`. No se publica como paquete de UI y no se duplica en
  Blade ni en Twig.

## Consecuencias

- Una aplicación gana el cableado y las migraciones con una dependencia, pero
  conserva el control de rutas, cookies, CSRF y entrega de correo.
- El core sigue sin conocer Laravel ni Symfony.
- Los adaptadores se publican como paquetes independientes y se dividen desde el
  monorepo igual que el resto (ADR 0025).
- Cualquier funcionalidad de framework que no sea cableado debe justificarse con
  un consumidor real y una decisión nueva.
