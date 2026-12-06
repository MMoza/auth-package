# ADR 0023 — Registro con verificación de email

- Estado: Aceptado
- Fecha: 2026-12-06

## Contexto

El registro directo crea la cuenta con una contraseña, pero no comprueba que
quien se registra controle el buzón. Cualquiera puede dar de alta la dirección de
otra persona. Si después esa persona intenta registrarse, se encuentra con un
email ya ocupado, y si recupera la contraseña, hereda una cuenta creada por un
tercero.

Tampoco hay forma de entregar el enlace de activación: el core no tiene
transporte de correo. La recuperación de contraseña ya resolvió ese problema con
un contrato de remitente y un token de un solo uso, y este flujo lo reutiliza.

## Decisión

### Alta en dos pasos

- `startRegistration()` crea la cuenta en estado `pending-verification`, sin
  contraseña, y entrega un enlace para elegirla.
- `completeRegistration()` valida el token, aplica la política de contraseña,
  crea la credencial, activa la cuenta y borra la solicitud, todo en una
  transacción.
- La contraseña se elige desde el enlace, no antes de verificar. Así, quien
  controla el buzón es quien termina siendo dueño de la cuenta.
- Una cuenta pendiente no puede iniciar sesión ni restablecer la contraseña.
- Una cuenta ya activa o deshabilitada no recibe un enlace de activación.

### Estado pendiente

- `UserStatus` gana `pending-verification`, que no permite autenticarse.
- `User::registerPending()` crea la cuenta y `User::verifyEmail()` la activa.
  `verifyEmail()` solo es válido desde `pending-verification`.
- La migración `0006` amplía la columna `status` y su restricción; la `0007`
  crea `email_verification_requests`.

### Token y solicitud

- `EmailVerificationToken` son 32 bytes aleatorios en base64url, con 256 bits de
  entropía. Solo se almacena su hash SHA-256.
- `EmailVerificationPolicy` fija la vida del token en 24 horas por defecto.
- Una cuenta tiene como máximo una solicitud pendiente: la clave primaria de la
  tabla es `user_id`, y una solicitud nueva sustituye a la anterior.
- El token es de un solo uso y la fila se borra al completar el registro.

### Remitente

- El core define `EmailVerificationSenderInterface`, con un único método
  `send(Email $recipient, EmailVerificationToken $token)`.
- La aplicación decide el transporte, el texto y la URL. El core no construye
  URLs ni envía correos.
- La configuración se agrupa en `EmailVerification`, que reúne repositorio,
  remitente y política. Sin ella, `register()` sigue creando cuentas activas
  directamente y `startRegistration()` lanza
  `EmailVerificationUnavailableException`.
- Con verificación configurada, `register()` lanza
  `RegistrationRequiresVerificationException` para que nadie cree una cuenta
  activa saltándose el flujo.

### Anti-enumeración

- `startRegistration()` responde igual si el email no existe, si ya está
  registrado, si está deshabilitado o si está pendiente.
- El token se genera siempre, aunque no llegue a usarse; solo se persiste y se
  envía cuando la cuenta puede registrarse.
- El limitador se consulta con una clave por email normalizado
  (`registration:<email>`). La aplicación añade el límite por IP.

## Consecuencias

- Cada aplicación debe implementar el remitente. El ejemplo escribe el mensaje
  en un fichero para poder probar el flujo sin servidor de correo.
- El enlace lleva el token en la URL, que es inevitable en un correo. La
  aplicación debe evitar que esa URL acabe en logs o en la cabecera `Referer`.
- Una cuenta pendiente ocupa su email hasta que se completa, se deshabilita o se
  borra. La cuenta no se purga sola: hace falta una tarea programada, que el ADR
  0024 resuelve con una retención de siete días desde la última solicitud.
- Pedir el registro varias veces para la misma cuenta pendiente reenvía el
  enlace y sustituye el token anterior.
- El login federado no cambia: sigue aprovisionando cuentas activas, porque el
  proveedor ya autenticó la identidad.
