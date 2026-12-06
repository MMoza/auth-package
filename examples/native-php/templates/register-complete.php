<?php if ($error !== null) { ?>
    <p class="error" role="alert"><?= esc($error) ?></p>
<?php } ?>

<p class="muted">Elige la contraseña con la que iniciarás sesión.</p>

<form method="post" action="/register/complete" class="form">
    <input type="hidden" name="_csrf" value="<?= esc($csrfToken) ?>">
    <input type="hidden" name="token" value="<?= esc($token) ?>">

    <div class="field">
        <label for="password">Contraseña <span class="hint">mínimo 8 caracteres</span></label>
        <input type="password" id="password" name="password" autocomplete="new-password" minlength="8" required>
    </div>

    <button class="button" type="submit">Activar cuenta</button>
</form>

<p class="form-links"><a href="/login">Volver al inicio de sesión</a></p>
