<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= htmlspecialchars($title, ENT_QUOTES, 'UTF-8') ?></title>
</head>
<body>
    <main>
        <?php if ($livre === null): ?>
            <h1>Livre introuvable</h1>
            <p>Ce livre n'existe pas dans le catalogue.</p>
        <?php else: ?>
            <h1><?= htmlspecialchars($livre['titre'], ENT_QUOTES, 'UTF-8') ?></h1>
            <dl>
                <dt>Auteur</dt>
                <dd><?= htmlspecialchars($livre['auteur'], ENT_QUOTES, 'UTF-8') ?></dd>
                <dt>Catégorie</dt>
                <dd><?= htmlspecialchars($livre['categorie'], ENT_QUOTES, 'UTF-8') ?></dd>
                <?php if (!empty($livre['description'])): ?>
                    <dt>Description</dt>
                    <dd><?= htmlspecialchars($livre['description'], ENT_QUOTES, 'UTF-8') ?></dd>
                <?php endif; ?>
            </dl>
        <?php endif; ?>
        <p><a href="/livres">Retour au catalogue</a></p>
    </main>
</body>
</html>