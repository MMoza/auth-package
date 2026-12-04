<?php if ($notice !== null) { ?>
    <p class="notice"><?= e($notice) ?></p>
<?php } ?>

<?php if ($error !== null) { ?>
    <p class="error"><?= e($error) ?></p>
<?php } ?>

<dl>
    <dt>Usuario</dt>
    <dd><code><?= e($userId) ?></code></dd>

    <dt>Sesión</dt>
    <dd><code><?= e($sessionId) ?></code></dd>

    <dt>Expira</dt>
    <dd><?= e($expiresAt) ?></dd>
</dl>

<?php if (!$hasLocalPassword) { ?>
    <h2>Establecer una contraseña</h2>
    <p>Tu cuenta solo puede autenticarse con un proveedor. Para establecer una
        contraseña, el proveedor te pedirá autenticarte de nuevo.</p>

    <?php foreach ($linkedProviders as $provider) { ?>
        <form method="post" action="/profile/password/setup">
            <input type="hidden" name="_csrf" value="<?= e($csrfToken) ?>">
            <input type="hidden" name="provider" value="<?= e($provider) ?>">
            <button type="submit">Verificar con <?= e($provider) ?></button>
        </form>
    <?php } ?>
<?php } ?>

<h2>Identidades vinculadas</h2>

<?php if ($linkedProviders === []) { ?>
    <p>No tienes identidades externas vinculadas.</p>
<?php } ?>

<?php foreach ($linkedProviders as $provider) { ?>
    <form method="post" action="/profile/identities/unlink">
        <input type="hidden" name="_csrf" value="<?= e($csrfToken) ?>">
        <input type="hidden" name="provider" value="<?= e($provider) ?>">
        <label for="unlink-<?= e($provider) ?>">Contraseña actual</label>
        <input type="password" id="unlink-<?= e($provider) ?>" name="current_password" autocomplete="current-password" required>
        <button type="submit">Desvincular <?= e($provider) ?></button>
    </form>
<?php } ?>

<?php if ($availableProviders !== []) { ?>
    <h2>Vincular una identidad</h2>
    <p>Vincular un proveedor exige tu contraseña actual.</p>

    <?php foreach ($availableProviders as $provider) { ?>
        <form method="post" action="/profile/identities/link">
            <input type="hidden" name="_csrf" value="<?= e($csrfToken) ?>">
            <input type="hidden" name="provider" value="<?= e($provider) ?>">
            <label for="link-<?= e($provider) ?>">Contraseña actual</label>
            <input type="password" id="link-<?= e($provider) ?>" name="current_password" autocomplete="current-password" required>
            <button type="submit">Vincular <?= e($provider) ?></button>
        </form>
    <?php } ?>
<?php } ?>

<?php if ($hasLocalPassword) { ?>
    <p><a href="/profile/password">Cambiar la contraseña</a></p>
<?php } ?>

<form method="post" action="/logout">
    <input type="hidden" name="_csrf" value="<?= e($csrfToken) ?>">
    <button type="submit">Cerrar sesión</button>
</form>
