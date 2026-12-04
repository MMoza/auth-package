<?php if ($error !== null) { ?>
    <p class="error"><?= e($error) ?></p>
<?php } ?>

<form method="post" action="/register">
    <input type="hidden" name="_csrf" value="<?= e($csrfToken) ?>">
    <label for="email">Email</label>
    <input type="email" id="email" name="email" value="<?= e($email) ?>" autocomplete="email" required>

    <label for="password">Contraseña (mínimo 8 caracteres)</label>
    <input type="password" id="password" name="password" autocomplete="new-password" minlength="8" required>

    <button type="submit">Crear cuenta</button>
</form>

<p><a href="/login">Ya tengo cuenta</a></p>
