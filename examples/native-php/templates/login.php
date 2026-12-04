<?php if ($notice !== null) { ?>
    <p class="notice"><?= e($notice) ?></p>
<?php } ?>

<?php if ($error !== null) { ?>
    <p class="error"><?= e($error) ?></p>
<?php } ?>

<form method="post" action="/login">
    <input type="hidden" name="_csrf" value="<?= e($csrfToken) ?>">
    <label for="email">Email</label>
    <input type="email" id="email" name="email" value="<?= e($email) ?>" autocomplete="email" required>

    <label for="password">Contraseña</label>
    <input type="password" id="password" name="password" autocomplete="current-password" required>

    <button type="submit">Iniciar sesión</button>
</form>

<p><a href="/register">Crear una cuenta</a></p>
