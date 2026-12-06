<?php if ($error !== null) { ?>
    <p class="error"><?= e($error) ?></p>
<?php } ?>

<form method="post" action="/register/complete">
    <input type="hidden" name="_csrf" value="<?= e($csrfToken) ?>">
    <input type="hidden" name="token" value="<?= e($token) ?>">

    <label for="password">Contraseña (mínimo 8 caracteres)</label>
    <input type="password" id="password" name="password" autocomplete="new-password" minlength="8" required>

    <button type="submit">Activar cuenta</button>
</form>

<p><a href="/login">Volver al inicio de sesión</a></p>
