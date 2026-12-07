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
        <?php if (!empty($error)): ?>
            <p role="alert"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p>
        <?php endif; ?>
        <form method="post" action="/inscription">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
            <p>
                <label for="nom">Nom</label><br>
                <input id="nom" name="nom" type="text" autocomplete="name" maxlength="120" required>
            </p>
            <p>
                <label for="email">Adresse e-mail</label><br>
                <input id="email" name="email" type="email" autocomplete="email" maxlength="254" required>
            </p>
            <p>
                <label for="password">Mot de passe (8 caractères minimum)</label><br>
                <input id="password" name="password" type="password" autocomplete="new-password" minlength="8" required>
            </p>
            <p>
                <label for="password_confirmation">Confirmer le mot de passe</label><br>
                <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" minlength="8" required>
            </p>
            <button type="submit">Créer le compte</button>
        </form>
        <p><a href="/connexion">Déjà inscrit ? Se connecter</a></p>
        <p><a href="/">Retour à l’accueil</a></p>
    </main>
</body>
</html>