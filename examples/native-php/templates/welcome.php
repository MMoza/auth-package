<?php
$repository = 'https://github.com/MMoza/auth-package';
$blob = $repository . '/blob/main/';
?>
<section class="hero">
    <div class="hero-copy">
        <p class="eyebrow">PHP 8.4 · sin framework · MIT</p>
        <h1>Autenticación sólida.<br><span class="accent">Sin ataduras.</span></h1>
        <p class="lead">
            Registro, sesiones, recuperación de contraseña, verificación de email
            y OpenID Connect en paquetes pequeños. El core no conoce tu framework;
            tú decides el transporte, las vistas y el correo.
        </p>

        <div class="hero-actions">
            <?php if ($authenticated) { ?>
                <a class="button" href="/profile">Ir a tu perfil</a>
                <a class="button button--ghost" href="/login">Cambiar de cuenta</a>
            <?php } else { ?>
                <a class="button" href="/register">Crear una cuenta</a>
                <a class="button button--ghost" href="/login">Iniciar sesión</a>
            <?php } ?>
        </div>

        <ul class="meta-list" aria-label="Características">
            <li>Argon2id</li>
            <li>Tokens opacos</li>
            <li>PKCE + ID Token</li>
            <li>MySQL 8.4</li>
        </ul>
    </div>

    <div class="terminal" aria-label="Ejemplo de uso">
        <div class="terminal-bar">
            <span class="terminal-dot terminal-dot--red"></span>
            <span class="terminal-dot terminal-dot--yellow"></span>
            <span class="terminal-dot terminal-dot--green"></span>
            <span class="terminal-title">login.php</span>
        </div>
        <pre><code><span class="code-comment">// La aplicación decide cómo transportar el token.</span>
$result = $auth-&gt;login($email, $password);

setcookie(
    <span class="code-string">'session'</span>,
    $result-&gt;token-&gt;toString(),
    [
        <span class="code-string">'httponly'</span> =&gt; true,
        <span class="code-string">'secure'</span> =&gt; true,
        <span class="code-string">'samesite'</span> =&gt; <span class="code-string">'Lax'</span>,
    ],
);

$session = $auth-&gt;validateSession($token);</code></pre>
    </div>
</section>

<section class="section" aria-labelledby="features-title">
    <div class="section-heading">
        <p class="eyebrow">Qué incluye</p>
        <h2 id="features-title">Piezas pequeñas, responsabilidades claras</h2>
    </div>

    <div class="grid grid--features">
        <article class="card feature">
            <h3>Core independiente</h3>
            <p>Dominio, casos de uso y contratos sin framework, sin ORM y sin cookies. Fácil de probar y de auditar.</p>
        </article>

        <article class="card feature">
            <h3>Persistencia PDO</h3>
            <p>Repositorios, transacciones y migraciones versionadas para MySQL 8.4. El SQL se puede revisar y publicar.</p>
        </article>

        <article class="card feature">
            <h3>OpenID Connect</h3>
            <p>Authorization Code Flow con PKCE, validación de firma, emisor, audiencia, nonce y tiempos.</p>
        </article>

        <article class="card feature">
            <h3>Sesiones seguras</h3>
            <p>Token opaco de 256 bits, solo se guarda su hash. Expiración absoluta, tiempo de inactividad y revocación.</p>
        </article>

        <article class="card feature">
            <h3>Contraseñas</h3>
            <p>Argon2id, rehash automático, cambio de contraseña y recuperación con token de un solo uso.</p>
        </article>

        <article class="card feature">
            <h3>Laravel y Symfony</h3>
            <p>Adaptadores que solo cablean el core, la configuración y las migraciones. Las rutas siguen siendo tuyas.</p>
        </article>
    </div>
</section>

<section class="section" aria-labelledby="start-title">
    <div class="section-heading">
        <p class="eyebrow">Empezar</p>
        <h2 id="start-title">Tres pasos hasta la primera sesión</h2>
    </div>

    <div class="steps">
        <article class="step">
            <span class="step-number">01</span>
            <h3>Instala el core</h3>
            <pre class="code"><code>composer require php-auth/core</code></pre>
        </article>

        <article class="step">
            <span class="step-number">02</span>
            <h3>Añade persistencia</h3>
            <pre class="code"><code>composer require php-auth/persistence-pdo</code></pre>
        </article>

        <article class="step">
            <span class="step-number">03</span>
            <h3>Crea la fachada</h3>
            <pre class="code"><code>$auth = PdoAuthFactory::create($pdo);</code></pre>
        </article>
    </div>

    <p class="note">
        ¿Usas Laravel o Symfony? Los adaptadores registran <code>Auth</code> y las
        migraciones en el contenedor:
        <code>php artisan php-auth:migrate</code> o
        <code>php bin/console php-auth:migrate</code>.
    </p>
</section>

<section class="section" id="docs" aria-labelledby="docs-title">
    <div class="section-heading">
        <p class="eyebrow">Documentación</p>
        <h2 id="docs-title">Todo lo necesario para integrarlo</h2>
    </div>

    <div class="grid grid--docs">
        <a class="card card--link" href="<?= esc($blob) ?>docs/getting-started/usage.md" rel="noopener" target="_blank">
            <span class="card-kicker">Guía</span>
            <h3>Integración</h3>
            <p>Cookies, CSRF, rutas, flujos de registro y recuperación, y lista de comprobación en producción.</p>
        </a>

        <a class="card card--link" href="<?= esc($blob) ?>docs/getting-started/laravel.md" rel="noopener" target="_blank">
            <span class="card-kicker">Adaptador</span>
            <h3>Laravel 13</h3>
            <p>Service provider, configuración publicada, migraciones y comandos de mantenimiento.</p>
        </a>

        <a class="card card--link" href="<?= esc($blob) ?>docs/getting-started/symfony.md" rel="noopener" target="_blank">
            <span class="card-kicker">Adaptador</span>
            <h3>Symfony 7.4 LTS</h3>
            <p>Bundle, configuración YAML, servicios en el contenedor y comandos de consola.</p>
        </a>

        <a class="card card--link" href="<?= esc($blob) ?>docs/adr/" rel="noopener" target="_blank">
            <span class="card-kicker">Decisiones</span>
            <h3>ADRs</h3>
            <p>Las decisiones de arquitectura y seguridad, con su contexto y sus consecuencias.</p>
        </a>

        <a class="card card--link" href="<?= esc($blob) ?>SECURITY.md" rel="noopener" target="_blank">
            <span class="card-kicker">Política</span>
            <h3>Seguridad</h3>
            <p>Qué se considera una vulnerabilidad, cómo informar y qué versiones reciben correcciones.</p>
        </a>

        <a class="card card--link" href="<?= esc($blob) ?>CHANGELOG.md" rel="noopener" target="_blank">
            <span class="card-kicker">Versiones</span>
            <h3>Changelog</h3>
            <p>Qué cambia en cada versión, incluidas las limitaciones conocidas.</p>
        </a>
    </div>
</section>

<section class="section section--cta">
    <div class="card cta">
        <div>
            <p class="eyebrow">Empieza ahora</p>
            <h2>Una base de autenticación que puedes leer entera</h2>
            <p>Sin magia, sin cajas negras y sin atar tu aplicación a un framework.</p>
        </div>
        <div class="cta-actions">
            <a class="button" href="/register">Crear una cuenta</a>
            <a class="button button--ghost" href="<?= esc($repository) ?>" rel="noopener" target="_blank">Ver el código</a>
        </div>
    </div>
</section>
