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
    <main>
        <?php
        $breadcrumbs = [
            ['label' => 'Catalogue', 'url' => $returnUrl],
            ['label' => $title],
        ];
        require __DIR__ . '/../partials/breadcrumbs.php';
        ?>
        <header class="book-detail-head">
            <h1><?= htmlspecialchars($title, ENT_QUOTES, 'UTF-8') ?></h1>
            <a class="button button-secondary back-btn" href="<?= htmlspecialchars($returnUrl, ENT_QUOTES, 'UTF-8') ?>">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M19 12H5M11 6l-6 6 6 6"/></svg>
                Retour au catalogue
            </a>
        </header>

        <?php if (!empty($message)): ?>
            <p class="message" role="status"><?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?></p>
        <?php endif; ?>
        <?php if (!empty($error)): ?>
            <p class="error" role="alert"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p>
        <?php endif; ?>

        <?php if ($livre === null): ?>
            <p>Ce livre n'existe pas dans le catalogue.</p>
        <?php else: ?>
            <?php
            $coverName = $livre['couverture'] ?? null;
            $coverImage = is_string($coverName) && preg_match('/\A[a-zA-Z0-9._-]+\.(?:jpe?g|png|webp)\z/i', $coverName)
                ? '/images/livres/' . rawurlencode($coverName)
                : null;
            $stock = (int) $livre['stock'];
            $availability = bookAvailability($stock);
            $isAdmin = ($_SESSION['auth_user']['role'] ?? null) === 'admin';
            ?>
            <section class="panel book-detail">
                <div class="cover cover-<?= (int) $livre['id'] % 5 ?>"<?= $coverImage !== null ? '' : ' aria-hidden="true"' ?>>
                    <?php if ($coverImage !== null): ?>
                        <img src="<?= htmlspecialchars($coverImage, ENT_QUOTES, 'UTF-8') ?>" alt="Couverture de <?= htmlspecialchars($livre['titre'], ENT_QUOTES, 'UTF-8') ?>">
                    <?php else: ?>
                        <?= htmlspecialchars($livre['titre'], ENT_QUOTES, 'UTF-8') ?>
                    <?php endif; ?>
                </div>
                <div>
                    <dl>
                        <dt>Auteur</dt>
                        <dd><?= htmlspecialchars($livre['auteur'], ENT_QUOTES, 'UTF-8') ?></dd>
                        <dt>Catégorie</dt>
                        <dd><?= htmlspecialchars($livre['categorie'], ENT_QUOTES, 'UTF-8') ?></dd>
                        <dt>Prix</dt>
                        <dd class="total"><?= number_format((int) $livre['prix'], 0, ',', ' ') ?> Ar</dd>
                        <dt><?= $isAdmin ? 'Stock' : 'Disponibilité' ?></dt>
                        <dd class="<?= $isAdmin
                            ? ($stock <= LOW_STOCK_THRESHOLD ? 'book-stock-low' : 'book-stock-available')
                            : $availability['class'] ?>">
                            <?php if ($isAdmin): ?>
                                📦 <?= $stock ?> exemplaire<?= $stock > 1 ? 's' : '' ?>
                            <?php else: ?>
                                <span aria-hidden="true"><?= $availability['icon'] ?></span>
                                <?= htmlspecialchars($availability['label'], ENT_QUOTES, 'UTF-8') ?>
                            <?php endif; ?>
                        </dd>
                        <?php if (!empty($livre['description'])): ?>
                            <dt>Description</dt>
                            <dd><?= htmlspecialchars($livre['description'], ENT_QUOTES, 'UTF-8') ?></dd>
                        <?php endif; ?>
                    </dl>

                    <?php if (($_SESSION['auth_user']['role'] ?? null) === 'admin'): ?>
                        <div class="actions">
                            <a class="button button-secondary" href="/livres/<?= (int) $livre['id'] ?>/modifier?<?= htmlspecialchars(http_build_query(['retour' => $returnUrl]), ENT_QUOTES, 'UTF-8') ?>">Modifier</a>
                            <form method="post" action="/livres/<?= (int) $livre['id'] ?>/supprimer"
                                  onsubmit="return confirm('Retirer ce livre du catalogue ? Il restera dans l’historique des commandes.');">
                                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                                <input type="hidden" name="retour" value="<?= htmlspecialchars($returnUrl, ENT_QUOTES, 'UTF-8') ?>">
                                <button class="button button-danger" type="submit">Retirer du catalogue</button>
                            </form>
                        </div>
                    <?php elseif (($_SESSION['auth_user']['role'] ?? null) === 'membre' && (int) $livre['stock'] > 0): ?>
                        <div class="actions">
                            <a class="button button-primary" href="/commandes/nouvelle?<?= htmlspecialchars(http_build_query(['livre_id' => (int) $livre['id'], 'retour' => $returnUrl]), ENT_QUOTES, 'UTF-8') ?>">
                                <svg class="button-icon" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><circle cx="9" cy="20" r="1.5"/><circle cx="18" cy="20" r="1.5"/><path d="M2 3h2.5l2.8 12.1a1.5 1.5 0 0 0 1.5 1.1h8.8a1.5 1.5 0 0 0 1.5-1.2L21 8H5"/></svg>Commander ce livre
                            </a>
                        </div>
                    <?php elseif (($_SESSION['auth_user']['role'] ?? null) === 'membre'): ?>
                        <p class="book-stock-empty" role="status">⛔ Ce livre est momentanément indisponible.</p>
                    <?php endif; ?>
                </div>
            </section>
        <?php endif; ?>
    </main>
    </div>
</div>
</body>
</html>
