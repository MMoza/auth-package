<?php if ($error !== null) { ?>
    <p class="error"><?= e($error) ?></p>
<?php } ?>

<form method="post" action="/password-reset/complete">
    <input type="hidden" name="_csrf" value="<?= e($csrfToken) ?>">
    <input type="hidden" name="token" value="<?= e($token) ?>">

    <label for="new_password">Nueva contraseña (mínimo 8 caracteres)</label>
    <input type="password" id="new_password" name="new_password" autocomplete="new-password" minlength="8" required>

    <button type="submit">Guardar contraseña</button>
</form>

<p><a href="/login">Volver al inicio de sesión</a></p>
