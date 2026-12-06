<?php if ($error !== null) { ?>
    <p class="error"><?= e($error) ?></p>
<?php } ?>

<p>Te enviaremos un enlace para que elijas tu contraseña.</p>

<form method="post" action="/register">
    <input type="hidden" name="_csrf" value="<?= e($csrfToken) ?>">
    <label for="email">Email</label>
    <input type="email" id="email" name="email" value="<?= e($email) ?>" autocomplete="email" required>

    <button type="submit">Crear cuenta</button>
</form>

<p><a href="/login">Ya tengo cuenta</a></p>
