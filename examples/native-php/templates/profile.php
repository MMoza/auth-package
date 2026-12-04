<dl>
    <dt>Usuario</dt>
    <dd><code><?= e($userId) ?></code></dd>

    <dt>Sesión</dt>
    <dd><code><?= e($sessionId) ?></code></dd>

    <dt>Expira</dt>
    <dd><?= e($expiresAt) ?></dd>
</dl>

<p><a href="/profile/password">Cambiar la contraseña</a></p>

<form method="post" action="/logout">
    <input type="hidden" name="_csrf" value="<?= e($csrfToken) ?>">
    <button type="submit">Cerrar sesión</button>
</form>
