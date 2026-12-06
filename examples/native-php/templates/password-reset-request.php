<?php if ($error !== null) { ?>
    <p class="error" role="alert"><?= esc($error) ?></p>
<?php } ?>

<p class="muted">Escribe tu email y te enviaremos un enlace para elegir una contraseña nueva.</p>

<form method="post" action="/password-reset" class="form">
    <input type="hidden" name="_csrf" value="<?= esc($csrfToken) ?>">

    <div class="field">
        <label for="email">Email</label>
        <input type="email" id="email" name="email" autocomplete="email" placeholder="tu@ejemplo.com" required>
    </div>

    <button class="button" type="submit">Enviar enlace</button>
</form>

<p class="form-links"><a href="/login">Volver al inicio de sesión</a></p>
