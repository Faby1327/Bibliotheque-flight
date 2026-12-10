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
            <p class="subtitle">Créez votre compte pour commander vos livres.</p>

            <?php if (!empty($error)): ?>
                <p class="error" role="alert"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p>
            <?php endif; ?>

            <form method="post" action="/inscription">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">

                <label for="nom">Nom
                    <span class="field">
                        <svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M4 21c0-4.4 3.6-7 8-7s8 2.6 8 7"/></svg>
                        <input id="nom" name="nom" type="text" autocomplete="name" maxlength="120" placeholder="Votre nom" required>
                    </span>
                </label>

                <label for="email">Adresse e-mail
                    <span class="field">
                        <svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/></svg>
                        <input id="email" name="email" type="email" autocomplete="email" maxlength="254" placeholder="vous@exemple.com" required>
                    </span>
                </label>

                <label for="password">Mot de passe (8 caractères minimum)
                    <span class="field has-toggle">
                        <svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><rect x="4" y="11" width="16" height="10" rx="2"/><path d="M8 11V8a4 4 0 0 1 8 0v3"/></svg>
                        <input id="password" name="password" type="password" autocomplete="new-password" minlength="8" required>
                        <button class="toggle" type="button" data-toggle="password" aria-label="Afficher le mot de passe" aria-pressed="false">
                            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/></svg>
                        </button>
                    </span>
                </label>

                <label for="password_confirmation">Confirmer le mot de passe
                    <span class="field has-toggle">
                        <svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><rect x="4" y="11" width="16" height="10" rx="2"/><path d="M8 11V8a4 4 0 0 1 8 0v3"/></svg>
                        <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" minlength="8" required>
                        <button class="toggle" type="button" data-toggle="password_confirmation" aria-label="Afficher le mot de passe" aria-pressed="false">
                            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/></svg>
                        </button>
                    </span>
                </label>

                <button class="button button-primary submit" type="submit">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="10" cy="8" r="4"/><path d="M2 21c0-4 3.6-7 8-7 1.6 0 3 .4 4.2 1"/><path d="M19 14v6M16 17h6"/></svg>
                    Créer le compte
                </button>
            </form>

            <nav class="auth-links">
                <a href="/connexion">Déjà inscrit ? Se connecter</a>
                <a href="/livres">Retour au catalogue</a>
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
</body>
</html>
