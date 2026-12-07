<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= htmlspecialchars($title) ?></title>
</head>
<body>
    <main>
        <h1><?= htmlspecialchars($title) ?></h1>
        <p>Template Flight PHP prêt avec SQLite.</p>
        <p><a href="/livres">Consulter le catalogue</a></p>
        <?php if (!empty($_SESSION['auth_user'])): ?>
            <p>Connecté en tant que <?= htmlspecialchars($_SESSION['auth_user']['nom'], ENT_QUOTES, 'UTF-8') ?></p>
            <form method="post" action="/deconnexion">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                <button type="submit">Se déconnecter</button>
            </form>
        <?php else: ?>
            <p><a href="/connexion">Se connecter</a></p>
            <p><a href="/inscription">Créer un compte</a></p>
        <?php endif; ?>
    </main>
</body>
</html>
