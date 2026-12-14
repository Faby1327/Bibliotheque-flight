<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= htmlspecialchars($title, ENT_QUOTES, 'UTF-8') ?></title>
    <link rel="stylesheet" href="/css/app.css">
</head>
<body>
<div class="auth-page">
    <aside class="auth-brand" aria-label="Librairie">
        <p class="name">Librairie</p>
        <span class="underline"></span>
        <p class="tagline">Découvrez notre collection de livres</p>
    </aside>

    <main class="auth-main">
        <section class="auth-card">
            <h1><?= htmlspecialchars($title, ENT_QUOTES, 'UTF-8') ?></h1>
            <p class="subtitle">Accédez à votre compte pour commander vos livres.</p>

            <?php if (!empty($message)): ?>
                <p class="message" role="status"><?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?></p>
            <?php endif; ?>
            <?php if (!empty($error)): ?>
                <p class="error" role="alert"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p>
            <?php endif; ?>

            <form method="post" action="/connexion">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">

                <label for="email">Adresse e-mail
                    <span class="field">
                        <svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/></svg>
                        <input id="email" name="email" type="email" autocomplete="email" placeholder="vous@exemple.com" required>
                    </span>
                </label>

                <label for="password">Mot de passe
                    <span class="field has-toggle">
                        <svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><rect x="4" y="11" width="16" height="10" rx="2"/><path d="M8 11V8a4 4 0 0 1 8 0v3"/></svg>
                        <input id="password" name="password" type="password" autocomplete="current-password" required>
                        <button class="toggle" type="button" data-toggle="password" aria-label="Afficher le mot de passe" aria-pressed="false">
                            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/></svg>
                        </button>
                    </span>
                </label>

                <button class="button button-primary submit" type="submit">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M15 3h3a3 3 0 0 1 3 3v12a3 3 0 0 1-3 3h-3"/><path d="m10 17 5-5-5-5"/><path d="M15 12H3"/></svg>
                    Se connecter
                </button>
            </form>

            <details class="verification-resend">
                <summary>Renvoyer le lien de vérification</summary>
                <form method="post" action="/verification-email/renvoyer">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                    <label for="verification-email">Adresse e-mail
                        <input id="verification-email" name="email" type="email" maxlength="254"
                               value="<?= htmlspecialchars($verificationEmail ?? '', ENT_QUOTES, 'UTF-8') ?>" required>
                    </label>
                    <button class="button button-primary submit" type="submit">Renvoyer le lien</button>
                </form>
            </details>

            <nav class="auth-links">
                <a href="/inscription">Créer un compte</a>
                <a href="/mot-de-passe-oublie">Mot de passe oublié ?</a>
            </nav>
        </section>
    </main>
</div>

<script>
    document.querySelectorAll('[data-toggle]').forEach(function (btn) {
        var input = document.getElementById(btn.getAttribute('data-toggle'));
        if (!input) return;
        btn.addEventListener('click', function () {
            var show = input.type === 'password';
            input.type = show ? 'text' : 'password';
            btn.setAttribute('aria-pressed', show ? 'true' : 'false');
            btn.setAttribute('aria-label', show ? 'Masquer le mot de passe' : 'Afficher le mot de passe');
        });
    });
</script>
<script src="/js/app.js" defer></script>
</body>
</html>
