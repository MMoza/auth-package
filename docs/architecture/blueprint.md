# php-auth --- Architecture & MVP Blueprint

> Documento de referencia para iniciar el desarrollo de `php-auth` con
> un agente de IA.
>
> Estado: definición inicial del proyecto\
> Nombre provisional: `php-auth`\
> Enfoque: librería PHP de autenticación agnóstica del framework

------------------------------------------------------------------------

## 1. Objetivo del proyecto

`php-auth` será una librería PHP reutilizable para incorporar
autenticación de usuarios en aplicaciones desarrolladas con PHP nativo,
Laravel o Symfony.

El proyecto debe comenzar con un **core independiente del framework** y
evolucionar mediante paquetes y adaptadores. La aplicación PHP nativa
será el primer entorno de integración y demostración, no el lugar donde
viva la lógica de autenticación.

### Visión a largo plazo

El producto contempla dos capacidades diferenciadas:

1.  **Authentication Client (objetivo inicial):** las aplicaciones
    consumidoras delegan la autenticación en proveedores externos ---por
    ejemplo, Google, Microsoft o Keycloak--- o utilizan autenticación
    local.
2.  **Identity Provider (posible evolución futura):** una instalación de
    `php-auth` centraliza identidades y permite que otras aplicaciones
    deleguen en ella su autenticación mediante protocolos estándar.

La segunda capacidad no forma parte del MVP. La arquitectura inicial
debe evitar decisiones que la hagan inviable, pero no debe incorporar
prematuramente complejidad propia de un servidor de identidad.

------------------------------------------------------------------------

## 2. Principios y decisiones arquitectónicas

### Decisiones aceptadas

  -----------------------------------------------------------------------
  Área                                Decisión
  ----------------------------------- -----------------------------------
  Lenguaje                            PHP

  Versión mínima inicial              PHP 8.2+, pendiente de validar la
                                      matriz de compatibilidad al
                                      publicar

  Distribución                        Paquetes Composer

  Repositorio                         Monorepo

  Arquitectura                        Core independiente, separación por
                                      capas y puertos/adaptadores

  Frameworks                          Ninguno como dependencia del core

  Primer entorno de integración       PHP nativo

  Persistencia inicial                Adaptador PDO, separado del core

  Base de datos de referencia         MySQL 8

  Identificadores                     UUID v7

  Email                               Único global en el MVP

  Sesiones                            Stateful, con expiración absoluta y
                                      por inactividad contempladas en el
                                      modelo

  Política inicial de expiración      Sencilla; soportar ambas
                                      modalidades en el diseño

  SSO                                 Cliente de proveedores externos
                                      como evolución prioritaria

  Protocolo SSO prioritario           OpenID Connect (OIDC)

  Identity Provider propio            Futuro, fuera del MVP
  -----------------------------------------------------------------------

### Principios de diseño

-   **Framework agnostic:** el core no debe depender de Laravel, Symfony
    ni de sus contenedores, ORM, sesiones o mecanismos HTTP.
-   **Dependency Inversion:** el dominio y los casos de uso dependen de
    contratos, no de implementaciones.
-   **Separación de responsabilidades:** dominio, aplicación,
    infraestructura y adaptadores deben tener límites explícitos.
-   **Seguridad por defecto:** tokens impredecibles, almacenamiento
    seguro de credenciales, validación rigurosa y errores que no filtren
    información.
-   **Composición sobre herencia:** evitar jerarquías complejas y
    abstracciones innecesarias.
-   **Pragmatismo:** no implementar extensibilidad especulativa.
    Introducir contratos cuando exista una responsabilidad real que
    desacoplar.
-   **Estándares antes que protocolos propios:** no diseñar criptografía
    ni protocolos de autenticación desde cero.

------------------------------------------------------------------------

## 3. Alcance funcional

### 3.1 MVP: autenticación local

El primer MVP debe permitir:

