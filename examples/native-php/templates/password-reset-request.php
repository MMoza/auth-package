<?php if ($error !== null) { ?>
    <p class="error"><?= e($error) ?></p>
<?php } ?>

<p>Escribe tu email y te enviaremos un enlace para elegir una contraseña nueva.</p>

<form method="post" action="/password-reset">
    <input type="hidden" name="_csrf" value="<?= e($csrfToken) ?>">

    <label for="email">Email</label>
    <input type="email" id="email" name="email" autocomplete="email" required>

    <button type="submit">Enviar enlace</button>
</form>

<p><a href="/login">Volver al inicio de sesión</a></p>
