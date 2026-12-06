<?php if ($notice !== null) { ?>
    <p class="notice" role="status"><?= esc($notice) ?></p>
<?php } ?>

<?php if ($error !== null) { ?>
    <p class="error" role="alert"><?= esc($error) ?></p>
<?php } ?>

<div class="stack">
    <section class="card">
        <h2>Sesión actual</h2>
        <dl class="definitions">
            <dt>Usuario</dt>
            <dd><code><?= esc($userId) ?></code></dd>

            <dt>Sesión</dt>
            <dd><code><?= esc($sessionId) ?></code></dd>

            <dt>Expira</dt>
            <dd><?= esc($expiresAt) ?></dd>
        </dl>

        <form method="post" action="/logout" class="form form--inline">
            <input type="hidden" name="_csrf" value="<?= esc($csrfToken) ?>">
            <button class="button button--ghost" type="submit">Cerrar sesión</button>
        </form>
    </section>

    <section class="card">
        <h2>Identidades vinculadas</h2>

        <?php if ($linkedProviders === []) { ?>
            <p class="muted">No tienes identidades externas vinculadas.</p>
        <?php } ?>

        <?php foreach ($linkedProviders as $provider) { ?>
            <form method="post" action="/profile/identities/unlink" class="form form--inline">
                <input type="hidden" name="_csrf" value="<?= esc($csrfToken) ?>">
                <input type="hidden" name="provider" value="<?= esc($provider) ?>">

                <div class="field">
                    <label for="unlink-<?= esc($provider) ?>">Contraseña actual</label>
                    <input type="password" id="unlink-<?= esc($provider) ?>" name="current_password" autocomplete="current-password" required>
                </div>

                <button class="button button--ghost" type="submit">Desvincular <?= esc($provider) ?></button>
            </form>
        <?php } ?>

        <?php if ($availableProviders !== []) { ?>
            <h3>Vincular una identidad</h3>
            <p class="muted">Vincular un proveedor exige tu contraseña actual.</p>

            <?php foreach ($availableProviders as $provider) { ?>
                <form method="post" action="/profile/identities/link" class="form form--inline">
                    <input type="hidden" name="_csrf" value="<?= esc($csrfToken) ?>">
                    <input type="hidden" name="provider" value="<?= esc($provider) ?>">

                    <div class="field">
                        <label for="link-<?= esc($provider) ?>">Contraseña actual</label>
                        <input type="password" id="link-<?= esc($provider) ?>" name="current_password" autocomplete="current-password" required>
                    </div>

                    <button class="button" type="submit">Vincular <?= esc($provider) ?></button>
                </form>
            <?php } ?>
        <?php } ?>
    </section>

    <section class="card">
        <h2>Contraseña</h2>

        <?php if ($hasLocalPassword) { ?>
            <p class="muted">Cambiar la contraseña cerrará todas tus sesiones.</p>
            <p><a class="button button--ghost" href="/profile/password">Cambiar la contraseña</a></p>
        <?php } else { ?>
            <p class="muted">Tu cuenta solo puede autenticarse con un proveedor. Para establecer una
                contraseña, el proveedor te pedirá autenticarte de nuevo.</p>

            <?php foreach ($linkedProviders as $provider) { ?>
                <form method="post" action="/profile/password/setup" class="form form--inline">
                    <input type="hidden" name="_csrf" value="<?= esc($csrfToken) ?>">
                    <input type="hidden" name="provider" value="<?= esc($provider) ?>">
                    <button class="button" type="submit">Verificar con <?= esc($provider) ?></button>
                </form>
            <?php } ?>
        <?php } ?>
    </section>
</div>
