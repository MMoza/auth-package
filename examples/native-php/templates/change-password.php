<?php if ($error !== null) { ?>
    <p class="error" role="alert"><?= esc($error) ?></p>
<?php } ?>

<p class="muted">Al cambiar la contraseña se cerrarán todas tus sesiones.</p>

<form method="post" action="/profile/password" class="form">
    <input type="hidden" name="_csrf" value="<?= esc($csrfToken) ?>">

    <div class="field">
        <label for="current_password">Contraseña actual</label>
        <input type="password" id="current_password" name="current_password" autocomplete="current-password" required>
    </div>

    <div class="field">
        <label for="new_password">Nueva contraseña <span class="hint">mínimo 8 caracteres</span></label>
        <input type="password" id="new_password" name="new_password" autocomplete="new-password" minlength="8" required>
    </div>

    <button class="button" type="submit">Cambiar contraseña</button>
</form>

<p class="form-links"><a href="/profile">Volver</a></p>
