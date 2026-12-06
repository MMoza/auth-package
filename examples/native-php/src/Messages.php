<?php

declare(strict_types=1);

namespace PhpAuth\Example\NativePhp;

/**
 * Messages shown to the user. None of them reveals whether an email address
 * exists (ADR 0010).
 */
final class Messages
{
    public const string INVALID_CREDENTIALS = 'El email o la contraseña no son correctos.';
    public const string CANNOT_AUTHENTICATE = 'Esta cuenta no puede iniciar sesión en este momento.';
    public const string TOO_MANY_ATTEMPTS = 'Demasiados intentos. Espera unos minutos e inténtalo de nuevo.';
    public const string INVALID_EMAIL = 'El email no es válido.';
    public const string VERIFICATION_SENT = 'Si el email es válido, te hemos enviado un enlace para crear la cuenta.';
    public const string INVALID_VERIFICATION_TOKEN = 'El enlace no es válido, ha caducado o ya se ha usado. Pide uno nuevo.';
    public const string WEAK_PASSWORD = 'La contraseña debe tener al menos 8 caracteres.';
    public const string WRONG_CURRENT_PASSWORD = 'La contraseña actual no es correcta.';
    public const string UNEXPECTED_ERROR = 'Se ha producido un error inesperado.';
    public const string NOT_FOUND = 'La página solicitada no existe.';
    public const string ACCOUNT_CREATED = 'Cuenta creada. Ya puedes iniciar sesión.';
    public const string LOGGED_OUT = 'Sesión cerrada.';
    public const string PASSWORD_CHANGED = 'Contraseña actualizada. Inicia sesión de nuevo.';
    public const string OIDC_UNAVAILABLE = 'El proveedor de identidad no está disponible en este momento.';
    public const string OIDC_FAILED = 'No se ha podido completar la autenticación con el proveedor.';
    public const string OIDC_LINKING_REQUIRED = 'Ya existe una cuenta con ese email. Inicia sesión con tu contraseña y vincula el proveedor desde tu perfil.';
    public const string OIDC_ALREADY_LINKED = 'Esa identidad ya está vinculada a otra cuenta.';
    public const string OIDC_LINKED = 'Identidad vinculada.';
    public const string IDENTITY_UNLINKED = 'Identidad desvinculada. Inicia sesión de nuevo.';
    public const string LINK_EXPIRED = 'La vinculación ha caducado. Inténtalo de nuevo desde tu perfil.';
    public const string LOCAL_PASSWORD_REQUIRED = 'Tu cuenta no tiene contraseña local, así que no puede vincular ni desvincular identidades.';
    public const string IDENTITY_NOT_LINKED = 'Esa identidad no está vinculada a tu cuenta.';
    public const string PASSWORD_SET = 'Contraseña establecida. Ya puedes iniciar sesión con ella.';
    public const string PASSWORD_ALREADY_SET = 'Tu cuenta ya tiene una contraseña local.';
    public const string PASSWORD_SETUP_EXPIRED = 'La verificación con el proveedor ha caducado. Inténtalo de nuevo.';
    public const string RESET_REQUESTED = 'Si el email corresponde a una cuenta, te hemos enviado un enlace para restablecer la contraseña.';
    public const string PASSWORD_RESET_DONE = 'Contraseña restablecida. Inicia sesión con la nueva.';
    public const string INVALID_RESET_TOKEN = 'El enlace no es válido, ha caducado o ya se ha usado. Pide uno nuevo.';
}
