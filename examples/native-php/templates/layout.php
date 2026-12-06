<?php
$template ??= '';
$title ??= 'php-auth';
$isAuth = in_array($template, [
    'login',
    'register',
    'register-complete',
    'change-password',
    'password-reset-request',
    'password-reset-complete',
    'set-password',
    'error',
], true);
$documentTitle = str_contains($title, 'php-auth') ? $title : $title . ' · php-auth';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light dark">
    <title><?= esc($documentTitle) ?></title>
    <link rel="stylesheet" href="/assets/app.css">
    <script src="/assets/app.js" defer></script>
</head>
<body>
<a class="skip-link" href="#contenido">Saltar al contenido</a>

<header class="site-header">
    <div class="container header-inner">
        <a class="brand" href="/" aria-label="php-auth, inicio">
            <span class="brand-mark" aria-hidden="true">&gt;_</span>
            <span>php-auth</span>
        </a>

        <nav class="nav-links" aria-label="Principal">
            <a href="/#docs">Documentación</a>
            <a href="https://github.com/MMoza/auth-package" rel="noopener" target="_blank">GitHub</a>
        </nav>

        <div class="nav-actions">
            <button class="theme-toggle" type="button" data-theme-toggle aria-label="Cambiar tema">
                <span aria-hidden="true">◐</span>
            </button>
            <a class="button button--ghost button--small" href="/login">Entrar</a>
        </div>
    </div>
</header>

<main id="contenido" class="site-main<?= $isAuth ? ' site-main--auth' : '' ?>">
    <div class="container">
        <?php if ($isAuth) { ?>
            <div class="card auth-card">
        <?php } ?>

        <?php if (!($hideHeading ?? false)) { ?>
            <h1 class="page-title"><?= esc($title) ?></h1>
        <?php } ?>

        <?= $content ?>

        <?php if ($isAuth) { ?>
            </div>
        <?php } ?>
    </div>
</main>

<footer class="site-footer">
    <div class="container footer-inner">
        <p><span class="brand-mark" aria-hidden="true">&gt;_</span> php-auth · MIT</p>
        <nav aria-label="Enlaces del proyecto">
            <a href="https://github.com/MMoza/auth-package/blob/main/docs/getting-started/usage.md" rel="noopener" target="_blank">Integración</a>
            <a href="https://github.com/MMoza/auth-package/blob/main/SECURITY.md" rel="noopener" target="_blank">Seguridad</a>
            <a href="https://github.com/MMoza/auth-package" rel="noopener" target="_blank">Código</a>
        </nav>
    </div>
</footer>
</body>
</html>
