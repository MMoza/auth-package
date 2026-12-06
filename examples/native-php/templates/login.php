<?php if ($notice !== null) { ?>
    <p class="notice" role="status"><?= esc($notice) ?></p>
<?php } ?>

<?php if ($error !== null) { ?>
    <p class="error" role="alert"><?= esc($error) ?></p>
<?php } ?>

<form method="post" action="/login" class="form">
    <input type="hidden" name="_csrf" value="<?= esc($csrfToken) ?>">

    <div class="field">
        <label for="email">Email</label>
        <input type="email" id="email" name="email" value="<?= esc($email) ?>" autocomplete="email" placeholder="tu@ejemplo.com" required>
    </div>

    <div class="field">
        <label for="password">Contraseña</label>
        <input type="password" id="password" name="password" autocomplete="current-password" required>
    </div>

    <button class="button" type="submit">Iniciar sesión</button>
</form>

<?php if ($oidcProviders !== []) { ?>
    <div class="divider"><span>o continúa con</span></div>

    <div class="provider-list">
        <?php foreach ($oidcProviders as $provider) { ?>
            <a class="button button--ghost" href="/oidc/<?= esc($provider) ?>">Continuar con <?= esc($provider) ?></a>
        <?php } ?>
    </div>
<?php } ?>

<div class="form-links">
    <p><a href="/register">Crear una cuenta</a></p>
    <p><a href="/password-reset">¿Olvidaste tu contraseña?</a></p>
</div>
