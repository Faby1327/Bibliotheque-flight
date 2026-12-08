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
        <p>Bienvenue dans votre librairie.</p>
        <nav>
            <a href="/">Accueil</a>
            <?php if (($_SESSION['auth_user']['role'] ?? null) === 'admin'): ?>
                <a href="/admin/commandes">Commandes</a>
            <?php endif; ?>
        </nav>
        <p><a href="/livres">Consulter le catalogue de livres</a></p>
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
