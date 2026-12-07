<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= htmlspecialchars($title, ENT_QUOTES, 'UTF-8') ?></title>
    <style>
        body { margin: 0; color: #202a35; font: 16px/1.5 sans-serif; }
        main { max-width: 1000px; margin: 40px auto; padding: 0 20px; }
        h1 { margin-bottom: 24px; }
        .table-wrap { overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; text-align: left; }
        th, td { padding: 12px 14px; border-bottom: 1px solid #d8dee5; }
        th { background: #f1f5f7; }
        .button { display: inline-block; padding: 6px 12px; color: #fff; background: #176b5b; text-decoration: none; }
        .button:hover { background: #105244; }
    </style>
</head>
<body>
    <main>
        <h1><?= htmlspecialchars($title, ENT_QUOTES, 'UTF-8') ?></h1>

        <?php if ($livres === []): ?>
            <p>Aucun livre n'est disponible pour le moment.</p>
        <?php else: ?>
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th scope="col">Titre</th>
                            <th scope="col">Auteur</th>
                            <th scope="col">Catégorie</th>
                            <th scope="col">Détail</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($livres as $livre): ?>
                            <tr>
                                <td><?= htmlspecialchars($livre['titre'], ENT_QUOTES, 'UTF-8') ?></td>
                                <td><?= htmlspecialchars($livre['auteur'], ENT_QUOTES, 'UTF-8') ?></td>
                                <td><?= htmlspecialchars($livre['categorie'], ENT_QUOTES, 'UTF-8') ?></td>
                                <td><a class="button" href="/livres/<?= (int) $livre['id'] ?>">Voir</a></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </main>
</body>
</html>