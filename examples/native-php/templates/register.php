<?php if ($error !== null) { ?>
    <p class="error" role="alert"><?= esc($error) ?></p>
<?php } ?>

<p class="muted">Te enviaremos un enlace para que elijas tu contraseña y actives la cuenta.</p>

<form method="post" action="/register" class="form">
    <input type="hidden" name="_csrf" value="<?= esc($csrfToken) ?>">

    <div class="field">
        <label for="email">Email</label>
        <input type="email" id="email" name="email" value="<?= esc($email) ?>" autocomplete="email" placeholder="tu@ejemplo.com" required>
    </div>

    <button class="button" type="submit">Crear cuenta</button>
</form>

<p class="form-links"><a href="/login">Ya tengo cuenta</a></p>
