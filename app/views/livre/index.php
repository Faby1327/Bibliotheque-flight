<!doctype html>
<html lang="<?= htmlspecialchars(appLanguage(), ENT_QUOTES, 'UTF-8') ?>">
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
        <?php
        $listQuery = array_filter([
            'q' => $search,
            'category' => $categoryId,
            'sort' => $sort,
            'direction' => $direction,
            'page' => $page,
            'stock_bas' => $lowStockOnly ? '1' : null,
        ], static fn ($value): bool => $value !== null && $value !== '');
        $listUrl = '/livres?' . http_build_query($listQuery);
        ?>
        <header class="catalogue-head">
            <span class="catalogue-icon" aria-hidden="true">📚</span>
            <div><h1><?= htmlspecialchars(appText($title), ENT_QUOTES, 'UTF-8') ?></h1>
                <p class="page-sub"><?= htmlspecialchars(appText('Découvrez notre collection de livres'), ENT_QUOTES, 'UTF-8') ?></p></div>
        </header>

        <?php if (!empty($message)): ?>
            <p class="message" role="status"><?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?></p>
        <?php endif; ?>
        <?php if (!empty($error)): ?>
            <p class="error" role="alert"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p>
        <?php endif; ?>
        <?php if ($lowStockOnly): ?>
            <p class="message" role="status"><?= htmlspecialchars(appText('Affichage des livres à'), ENT_QUOTES, 'UTF-8') ?> <?= LOW_STOCK_THRESHOLD ?> <?= htmlspecialchars(appText('exemplaires ou moins.'), ENT_QUOTES, 'UTF-8') ?></p>
        <?php endif; ?>

        <form class="filters catalogue-filters" method="get" action="/livres">
            <?php if ($lowStockOnly): ?>
                <input type="hidden" name="stock_bas" value="1">
            <?php endif; ?>
            <label class="search">
                <span class="sr-only"><?= htmlspecialchars(appText('Recherche'), ENT_QUOTES, 'UTF-8') ?></span>
                <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
                <input type="search" name="q" value="<?= htmlspecialchars($search, ENT_QUOTES, 'UTF-8') ?>" placeholder="<?= htmlspecialchars(appText('Rechercher un livre, un auteur…'), ENT_QUOTES, 'UTF-8') ?>">
            </label>
            <label>
                <span class="sr-only"><?= htmlspecialchars(appText('Catégorie'), ENT_QUOTES, 'UTF-8') ?></span>
                <select name="category">
                    <option value=""><?= htmlspecialchars(appText('Toutes les catégories'), ENT_QUOTES, 'UTF-8') ?></option>
                    <?php foreach ($categories as $category): ?>
                        <option value="<?= (int) $category['id'] ?>" <?= $categoryId === (int) $category['id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($category['nom'], ENT_QUOTES, 'UTF-8') ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>
                <span class="sr-only"><?= htmlspecialchars(appText('Trier par'), ENT_QUOTES, 'UTF-8') ?></span>
                <select name="sort">
                    <option value="titre" <?= $sort === 'titre' ? 'selected' : '' ?>><?= htmlspecialchars(appText('Trier par : Titre'), ENT_QUOTES, 'UTF-8') ?></option>
                    <option value="auteur" <?= $sort === 'auteur' ? 'selected' : '' ?>><?= htmlspecialchars(appText('Trier par : Auteur'), ENT_QUOTES, 'UTF-8') ?></option>
                    <option value="categorie" <?= $sort === 'categorie' ? 'selected' : '' ?>><?= htmlspecialchars(appText('Trier par : Catégorie'), ENT_QUOTES, 'UTF-8') ?></option>
                    <option value="prix" <?= $sort === 'prix' ? 'selected' : '' ?>><?= htmlspecialchars(appText('Trier par : Prix'), ENT_QUOTES, 'UTF-8') ?></option>
                </select>
            </label>
            <label>
                <span class="sr-only"><?= htmlspecialchars(appText('Ordre'), ENT_QUOTES, 'UTF-8') ?></span>
                <select name="direction">
                    <option value="asc" <?= $direction === 'asc' ? 'selected' : '' ?>><?= htmlspecialchars(appText('Croissant'), ENT_QUOTES, 'UTF-8') ?></option>
                    <option value="desc" <?= $direction === 'desc' ? 'selected' : '' ?>><?= htmlspecialchars(appText('Décroissant'), ENT_QUOTES, 'UTF-8') ?></option>
                </select>
            </label>
            <div class="filter-actions">
                <button class="button button-primary catalogue-apply" type="submit"><?= htmlspecialchars(appText('Appliquer'), ENT_QUOTES, 'UTF-8') ?></button>
                <a class="button button-secondary" href="/livres"><?= htmlspecialchars(appText('Réinitialiser'), ENT_QUOTES, 'UTF-8') ?></a>
            </div>
        </form>

        <div class="toolbar">
            <span><?= (int) $nombrePages ?> <?= htmlspecialchars(appText($nombrePages > 1 ? 'pages' : 'page'), ENT_QUOTES, 'UTF-8') ?></span>
            <?php if (($_SESSION['auth_user']['role'] ?? null) === 'admin'): ?>
                <a class="button button-secondary" href="<?= $lowStockOnly ? '/livres' : '/livres?stock_bas=1' ?>">
                    <?= htmlspecialchars(appText($lowStockOnly ? 'Voir tout le catalogue' : 'Voir les stocks bas'), ENT_QUOTES, 'UTF-8') ?>
                </a>
                <a class="button button-primary" href="/livres/nouveau?<?= htmlspecialchars(http_build_query(['retour' => $listUrl]), ENT_QUOTES, 'UTF-8') ?>">
                    <svg class="button-icon" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M12 5v14M5 12h14"/></svg>
                    <?= htmlspecialchars(appText('Ajouter un livre'), ENT_QUOTES, 'UTF-8') ?>
                </a>
            <?php endif; ?>
        </div>

        <?php if ($livres === []): ?>
            <p><?= $lowStockOnly
                ? 'Aucun livre ne se trouve actuellement sous le seuil de stock bas.'
                : appText('Aucun livre ne correspond à ces critères.') ?></p>
        <?php else: ?>
            <div class="book-grid" style="--book-columns: <?= (int) $bookColumns ?>;">
                <?php foreach ($livres as $livre): ?>
                    <?php
                    $coverName = $livre['couverture'] ?? null;
                    $coverImage = is_string($coverName) && preg_match('/\A[a-zA-Z0-9._-]+\.(?:jpe?g|png|webp)\z/i', $coverName)
                        ? '/images/livres/' . rawurlencode($coverName)
                        : null;
                    $stock = (int) $livre['stock'];
                    $availability = bookAvailability($stock);
                    $isAdmin = ($_SESSION['auth_user']['role'] ?? null) === 'admin';
                    ?>
                    <article class="book-card">
                        <div class="cover cover-<?= (int) $livre['id'] % 5 ?>"<?= $coverImage !== null ? '' : ' aria-hidden="true"' ?>>
                            <?php if ($coverImage !== null): ?>
                                <img src="<?= htmlspecialchars($coverImage, ENT_QUOTES, 'UTF-8') ?>" alt="Couverture de <?= htmlspecialchars($livre['titre'], ENT_QUOTES, 'UTF-8') ?>">
                            <?php else: ?>
                                <?= htmlspecialchars($livre['titre'], ENT_QUOTES, 'UTF-8') ?>
                            <?php endif; ?>
                        </div>
                        <h2 class="book-title">
                            <a class="book-card-link" href="/livres/<?= (int) $livre['id'] ?>?<?= htmlspecialchars(http_build_query(['retour' => $listUrl]), ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($livre['titre'], ENT_QUOTES, 'UTF-8') ?></a>
                        </h2>
                        <p class="book-author"><?= htmlspecialchars($livre['auteur'], ENT_QUOTES, 'UTF-8') ?></p>
                        <span class="book-cat"><?= htmlspecialchars($livre['categorie'], ENT_QUOTES, 'UTF-8') ?></span>
                        <p class="book-price"><?= number_format((int) $livre['prix'], 0, ',', ' ') ?> Ar</p>
                        <p class="book-stock <?= $isAdmin
                            ? ($stock <= LOW_STOCK_THRESHOLD ? 'book-stock-low' : 'book-stock-available')
                            : $availability['class'] ?>">
                            <?php if ($isAdmin): ?>
                                <span aria-hidden="true">📦</span>
                                <?= $stock ?> <?= htmlspecialchars(appText($stock === 1 ? 'exemplaire en stock' : 'exemplaires en stock'), ENT_QUOTES, 'UTF-8') ?>
                            <?php else: ?>
                                <span aria-hidden="true"><?= $availability['icon'] ?></span>
                                <?= htmlspecialchars(appText($availability['label']), ENT_QUOTES, 'UTF-8') ?>
                            <?php endif; ?>
                        </p>
                        <div class="book-actions">
                            <?php if (($_SESSION['auth_user']['role'] ?? null) === 'membre' && (int) $livre['stock'] > 0): ?>
                                <a class="button button-primary" href="/commandes/nouvelle?<?= htmlspecialchars(http_build_query(['livre_id' => (int) $livre['id'], 'retour' => $listUrl]), ENT_QUOTES, 'UTF-8') ?>">
                                    <svg class="button-icon" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><circle cx="9" cy="20" r="1.5"/><circle cx="18" cy="20" r="1.5"/><path d="M2 3h2.5l2.8 12.1a1.5 1.5 0 0 0 1.5 1.1h8.8a1.5 1.5 0 0 0 1.5-1.2L21 8H5"/></svg><?= htmlspecialchars(appText('Commander'), ENT_QUOTES, 'UTF-8') ?>
                                </a>
                            <?php endif; ?>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>

            <?php if ($nombrePages > 1): ?>
                <?php
                $pageLink = static function (int $targetPage) use ($search, $categoryId, $sort, $direction, $lowStockOnly): string {
                    $query = [
                        'q' => $search,
                        'category' => $categoryId,
                        'sort' => $sort,
                        'direction' => $direction,
                        'page' => $targetPage,
                    ];
                    if ($lowStockOnly) {
                        $query['stock_bas'] = '1';
                    }
                    return '/livres?' . http_build_query($query);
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
