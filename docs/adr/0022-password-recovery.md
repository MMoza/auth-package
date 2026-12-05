# ADR 0022 — Recuperación de contraseña

- Estado: Aceptado
- Fecha: 2026-12-05

## Contexto

Con el MVP anterior, quien olvidaba la contraseña se quedaba fuera de su cuenta:
no había forma de restablecerla. El core no tiene transporte de correo, y el
blueprint no define cómo se entregan los mensajes.

## Decisión

### Transporte

- El core define `PasswordResetSenderInterface`, con un único método
  `send(Email $recipient, PasswordResetToken $token)`.
- La aplicación decide el transporte, el texto y la URL del enlace. El core no
  construye URLs ni envía correos.
- `Auth::requestPasswordReset()` lanza `PasswordResetUnavailableException` si no
  hay remitente configurado.

### Token

- `PasswordResetToken` son 32 bytes aleatorios en base64url, con 256 bits de
  entropía. Solo se almacena su hash SHA-256.
- Un token caduca a los 30 minutos por defecto (`PasswordResetPolicy`), es de un
  solo uso y solo vale para la cuenta que lo solicitó.
- Una cuenta tiene como máximo una solicitud pendiente: la clave primaria de la
  tabla es `user_id`, y una solicitud nueva sustituye a la anterior.

### Solicitud

- `RequestPasswordReset` responde igual si el email no existe, si la cuenta está
  deshabilitada o si la cuenta existe: no permite enumerar usuarios.
- El token se genera siempre, para que el tiempo no delate si el email existe;
  solo se persiste y se envía cuando la cuenta puede autenticarse.
- El limitador se consulta con una clave por email normalizado.

### Restablecimiento

- `ResetPassword` valida el token (formato, existencia y caducidad), aplica la
  política de contraseña, crea o actualiza la credencial, borra la solicitud y
  revoca todas las sesiones, todo en una transacción.
- Una cuenta federada sin contraseña local obtiene una aquí.

## Consecuencias

- Cada aplicación debe implementar el remitente. El ejemplo escribe el mensaje en
  un fichero, para poder probar el flujo sin servidor de correo.
- El enlace de restablecimiento lleva el token en la URL. Es el uso necesario de
  un enlace de correo, y la aplicación debe evitar que esa URL acabe en logs o
  cabeceras de referencia.
- Una solicitud pendiente no se invalida cuando la contraseña cambia por otra
  vía: caduca sola o se consume. El token solo llega al buzón de la cuenta.
- El límite por IP, que evita el envío masivo de correos, lo aplica la
  aplicación.
