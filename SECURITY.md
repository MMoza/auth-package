# Política de seguridad

`php-auth` es una librería de autenticación: un fallo aquí compromete las
cuentas de las aplicaciones que la usan.

## Cómo informar de un problema

No abras una incidencia pública. Informa por un canal privado al responsable del
repositorio, con:

- qué falla y por qué cree que es un problema de seguridad;
- los pasos para reproducirlo, con la versión del paquete y de PHP;
- el impacto que has observado.

Se acusará recibo y se responderá con el plan de corrección. Si el informe
resulta ser un problema real, se publicará una versión corregida y se
mencionará el aviso en las notas de la versión, sin detallar la explotación.

## Versiones

El proyecto sigue versionado semántico por paquete. La rama `main` es la única
que recibe correcciones de seguridad. La primera versión etiquetada es `0.1.0`;
mientras la versión mayor sea `0`, una versión menor puede incluir cambios
incompatibles.

## Qué se considera un problema de seguridad

- Autenticación que se puede eludir o suplantar.
- Fuga de credenciales, tokens de sesión o hashes.
- Enumeración de usuarios que las medidas del proyecto deberían evitar.
- Validación incompleta de un ID Token.
- Elevación de privilegios en la vinculación de identidades.

Un comportamiento documentado como limitation conocida, por ejemplo que el
transporte del token es responsabilidad de la aplicación, no es un fallo de la
librería. Si tienes dudas, pregunta antes de informar.

## Buenas prácticas para quien integra

La [guía de integración](docs/getting-started/usage.md) incluye una lista de
comprobación: HTTPS, atributos de las cookies, CSRF, límite de intentos por IP,
purga de datos caducados y secreto del estado de OpenID Connect.