-   Registrar un usuario con email y contraseña.
-   Garantizar que el email sea único globalmente.
-   Almacenar contraseñas mediante un algoritmo de hashing seguro.
-   Verificar credenciales e iniciar sesión.
-   Crear una sesión stateful con un token opaco.
-   Validar una sesión a partir de su token.
-   Cerrar la sesión actual.
-   Revocar una sesión concreta.
-   Revocar todas las sesiones de un usuario.
-   Cambiar la contraseña.
-   Invalidar las sesiones existentes tras un cambio de contraseña,
    según la política definida.
-   Aplicar controles básicos contra enumeración de usuarios.
-   Dejar puntos de extensión para rate limiting.

### 3.2 Primera evolución: SSO como cliente

El diseño contempla incorporar un paquete de cliente OIDC que permita:

-   Iniciar un flujo de autenticación con un proveedor.
-   Gestionar el callback.
-   Validar `state` y `nonce`.
-   Utilizar Authorization Code Flow con PKCE.
-   Intercambiar el código por tokens.
-   Validar el ID Token conforme a OIDC.
-   Resolver la identidad externa y vincularla a un usuario local.
-   Crear una sesión local de `php-auth` después de autenticar
    correctamente al usuario.

La sesión de la aplicación debe seguir siendo responsabilidad de
`php-auth`; no debe depender de conservar el access token del proveedor
como sesión local.

**Importante:** OAuth 2.0 por sí solo es un protocolo de autorización,
no un protocolo de autenticación. Para login federado, utilizar OpenID
Connect.

### 3.3 Fuera del MVP

-   Cliente OIDC implementado.
-   SAML 2.0.
-   LDAP / Active Directory.
-   Servidor OIDC propio / Identity Provider.
-   OAuth authorization server.
-   Social login adicional a través de proveedores OIDC.
-   Passkeys / WebAuthn.
-   MFA / TOTP / SMS / email OTP.
-   Roles y permisos.
-   Autorización de operaciones sensibles.
-   Panel de administración.
-   UI de login integrada en el core.
-   JWT como mecanismo de sesión local.

Estas capacidades podrán evaluarse en fases posteriores. No deben
introducirse como dependencias o requisitos implícitos del MVP.

------------------------------------------------------------------------

## 4. Estructura inicial del repositorio

Se propone un monorepo Composer. Crear únicamente los paquetes
necesarios para el MVP; los paquetes futuros pueden aparecer más
adelante.

``` text
php-auth/
├── packages/
│   ├── auth-core/
│   │   ├── src/
│   │   │   ├── Domain/
│   │   │   │   ├── Identity/
│   │   │   │   ├── Credentials/
│   │   │   │   └── Session/
│   │   │   ├── Application/
│   │   │   │   ├── Register/
│   │   │   │   ├── Login/
│   │   │   │   ├── Logout/
│   │   │   │   ├── RevokeSession/
│   │   │   │   ├── RevokeAllSessions/
│   │   │   │   └── ChangePassword/
│   │   │   └── Contracts/
│   │   │       ├── Persistence/
│   │   │       ├── Security/
│   │   │       ├── Clock/
│   │   │       └── Transaction/
│   │   ├── tests/
│   │   └── composer.json
│   │
│   └── auth-persistence-pdo/
│       ├── src/
│       ├── tests/
│       └── composer.json
│
├── examples/
│   └── native-php/
│       ├── public/
│       ├── config/
│       ├── database/
│       └── composer.json
│
├── docs/
│   ├── architecture/
│   ├── adr/
│   └── getting-started/
│
├── tests/
├── composer.json
├── phpunit.xml
├── phpstan.neon
├── .php-cs-fixer.dist.php
├── .gitignore
└── README.md
```

Paquetes previstos para fases posteriores:

``` text
packages/
├── auth-adapter-psr/
├── auth-adapter-laravel/
├── auth-adapter-symfony/
└── auth-oidc-client/
```

Posible paquete futuro, independiente del cliente OIDC:

