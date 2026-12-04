# ADR 0010 — Controles anti-enumeración y rate limiting

- Estado: Aceptado
- Fecha: 2026-12-04

## Contexto

El blueprint (§3.1, §10) exige controles básicos contra la enumeración de
usuarios, mensajes de error prudentes y puntos de extensión para rate limiting,
sin definir su alcance. El core no tiene acceso a la identidad del cliente: no
conoce cabeceras HTTP ni direcciones IP.

## Decisión

### Login

- `LoginUser` lanza `InvalidCredentialsException` si el email no existe, si la
  contraseña no es correcta o si el usuario no tiene credencial local. El
  mensaje es el mismo en los tres casos.
- Cuando no hay usuario o credencial, la contraseña se verifica igualmente
  contra un hash señuelo, para que el tiempo de respuesta no delate si el email
  existe. El señuelo se calcula una vez por instancia del caso de uso.
- Si la contraseña es correcta pero el usuario no puede autenticarse, se lanza
  `UserCannotAuthenticateException`. El estado del usuario solo se revela
  después de demostrar que se conoce la contraseña.

### Registro

- `RegisterUser` calcula el hash de la contraseña antes de comprobar la
  disponibilidad del email, para que el camino rápido no delate emails ya
  registrados.
- Se lanza `DuplicateEmailException` tanto en la comprobación previa como si la
  restricción única de base de datos detecta el duplicado. La aplicación
  consumidora no debe traducirla a un mensaje que confirme la existencia del
  email.

### Rate limiting

- Existe un contrato opcional `RateLimiterInterface` con un único método
  `consume(string $key)`, que lanza `TooManyAttemptsException` al superar el
  límite.
- `LoginUser` y `RegisterUser` lo reciben como dependencia opcional y lo invocan
  antes de tocar los repositorios, con una clave por email normalizado:
  `login:<email>` y `register:<email>`.
- El límite por IP, que necesita contexto HTTP, corresponde al adaptador.

## Consecuencias

- Un atacante no puede distinguir por mensaje ni por tiempo entre email
  inexistente y contraseña incorrecta.
- El rate limiting por email protege una cuenta concreta frente a fuerza bruta,
  pero no evita la enumeración distribuida: hace falta límite por IP en el
  adaptador.
- El hash señuelo añade una verificación en los intentos contra emails
  inexistentes, que es el coste de igualar tiempos.
