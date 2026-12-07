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

        <?php if ($livres === []): ?>
            <p>Aucun livre n'est disponible pour le moment.</p>
        <?php else: ?>
            <ul>
                <?php foreach ($livres as $livre): ?>
                    <li>
                        <article>
                            <h2><?= htmlspecialchars($livre['titre'], ENT_QUOTES, 'UTF-8') ?></h2>
                            <p>Auteur : <?= htmlspecialchars($livre['auteur'], ENT_QUOTES, 'UTF-8') ?></p>
                            <p>Catégorie : <?= htmlspecialchars($livre['categorie'], ENT_QUOTES, 'UTF-8') ?></p>
                            <?php if (!empty($livre['description'])): ?>
                                <p><?= htmlspecialchars($livre['description'], ENT_QUOTES, 'UTF-8') ?></p>
                            <?php endif; ?>
                        </article>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </main>
</body>
</html>