``` text
packages/
└── auth-oidc-provider/
```

No crear estos paquetes hasta que exista una necesidad concreta y un
alcance definido.

------------------------------------------------------------------------

## 5. Límites de responsabilidad

### `auth-core`

Contiene:

-   Entidades y Value Objects.
-   Reglas e invariantes del dominio.
-   Casos de uso.
-   Contratos que necesita la aplicación.
-   Orquestación de autenticación y sesiones.

No contiene:

-   Consultas SQL ni PDO.
-   Código HTTP o controladores.
-   Acceso a `$_SESSION`, cookies o variables globales.
-   Clases de Laravel o Symfony.
-   Dependencias de ORM.
-   Configuración específica de infraestructura.

### `auth-persistence-pdo`

Contiene implementaciones PDO de los repositorios y el mapeo entre el
modelo de dominio y la persistencia.

### `examples/native-php`

Es una aplicación consumidora real y pequeña. Debe demostrar el
registro, login, validación de sesión y logout, pero no debe convertirse
en una segunda implementación del core.

### Adaptadores de framework

Cuando se implementen, conectarán el paquete con el ciclo de vida y las
convenciones del framework correspondiente. No deben duplicar las reglas
de negocio.

------------------------------------------------------------------------

## 6. Modelo de dominio inicial

El siguiente modelo es una base de diseño. Antes de implementarlo,
definir invariantes, comportamiento y tests de cada objeto.

### 6.1 User

Responsabilidad: representar la identidad local de una persona usuaria.

Atributos propuestos:

-   `id: UserId`
-   `email: Email`
-   `status: UserStatus`
-   `createdAt: DateTimeImmutable`
-   `updatedAt: DateTimeImmutable`

Invariantes iniciales:

-   El identificador es inmutable.
-   El email se normaliza mediante una política explícita y consistente.
-   El email es único globalmente, garantizado también por una
    restricción de base de datos.
-   Los cambios de estado se realizan mediante comportamiento explícito,
    no modificando propiedades arbitrariamente.

### 6.2 Credential

Responsabilidad: representar las credenciales locales asociadas a un
usuario.

Atributos propuestos:

-   `id: CredentialId`
-   `userId: UserId`
-   `passwordHash: HashedPassword`
-   `createdAt: DateTimeImmutable`
-   `updatedAt: DateTimeImmutable`

La contraseña en texto plano no debe persistirse ni formar parte de la
entidad después del proceso de hashing.

### 6.3 Session

Responsabilidad: representar una sesión local autenticada.

Atributos propuestos:

-   `id: SessionId`
-   `userId: UserId`
-   `tokenHash: HashedSessionToken`
-   `createdAt: DateTimeImmutable`
-   `lastActivityAt: DateTimeImmutable`
-   `expiresAt: DateTimeImmutable`
-   `revokedAt: ?DateTimeImmutable`

Invariantes y comportamiento:

-   Una sesión revocada no es válida.
-   Una sesión expirada no es válida.
-   El token en claro solo se entrega al consumidor en el momento de
    crear la sesión.
-   En persistencia solo se almacena el hash del token.
-   El modelo contempla expiración absoluta y por inactividad.
-   La primera política de expiración será sencilla y configurable; no
    implementar todavía políticas complejas.

### 6.4 Identidades federadas: diseño para la evolución OIDC

Cuando se incorpore SSO, añadir un concepto separado de
`ExternalIdentity` o `FederatedIdentity`.

Atributos conceptuales:

-   `userId`: usuario local vinculado.
-   `providerId`: proveedor de identidad.
-   `subject`: identificador estable del usuario en el proveedor.
-   `createdAt`.

La combinación `providerId + subject` debe ser única.

No vincular automáticamente cuentas únicamente porque coincida el email.
La vinculación debe basarse en una identidad externa validada y en un
proceso de asociación seguro.

