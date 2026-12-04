<?php if ($error !== null) { ?>
    <p class="error"><?= e($error) ?></p>
<?php } ?>

<p>Al cambiar la contraseña se cerrarán todas tus sesiones.</p>

<form method="post" action="/profile/password">
    <input type="hidden" name="_csrf" value="<?= e($csrfToken) ?>">
    <label for="current_password">Contraseña actual</label>
    <input type="password" id="current_password" name="current_password" autocomplete="current-password" required>

    <label for="new_password">Nueva contraseña (mínimo 8 caracteres)</label>
    <input type="password" id="new_password" name="new_password" autocomplete="new-password" minlength="8" required>

    <button type="submit">Cambiar contraseña</button>
</form>

<p><a href="/profile">Volver</a></p>
