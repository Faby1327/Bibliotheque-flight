<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= htmlspecialchars($title, ENT_QUOTES, 'UTF-8') ?></title>
</head>
<body>
    <main>
        <h1><?= htmlspecialchars($title, ENT_QUOTES, 'UTF-8') ?></h1>
        <?php if (!empty($message)): ?>
            <p role="status"><?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?></p>
        <?php endif; ?>
        <?php if (!empty($error)): ?>
            <p role="alert"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p>
        <?php endif; ?>
        <form method="post" action="/connexion">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
            <p>
                <label for="email">Adresse e-mail</label><br>
                <input id="email" name="email" type="email" autocomplete="email" required>
            </p>
            <p>
                <label for="password">Mot de passe</label><br>
                <input id="password" name="password" type="password" autocomplete="current-password" required>
            </p>
            <button type="submit">Se connecter</button>
        </form>
        <p><a href="/inscription">Créer un compte</a></p>
        <p><a href="/">Retour à l’accueil</a></p>
    </main>
</body>
</html>