No es necesario implementar esta entidad en el MVP si todavía no existe
un caso de uso federado, pero sí mantener separadas la identidad local y
la autenticación que la ha validado.

------------------------------------------------------------------------

## 7. Value Objects y contratos

### Value Objects iniciales

``` text
Identity/
├── UserId.php
├── Email.php
└── UserStatus.php

Credentials/
├── CredentialId.php
└── HashedPassword.php

Session/
├── SessionId.php
├── SessionToken.php
└── HashedSessionToken.php
```

Los identificadores deben representar UUID v7. La generación debe quedar
desacoplada mediante un contrato, en lugar de acoplar las entidades a
una biblioteca concreta.

### Contratos iniciales

``` text
Contracts/
├── Persistence/
│   ├── UserRepositoryInterface.php
│   ├── CredentialRepositoryInterface.php
│   └── SessionRepositoryInterface.php
│
├── Security/
│   ├── PasswordHasherInterface.php
│   ├── SessionTokenGeneratorInterface.php
│   └── IdGeneratorInterface.php
│
├── Clock/
│   └── ClockInterface.php
│
└── Transaction/
    └── TransactionManagerInterface.php
```

Responsabilidades:

  -----------------------------------------------------------------------
  Contrato                            Responsabilidad
  ----------------------------------- -----------------------------------
  `UserRepositoryInterface`           Recuperar y persistir usuarios;
                                      buscar por email e ID

  `CredentialRepositoryInterface`     Recuperar y persistir credenciales

  `SessionRepositoryInterface`        Crear, recuperar y revocar sesiones

  `PasswordHasherInterface`           Generar y verificar hashes de
                                      contraseñas

  `SessionTokenGeneratorInterface`    Generar tokens opacos
                                      criptográficamente seguros

  `IdGeneratorInterface`              Generar identificadores UUID v7

  `ClockInterface`                    Proporcionar el instante actual

  `TransactionManagerInterface`       Delimitar transacciones sin acoplar
                                      Application a PDO
  -----------------------------------------------------------------------

Los métodos concretos y sus tipos de retorno deben definirse al diseñar
cada caso de uso. Evitar crear interfaces genéricas sin consumidores
reales.

------------------------------------------------------------------------

## 8. Casos de uso del MVP

### RegisterUser

Responsabilidades:

1.  Recibir los datos necesarios para el registro.
2.  Validar y normalizar el email.
3.  Comprobar la disponibilidad del email.
4.  Generar el hash de la contraseña.
5.  Crear el usuario y la credencial.
6.  Persistir ambos de forma atómica.

La restricción única de base de datos es la garantía definitiva frente a
condiciones de carrera. La comprobación previa no la sustituye.

### LoginUser

Responsabilidades:

1.  Buscar el usuario por email.
2.  Recuperar su credencial.
3.  Verificar la contraseña.
4.  Comprobar que el usuario puede autenticarse.
5.  Generar un token de sesión aleatorio.
6.  Persistir únicamente el hash del token.
7.  Crear la sesión con la política de expiración configurada.
8.  Devolver el resultado necesario para que el adaptador entregue el
    token al cliente.

Los errores no deben permitir distinguir de forma sencilla entre email
inexistente y contraseña incorrecta.

### LogoutUser

Revocar la sesión actual.

### RevokeSession

Revocar una sesión concreta, comprobando que pertenece al usuario
correspondiente cuando aplique.

### RevokeAllSessions

Revocar todas las sesiones activas de un usuario.

### ChangePassword

Actualizar el hash de la contraseña y aplicar la política acordada de
invalidación de sesiones existentes.

------------------------------------------------------------------------

## 9. Persistencia inicial

El adaptador PDO utilizará MySQL 8 como base de datos de referencia.

Tablas iniciales orientativas:

### `users`

-   `id`
-   `email`
-   `status`
-   `created_at`
-   `updated_at`

Índices y restricciones:

-   Clave primaria sobre `id`.
-   Restricción única global sobre el email normalizado.

### `credentials`

