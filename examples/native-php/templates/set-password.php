<?php if ($error !== null) { ?>
    <p class="error" role="alert"><?= esc($error) ?></p>
<?php } ?>

<p class="muted">El proveedor ha confirmado tu identidad. Elige la contraseña con la que
    podrás iniciar sesión sin el proveedor.</p>

<form method="post" action="/profile/password/set" class="form">
    <input type="hidden" name="_csrf" value="<?= esc($csrfToken) ?>">
    <input type="hidden" name="proof" value="<?= esc($proof) ?>">

    <div class="field">
        <label for="new_password">Nueva contraseña <span class="hint">mínimo 8 caracteres</span></label>
        <input type="password" id="new_password" name="new_password" autocomplete="new-password" minlength="8" required>
    </div>

    <button class="button" type="submit">Establecer contraseña</button>
</form>

<p class="form-links"><a href="/profile">Cancelar</a></p>
