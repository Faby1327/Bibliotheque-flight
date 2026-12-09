<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= htmlspecialchars($title, ENT_QUOTES, 'UTF-8') ?></title>
    <style>
        body { margin: 0; color: #202a35; font: 16px/1.5 sans-serif; }
        main { max-width: 1080px; margin: 48px auto; padding: 0 24px; }
        h1 { margin: 0 0 22px; }
        .table-wrap { overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; text-align: left; }
        th, td { padding: 12px 14px; border-bottom: 1px solid #d8dee5; }
        th { background: #f1f5f7; }
        .button { display: inline-block; padding: 6px 12px; color: #fff; background: #176b5b; text-decoration: none; }
        .button:hover { background: #105244; }
        .button-secondary { background: #506170; }
        .actions { display: flex; flex-wrap: wrap; gap: 8px; }
        .toolbar { display: flex; justify-content: space-between; align-items: center; gap: 16px; margin-bottom: 20px; }
        .message { padding: 10px 14px; margin-bottom: 20px; border-left: 4px solid #176b5b; background: #edf7f4; }
        .error { padding: 10px 14px; margin-bottom: 20px; border-left: 4px solid #b42318; background: #fff1f0; }
        .pagination { display: flex; gap: 8px; align-items: center; margin-top: 20px; }
        .pagination a, .pagination span { padding: 6px 10px; border: 1px solid #d8dee5; color: #202a35; text-decoration: none; }
        .pagination [aria-current="page"] { color: #fff; background: #176b5b; border-color: #176b5b; }
        .site-nav { display: flex; flex-wrap: wrap; align-items: center; gap: 14px 20px; margin: 22px 0 28px; padding: 0 0 18px; border-bottom: 1px solid #d8dee5; }
        .site-nav form { margin: 0; }
        .site-nav .identity { margin-left: auto; }
        .filters { display: flex; flex-wrap: wrap; align-items: end; gap: 16px 20px; margin-bottom: 26px; padding: 18px; background: #f3f6f7; border: 1px solid #d8dee5; }
        .filters label { display: grid; flex: 1 1 150px; gap: 7px; min-width: 140px; font-weight: 600; }
        .filters label:first-child { flex: 2 1 230px; }
        .filters input, .filters select { box-sizing: border-box; width: 100%; min-height: 42px; padding: 8px 10px; border: 1px solid #aeb8c2; background: #fff; font: inherit; }
        .filters button { min-height: 42px; padding: 8px 14px; border: 0; color: #fff; background: #176b5b; font: inherit; cursor: pointer; }
        .filters > a { padding: 9px 4px; }
        @media (max-width: 600px) {
            main { margin: 28px auto; padding: 0 16px; }
            .site-nav .identity { margin-left: 0; }
            .filters { padding: 14px; }
            .filters label, .filters label:first-child { flex-basis: 100%; }
        }
    </style>
</head>
<body>
    <main>
        <h1><?= htmlspecialchars($title, ENT_QUOTES, 'UTF-8') ?></h1>
        <div class="toolbar">
            <span><?= (int) $nombrePages ?> page<?= $nombrePages > 1 ? 's' : '' ?></span>
            <?php if (($_SESSION['auth_user']['role'] ?? null) === 'admin'): ?>
            <a class="button" href="/livres/nouveau">Ajouter un livre</a>
            <?php endif; ?>
        </div>

        <?php if (!empty($message)): ?>
            <p class="message"><?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?></p>
        <?php endif; ?>
        <?php if (!empty($error)): ?>
            <p class="error"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p>
        <?php endif; ?>
        <nav class="site-nav">
            <a href="/">Accueil</a>
            <?php if (!empty($_SESSION['auth_user'])): ?>
                <?php if (($_SESSION['auth_user']['role'] ?? null) === 'admin'): ?>
                    <a href="/admin/commandes">Gestion des commandes</a>
                <?php endif; ?>
                <?php if (($_SESSION['auth_user']['role'] ?? null) === 'membre'): ?>
                    <a href="/commandes">Mes commandes</a>
                <?php endif; ?>
                <span class="identity">Connecté : <?= htmlspecialchars($_SESSION['auth_user']['nom'], ENT_QUOTES, 'UTF-8') ?></span>
                <form method="post" action="/deconnexion">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                    <button type="submit">Se déconnecter</button>
                </form>
            <?php else: ?>
                <a href="/connexion">Se connecter</a>
                <a href="/inscription">Créer un compte</a>
            <?php endif; ?>
        </nav>

        <form class="filters" method="get" action="/livres">
            <label>
                Recherche
                <input type="search" name="q" value="<?= htmlspecialchars($search, ENT_QUOTES, 'UTF-8') ?>" placeholder="Titre, auteur, description">
            </label>
            <label>
                Catégorie
                <select name="category">
                    <option value="">Toutes</option>
                    <?php foreach ($categories as $category): ?>
                        <option value="<?= (int) $category['id'] ?>" <?= $categoryId === (int) $category['id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($category['nom'], ENT_QUOTES, 'UTF-8') ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>
                Trier par
                <select name="sort">
                    <option value="titre" <?= $sort === 'titre' ? 'selected' : '' ?>>Titre</option>
                    <option value="auteur" <?= $sort === 'auteur' ? 'selected' : '' ?>>Auteur</option>
                    <option value="categorie" <?= $sort === 'categorie' ? 'selected' : '' ?>>Catégorie</option>
                    <option value="prix" <?= $sort === 'prix' ? 'selected' : '' ?>>Prix</option>
                </select>
            </label>
            <label>
                Ordre
                <select name="direction">
                    <option value="asc" <?= $direction === 'asc' ? 'selected' : '' ?>>Croissant</option>
                    <option value="desc" <?= $direction === 'desc' ? 'selected' : '' ?>>Décroissant</option>
                </select>
            </label>
            <button type="submit">Appliquer</button>
            <a href="/livres">Réinitialiser</a>
        </form>

        <?php if ($livres === []): ?>
            <p>Aucun livre ne correspond à ces critères.</p>
        <?php else: ?>
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th scope="col">Titre</th>
                            <th scope="col">Auteur</th>
                            <th scope="col">Catégorie</th>
                            <th scope="col">Prix</th>
                            <th scope="col">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($livres as $livre): ?>
                            <tr>
                                <td><?= htmlspecialchars($livre['titre'], ENT_QUOTES, 'UTF-8') ?></td>
                                <td><?= htmlspecialchars($livre['auteur'], ENT_QUOTES, 'UTF-8') ?></td>
                                <td><?= htmlspecialchars($livre['categorie'], ENT_QUOTES, 'UTF-8') ?></td>
                                <td><?= number_format((int) $livre['prix'], 0, ',', ' ') ?> Ar</td>
                                <td>
                                    <div class="actions">
                                        <a class="button button-secondary" href="/livres/<?= (int) $livre['id'] ?>">Voir</a>
                                        <?php if (($_SESSION['auth_user']['role'] ?? null) === 'membre'): ?>
                                            <a class="button" href="/commandes/nouvelle?livre_id=<?= (int) $livre['id'] ?>">Commander</a>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php if ($nombrePages > 1): ?>
                <?php
                $pageLink = static function (int $targetPage) use ($search, $categoryId, $sort, $direction): string {
                    return '/livres?' . http_build_query([
                        'q' => $search,
                        'category' => $categoryId,
                        'sort' => $sort,
                        'direction' => $direction,
                        'page' => $targetPage,
                    ]);
                };
                ?>
                <nav class="pagination" aria-label="Pagination du catalogue">
                    <?php if ($page > 1): ?>
                        <a href="<?= htmlspecialchars($pageLink($page - 1), ENT_QUOTES, 'UTF-8') ?>" aria-label="Page précédente">Précédent</a>
                    <?php endif; ?>
                    <?php for ($numeroPage = 1; $numeroPage <= $nombrePages; $numeroPage++): ?>
                        <?php if ($numeroPage === $page): ?>
                            <span aria-current="page"><?= $numeroPage ?></span>
                        <?php else: ?>
                            <a href="<?= htmlspecialchars($pageLink($numeroPage), ENT_QUOTES, 'UTF-8') ?>"><?= $numeroPage ?></a>
                        <?php endif; ?>
                    <?php endfor; ?>
                    <?php if ($page < $nombrePages): ?>
                        <a href="<?= htmlspecialchars($pageLink($page + 1), ENT_QUOTES, 'UTF-8') ?>" aria-label="Page suivante">Suivant</a>
                    <?php endif; ?>
                </nav>
            <?php endif; ?>
        <?php endif; ?>
    </main>
</body>
</html>