-   `id`
-   `user_id`
-   `password_hash`
-   `created_at`
-   `updated_at`

Restricciones:

-   Clave primaria sobre `id`.
-   Clave foránea a `users.id`.
-   Definir si se permite una sola credencial local por usuario en el
    MVP; la propuesta inicial es una.

### `sessions`

-   `id`
-   `user_id`
-   `token_hash`
-   `created_at`
-   `last_activity_at`
-   `expires_at`
-   `revoked_at`

Restricciones e índices:

-   Clave primaria sobre `id`.
-   Clave foránea a `users.id`.
-   Índice para recuperar sesiones por usuario.
-   Índice para localizar una sesión por hash de token.

La longitud, codificación y tipo SQL de UUID y hashes deben quedar
documentados en la implementación. No asumir que todos los motores
tendrán exactamente el mismo esquema; el adaptador PDO inicial puede
centrarse en MySQL.

------------------------------------------------------------------------

## 10. Requisitos de seguridad

La autenticación es un componente sensible. Cada funcionalidad debe
incluir tests de seguridad relevantes.

### Contraseñas

-   Utilizar `password_hash()` y `password_verify()`.
-   Evaluar Argon2id cuando esté disponible y configurar parámetros
    razonables.
-   Utilizar `password_needs_rehash()` para permitir actualizar hashes.
-   No implementar algoritmos propios.
-   No registrar contraseñas en logs ni excepciones.

### Tokens y sesiones

-   Generar tokens con `random_bytes()`.
-   No utilizar UUID como secreto de sesión.
-   Guardar solo el hash del token.
-   Utilizar comparación segura cuando corresponda.
-   Revocar sesiones de forma explícita.
-   Aplicar expiración absoluta y contemplar expiración por inactividad.
-   No exponer tokens en logs, URLs innecesarias o mensajes de error.

### Aplicaciones web

Los adaptadores deberán documentar cómo transportar el token de sesión
de forma segura. Para cookies de navegador, contemplar:

-   `Secure`.
-   `HttpOnly`.
-   `SameSite` apropiado.
-   Protección CSRF cuando el mecanismo de transporte lo requiera.
-   Rotación o renovación de sesión cuando corresponda.

El core no debe manipular directamente cookies ni cabeceras HTTP.

### Registro y login

-   Evitar enumeración de usuarios.
-   Incorporar rate limiting mediante una abstracción cuando se defina
    su alcance.
-   Mantener mensajes externos de error prudentes.
-   Gestionar transacciones y condiciones de carrera.
-   No confiar únicamente en validaciones realizadas en memoria para
    garantizar unicidad.

### SSO futuro

Cuando se implemente OIDC:

-   Utilizar librerías maduras para las operaciones criptográficas y
    validación de tokens.
-   Authorization Code Flow con PKCE.
-   Validar `state`, `nonce`, issuer, audience, firma, expiración y
    demás claims requeridos.
-   Verificar cuidadosamente discovery y endpoints del proveedor.
-   No confiar en el email como identificador único de una identidad
    externa.
-   No aceptar tokens sin validación completa.

------------------------------------------------------------------------

## 11. API pública y experiencia de integración

La API pública debe ser pequeña, explícita y estable. No exponer
detalles internos de repositorios ni obligar al consumidor a conocer la
estructura del dominio.

Ejemplo conceptual, no contrato definitivo:

``` php
$result = $auth->login(
    email: Email::fromString($email),
    password: $password,
);
```

Antes de cerrar la API, decidir si los consumidores trabajarán con DTOs
de entrada/salida o con Value Objects públicos. Evitar exponer entidades
mutables.

El ejemplo PHP nativo debe mostrar cómo configurar dependencias,
ejecutar casos de uso y gestionar el token de sesión sin introducir
lógica de autenticación propia.

------------------------------------------------------------------------

## 12. Herramientas y calidad

