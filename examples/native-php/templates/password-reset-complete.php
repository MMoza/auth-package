<?php if ($error !== null) { ?>
    <p class="error" role="alert"><?= esc($error) ?></p>
<?php } ?>

<p class="muted">Elige la contraseña nueva de tu cuenta.</p>

<form method="post" action="/password-reset/complete" class="form">
    <input type="hidden" name="_csrf" value="<?= esc($csrfToken) ?>">
    <input type="hidden" name="token" value="<?= esc($token) ?>">

    <div class="field">
        <label for="new_password">Nueva contraseña <span class="hint">mínimo 8 caracteres</span></label>
        <input type="password" id="new_password" name="new_password" autocomplete="new-password" minlength="8" required>
    </div>

    <button class="button" type="submit">Guardar contraseña</button>
</form>

<p class="form-links"><a href="/login">Volver al inicio de sesión</a></p>
