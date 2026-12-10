<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= htmlspecialchars($title, ENT_QUOTES, 'UTF-8') ?></title>
    <link rel="stylesheet" href="/css/app.css">
</head>
<body>
<div class="layout">
    <?php require __DIR__ . '/../partials/nav.php'; ?>
    <div class="content">
    <main class="wide">
        <header class="catalogue-head">
            <span class="catalogue-icon" aria-hidden="true">📚</span>
            <div><h1><?= htmlspecialchars($title, ENT_QUOTES, 'UTF-8') ?></h1>
                <p class="page-sub">Découvrez notre collection de livres</p></div>
        </header>

        <?php if (!empty($message)): ?>
            <p class="message" role="status"><?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?></p>
        <?php endif; ?>
        <?php if (!empty($error)): ?>
            <p class="error" role="alert"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p>
        <?php endif; ?>

        <form class="filters" method="get" action="/livres">
            <label class="search">
                <span class="sr-only">Recherche</span>
                <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
                <input type="search" name="q" value="<?= htmlspecialchars($search, ENT_QUOTES, 'UTF-8') ?>" placeholder="Rechercher un livre, un auteur…">
            </label>
            <label>
                <span class="sr-only">Catégorie</span>
                <select name="category">
                    <option value="">Toutes les catégories</option>
                    <?php foreach ($categories as $category): ?>
                        <option value="<?= (int) $category['id'] ?>" <?= $categoryId === (int) $category['id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($category['nom'], ENT_QUOTES, 'UTF-8') ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>
                <span class="sr-only">Trier par</span>
                <select name="sort">
                    <option value="titre" <?= $sort === 'titre' ? 'selected' : '' ?>>Trier par : Titre</option>
                    <option value="auteur" <?= $sort === 'auteur' ? 'selected' : '' ?>>Trier par : Auteur</option>
                    <option value="categorie" <?= $sort === 'categorie' ? 'selected' : '' ?>>Trier par : Catégorie</option>
                    <option value="prix" <?= $sort === 'prix' ? 'selected' : '' ?>>Trier par : Prix</option>
                </select>
            </label>
            <label>
                <span class="sr-only">Ordre</span>
                <select name="direction">
                    <option value="asc" <?= $direction === 'asc' ? 'selected' : '' ?>>Croissant</option>
                    <option value="desc" <?= $direction === 'desc' ? 'selected' : '' ?>>Décroissant</option>
                </select>
            </label>
            <button class="button button-primary catalogue-apply" type="submit">Appliquer</button>
            <a class="button button-secondary" href="/livres">Réinitialiser</a>
        </form>

        <div class="toolbar">
            <span><?= (int) $nombrePages ?> page<?= $nombrePages > 1 ? 's' : '' ?></span>
            <?php if (($_SESSION['auth_user']['role'] ?? null) === 'admin'): ?>
                <a class="button button-primary" href="/livres/nouveau">Ajouter un livre</a>
            <?php endif; ?>
        </div>

        <?php if ($livres === []): ?>
            <p>Aucun livre ne correspond à ces critères.</p>
        <?php else: ?>
            <div class="book-grid">
                <?php foreach ($livres as $livre): ?>
                    <article class="book-card">
                        <div class="cover cover-<?= (int) $livre['id'] % 5 ?>" aria-hidden="true">
                            <?= htmlspecialchars($livre['titre'], ENT_QUOTES, 'UTF-8') ?>
                        </div>
                        <h2 class="book-title"><?= htmlspecialchars($livre['titre'], ENT_QUOTES, 'UTF-8') ?></h2>
                        <p class="book-author"><?= htmlspecialchars($livre['auteur'], ENT_QUOTES, 'UTF-8') ?></p>
                        <span class="book-cat"><?= htmlspecialchars($livre['categorie'], ENT_QUOTES, 'UTF-8') ?></span>
                        <p class="book-price"><?= number_format((int) $livre['prix'], 0, ',', ' ') ?> Ar</p>
                        <div class="book-actions">
                            <a class="button button-secondary" href="/livres/<?= (int) $livre['id'] ?>">
                                <svg class="button-icon button-icon-info" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><circle cx="12" cy="12" r="10"/><path d="M12 10.5v6"/><circle class="info-dot" cx="12" cy="7.2" r="1"/></svg>Détails
                            </a>
                            <?php if (($_SESSION['auth_user']['role'] ?? null) === 'membre'): ?>
                                <a class="button button-primary" href="/commandes/nouvelle?livre_id=<?= (int) $livre['id'] ?>">
                                    <svg class="button-icon" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><circle cx="9" cy="20" r="1.5"/><circle cx="18" cy="20" r="1.5"/><path d="M2 3h2.5l2.8 12.1a1.5 1.5 0 0 0 1.5 1.1h8.8a1.5 1.5 0 0 0 1.5-1.2L21 8H5"/></svg>Commander
                                </a>
                            <?php endif; ?>
                        </div>
                    </article>
                <?php endforeach; ?>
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
                        <a href="<?= htmlspecialchars($pageLink($page - 1), ENT_QUOTES, 'UTF-8') ?>" aria-label="Page précédente">&lsaquo;</a>
                    <?php endif; ?>
                    <?php for ($numeroPage = 1; $numeroPage <= $nombrePages; $numeroPage++): ?>
                        <?php if ($numeroPage === $page): ?>
                            <span aria-current="page"><?= $numeroPage ?></span>
                        <?php else: ?>
                            <a href="<?= htmlspecialchars($pageLink($numeroPage), ENT_QUOTES, 'UTF-8') ?>"><?= $numeroPage ?></a>
                        <?php endif; ?>
                    <?php endfor; ?>
                    <?php if ($page < $nombrePages): ?>
                        <a href="<?= htmlspecialchars($pageLink($page + 1), ENT_QUOTES, 'UTF-8') ?>" aria-label="Page suivante">&rsaquo;</a>
                    <?php endif; ?>
                </nav>
            <?php endif; ?>
        <?php endif; ?>
    </main>
    </div>
</div>
</body>
</html>