Herramientas propuestas:

  Herramienta      Propósito
  ---------------- ----------------------------------------
  Composer         Dependencias, autoload y paquetes
  PHPUnit          Tests unitarios e integración
  PHPStan          Análisis estático
  PHP-CS-Fixer     Estilo consistente
  PDO              Acceso a base de datos en el adaptador
  MySQL 8          Base de datos de referencia
  GitHub Actions   Integración continua

Configurar CI desde el principio para ejecutar:

1.  Instalación de dependencias.
2.  Validación de Composer.
3.  Tests unitarios.
4.  Tests de integración cuando exista infraestructura.
5.  PHPStan.
6.  PHP-CS-Fixer en modo de verificación.

La matriz real de versiones PHP y dependencias deberá validarse antes de
publicar una versión estable.

------------------------------------------------------------------------

## 13. Estrategia de testing

### Unit tests

-   Value Objects.
-   Invariantes de entidades.
-   Reglas de expiración y revocación.
-   Casos de uso mediante dobles de los contratos.

### Integration tests

-   Repositorios PDO.
-   Mapeo de datos.
-   Restricciones e índices.
-   Transacciones.
-   Compatibilidad con MySQL.

### Contract tests

Verificar que cada implementación de repositorio cumple el
comportamiento definido por su interfaz.

### Security tests

-   Contraseña incorrecta.
-   Usuario inexistente.
-   Usuario deshabilitado.
-   Token inválido.
-   Sesión expirada.
-   Sesión revocada.
-   Revocación global.
-   Cambio de contraseña e invalidación de sesiones.
-   Intentos de registro duplicado y condiciones de carrera relevantes.

Los tests deben ser deterministas. Utilizar un reloj controlable
mediante `ClockInterface`, no depender de pausas o del reloj real.

------------------------------------------------------------------------

## 14. Plan de implementación

### Sprint 0 --- Preparación

-   Crear repositorio.
-   Configurar monorepo Composer y repositorios locales `path`.
-   Crear `auth-core` y `auth-persistence-pdo`.
-   Configurar autoload PSR-4.
-   Configurar PHPUnit, PHPStan y PHP-CS-Fixer.
-   Configurar GitHub Actions.
-   Documentar convenciones y decisiones.

### Sprint 1 --- Dominio

-   Implementar UUID v7 e `IdGeneratorInterface`.
-   Implementar `Email` y `UserId`.
-   Implementar `UserStatus`.
-   Implementar `User`.
-   Implementar `Credential` y sus Value Objects.
-   Implementar `Session` y sus Value Objects.
-   Escribir tests unitarios de invariantes.

### Sprint 2 --- Aplicación

-   Definir contratos de repositorio.
-   Definir `ClockInterface`.
-   Definir `PasswordHasherInterface`.
-   Definir `SessionTokenGeneratorInterface`.
-   Diseñar y probar `RegisterUser`.
-   Diseñar y probar `LoginUser`.

### Sprint 3 --- Persistencia y sesiones

-   Implementar adaptadores PDO.
-   Crear esquema y migraciones SQL iniciales.
-   Añadir transacciones.
-   Implementar logout y revocaciones.
-   Implementar cambio de contraseña.
-   Añadir tests de integración.

### Sprint 4 --- Ejemplo funcional

-   Configurar aplicación PHP nativa.
-   Crear registro, login, zona protegida y logout.
-   Gestionar el token de forma segura en el ejemplo.
-   Documentar instalación y configuración.
-   Revisar la API pública.

### Evoluciones posteriores

1.  Cliente OIDC.
2.  Adaptador PSR y adaptadores Laravel/Symfony según necesidades
    reales.
3.  MFA y otros métodos de autenticación, tras definir su alcance.
4.  Cliente SAML o integración LDAP si existe demanda.
5.  Identity Provider OIDC propio como paquete y proyecto de alcance
    independiente.

------------------------------------------------------------------------

## 15. Instrucciones para el agente de IA

El agente que implemente el proyecto debe respetar estas reglas:

