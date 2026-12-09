<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= htmlspecialchars($title, ENT_QUOTES, 'UTF-8') ?></title>
    <style>
        body { margin: 0; color: #202a35; font: 16px/1.5 sans-serif; }
        main { max-width: 700px; margin: 48px auto; padding: 0 24px; }
        h1 { margin: 0 0 24px; }
        form { display: grid; gap: 16px; }
        label { display: grid; gap: 6px; font-weight: 400; }
        input { box-sizing: border-box; width: 100%; min-height: 44px; padding: 10px; border: 1px solid #aeb8c2; font: inherit; }
        button { justify-self: start; min-height: 42px; padding: 9px 14px; border: 0; color: #fff; background: #176b5b; font: inherit; cursor: pointer; }
        .error { margin: 0; padding: 10px 14px; border-left: 4px solid #b42318; background: #fff1f0; }
        .links { display: flex; flex-wrap: wrap; gap: 12px 20px; margin-top: 22px; }
        @media (max-width: 600px) { main { margin: 28px auto; padding: 0 16px; } }
    </style>
</head>
<body>
    <main>
        <h1><?= htmlspecialchars($title, ENT_QUOTES, 'UTF-8') ?></h1>
        <?php if (!empty($error)): ?>
            <p class="error" role="alert"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p>
        <?php endif; ?>
        <form method="post" action="/inscription">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
            <label for="nom">Nom
                <input id="nom" name="nom" type="text" autocomplete="name" maxlength="120"
                       value="<?= htmlspecialchars($old['nom'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                       aria-invalid="<?= isset($errors['nom']) ? 'true' : 'false' ?>"
                       aria-describedby="<?= isset($errors['nom']) ? 'nom-error' : '' ?>" required>
                <?php if (isset($errors['nom'])): ?>
                    <span class="error" id="nom-error" role="alert"><?= htmlspecialchars($errors['nom'], ENT_QUOTES, 'UTF-8') ?></span>
                <?php endif; ?>
            </label>
            <label for="email">Adresse e-mail
                <input id="email" name="email" type="email" autocomplete="email" maxlength="254"
                       value="<?= htmlspecialchars($old['email'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                       aria-invalid="<?= isset($errors['email']) ? 'true' : 'false' ?>"
                       aria-describedby="<?= isset($errors['email']) ? 'email-error' : '' ?>" required>
                <?php if (isset($errors['email'])): ?>
                    <span class="error" id="email-error" role="alert"><?= htmlspecialchars($errors['email'], ENT_QUOTES, 'UTF-8') ?></span>
                <?php endif; ?>
            </label>
            <label for="password">Mot de passe (8 caractères minimum)
                <input id="password" name="password" type="password" autocomplete="new-password" minlength="8"
                       aria-invalid="<?= isset($errors['password']) ? 'true' : 'false' ?>"
                       aria-describedby="<?= isset($errors['password']) ? 'password-error' : '' ?>" required>
                <?php if (isset($errors['password'])): ?>
                    <span class="error" id="password-error" role="alert"><?= htmlspecialchars($errors['password'], ENT_QUOTES, 'UTF-8') ?></span>
                <?php endif; ?>
            </label>
            <label for="password_confirmation">Confirmer le mot de passe
                <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" minlength="8"
                       aria-invalid="<?= isset($errors['password_confirmation']) ? 'true' : 'false' ?>"
                       aria-describedby="<?= isset($errors['password_confirmation']) ? 'password_confirmation-error' : '' ?>" required>
                <?php if (isset($errors['password_confirmation'])): ?>
                    <span class="error" id="password_confirmation-error" role="alert"><?= htmlspecialchars($errors['password_confirmation'], ENT_QUOTES, 'UTF-8') ?></span>
                <?php endif; ?>
            </label>
            <button type="submit">Créer le compte</button>
        </form>
        <nav class="links">
            <a href="/connexion">Déjà inscrit ? Se connecter</a>
            <a href="/">Retour à l’accueil</a>
        </nav>
    </main>
</body>
</html>