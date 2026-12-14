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
        <p class="tagline">Retrouvez l’accès à votre compte</p>
    </aside>

    <main class="auth-main">
        <section class="auth-card">
            <h1><?= htmlspecialchars($title, ENT_QUOTES, 'UTF-8') ?></h1>
            <p class="subtitle">Saisissez l’adresse e-mail associée à votre compte.</p>

            <?php if ($message !== null): ?>
                <p class="message" role="status"><?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?></p>
            <?php endif; ?>

            <form method="post" action="/mot-de-passe-oublie">
                <input type="hidden" name="csrf_token"
                       value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">

                <label for="email">Adresse e-mail
                    <span class="field">
                        <svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/></svg>
                        <input id="email" name="email" type="email" autocomplete="email" maxlength="254"
                               value="<?= htmlspecialchars($email ?? '', ENT_QUOTES, 'UTF-8') ?>"
                               placeholder="vous@exemple.com" required>
                    </span>
                </label>

                <button class="button button-primary submit" type="submit">Demander un lien</button>
            </form>

            <nav class="auth-links">
                <a href="/connexion">Retour à la connexion</a>
            </nav>
        </section>
    </main>
</div>
<script src="/js/app.js" defer></script>
</body>
</html>