### Antes de modificar código

1.  Leer este documento completo.
2.  Revisar la estructura y los archivos existentes.
3.  Identificar las decisiones ya tomadas.
4.  Proponer un plan pequeño para la tarea solicitada.
5.  No asumir que una funcionalidad futura forma parte del MVP.

### Durante la implementación

-   Mantener `auth-core` independiente de frameworks e infraestructura.
-   No introducir Laravel, Symfony ni ORM en el core.
-   No implementar SSO ni Identity Provider hasta que se solicite
    expresamente.
-   No inventar abstracciones sin una necesidad demostrable.
-   Preferir tipos explícitos, objetos inmutables cuando tenga sentido y
    `DateTimeImmutable`.
-   Aplicar separación de responsabilidades y Dependency Inversion.
-   Escribir tests junto con cada comportamiento.
-   Mantener los tests deterministas mediante reloj y dependencias
    sustituibles.
-   No almacenar contraseñas ni tokens en claro.
-   No utilizar UUID como secreto criptográfico.
-   No ocultar decisiones de seguridad en helpers genéricos.
-   Documentar decisiones arquitectónicas relevantes mediante ADRs.
-   Mantener nombres, namespaces y contratos coherentes.
-   No añadir dependencias sin explicar su necesidad, mantenimiento e
    impacto.

### Al terminar cada tarea

El agente debe informar:

1.  Qué ha implementado.
2.  Qué decisiones ha tomado y por qué.
3.  Qué archivos ha creado o modificado.
4.  Qué tests ha ejecutado y sus resultados.
5.  Qué riesgos, limitaciones o decisiones quedan pendientes.
6.  Qué tarea pequeña recomienda abordar a continuación.

### Criterio de aceptación

Una tarea no se considera terminada únicamente porque el código esté
escrito. Debe cumplir los tests, el análisis estático aplicable, los
límites arquitectónicos y los requisitos de seguridad correspondientes.

------------------------------------------------------------------------

## 16. Decisiones pendientes que deben resolverse antes de cerrar cada implementación

Este documento fija la dirección, pero no pretende inventar decisiones
que aún no se han tomado. Resolver explícitamente cuando sean
necesarias:

-   Política exacta de normalización y comparación de emails.
-   Política concreta de expiración absoluta e inactividad.
-   Política de renovación y rotación de sesiones.
-   Número de credenciales locales permitidas por usuario.
-   Política de estado y activación de usuarios.
-   Contratos definitivos y forma de los resultados de los casos de uso.
-   Estrategia de migraciones del adaptador PDO.
-   Matriz de compatibilidad PHP y dependencias.
-   Transporte del token y protección CSRF en cada adaptador.
-   Proceso de vinculación y desvinculación de identidades externas.

No bloquear el trabajo en decisiones futuras que no sean necesarias para
la tarea actual. Registrar las decisiones mediante ADR cuando afecten a
la arquitectura.

------------------------------------------------------------------------

## 17. Primera tarea recomendada para el agente

Comenzar exclusivamente con el **Sprint 0 --- Preparación**.

El agente debe:

1.  Inspeccionar el repositorio y comprobar si está vacío o contiene
    archivos.
2.  Proponer la estructura inicial del monorepo.
3.  Crear los `composer.json` mínimos y configurar PSR-4.
4.  Configurar PHPUnit, PHPStan, PHP-CS-Fixer y GitHub Actions.
5.  Añadir un README breve con instrucciones de instalación y
    desarrollo.
6.  Ejecutar las comprobaciones y entregar un resumen.

No implementar todavía entidades, casos de uso, SQL, login ni registro.
La siguiente tarea se centrará en el diseño y los tests del dominio.

------------------------------------------------------------------------

**Regla de oro del proyecto:** construir primero un core pequeño,
seguro, testeable y realmente independiente. La extensibilidad debe
surgir de límites bien definidos, no de anticipar todos los posibles
escenarios.
