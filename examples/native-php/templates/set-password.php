<?php if ($error !== null) { ?>
    <p class="error"><?= e($error) ?></p>
<?php } ?>

<p>El proveedor ha confirmado tu identidad. Elige la contraseña con la que
    podrás iniciar sesión sin el proveedor.</p>

<form method="post" action="/profile/password/set">
    <input type="hidden" name="_csrf" value="<?= e($csrfToken) ?>">
    <input type="hidden" name="proof" value="<?= e($proof) ?>">

    <label for="new_password">Nueva contraseña (mínimo 8 caracteres)</label>
    <input type="password" id="new_password" name="new_password" autocomplete="new-password" minlength="8" required>

    <button type="submit">Establecer contraseña</button>
</form>

<p><a href="/profile">Cancelar</a></p>
