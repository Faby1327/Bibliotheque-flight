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
        <p class="tagline">Choisissez un nouveau mot de passe</p>
    </aside>

    <main class="auth-main">
        <section class="auth-card">
            <h1><?= htmlspecialchars($title, ENT_QUOTES, 'UTF-8') ?></h1>

            <?php if ($error !== null): ?>
                <p class="error" role="alert"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p>
            <?php endif; ?>

            <?php if (!$validToken): ?>
                <p>Demandez un nouveau lien pour réinitialiser votre mot de passe.</p>
                <nav class="auth-links">
                    <a href="/mot-de-passe-oublie">Demander un nouveau lien</a>
                    <a href="/connexion">Retour à la connexion</a>
                </nav>
            <?php else: ?>
                <p class="subtitle">Le nouveau mot de passe doit contenir au moins 8 caractères.</p>
                <form method="post" action="/mot-de-passe-reinitialiser">
                    <input type="hidden" name="csrf_token"
                           value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                    <input type="hidden" name="token"
                           value="<?= htmlspecialchars($token, ENT_QUOTES, 'UTF-8') ?>">

                    <label for="new_password">Nouveau mot de passe
                        <span class="field">
                            <input id="new_password" name="new_password" type="password"
                                   autocomplete="new-password" minlength="8" required
                                   aria-invalid="<?= isset($errors['new_password']) ? 'true' : 'false' ?>"
                                   <?= isset($errors['new_password']) ? 'aria-describedby="new-password-error"' : '' ?>>
                        </span>
                        <?php if (isset($errors['new_password'])): ?>
                            <span class="field-error" id="new-password-error" role="alert">
                                <?= htmlspecialchars($errors['new_password'], ENT_QUOTES, 'UTF-8') ?>
                            </span>
                        <?php endif; ?>
                    </label>

                    <label for="password_confirmation">Confirmer le nouveau mot de passe
                        <span class="field">
                            <input id="password_confirmation" name="password_confirmation" type="password"
                                   autocomplete="new-password" minlength="8" required
                                   aria-invalid="<?= isset($errors['password_confirmation']) ? 'true' : 'false' ?>"
                                   <?= isset($errors['password_confirmation']) ? 'aria-describedby="confirmation-error"' : '' ?>>
                        </span>
                        <?php if (isset($errors['password_confirmation'])): ?>
                            <span class="field-error" id="confirmation-error" role="alert">
                                <?= htmlspecialchars($errors['password_confirmation'], ENT_QUOTES, 'UTF-8') ?>
                            </span>
                        <?php endif; ?>
                    </label>

                    <button class="button button-primary submit" type="submit">Enregistrer le nouveau mot de passe</button>
                </form>

                <nav class="auth-links">
                    <a href="/connexion">Retour à la connexion</a>
                </nav>
            <?php endif; ?>
        </section>
    </main>
</div>
<script src="/js/app.js" defer></script>
</body>
</html>
